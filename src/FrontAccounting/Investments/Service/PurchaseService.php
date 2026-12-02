<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Service;

use ksfraser\FrontAccounting\Investments\DAO\ContributionDAO;
use ksfraser\FrontAccounting\Investments\DAO\GLMappingDAO;
use ksfraser\FrontAccounting\Investments\DAO\HoldingDAO;
use ksfraser\FrontAccounting\Investments\DAO\InvTransDAO;
use ksfraser\FrontAccounting\Investments\DAO\PlanDAO;
use ksfraser\FrontAccounting\Investments\DAO\SecurityDAO;
use ksfraser\FrontAccounting\Investments\DTO\ContributionDTO;
use ksfraser\FrontAccounting\Investments\DTO\HoldingDTO;
use ksfraser\FrontAccounting\Investments\DTO\InvTransDTO;
use ksfraser\FrontAccounting\Investments\DTO\PurchaseDTO;

/**
 * Purchase service: buys an asset within a registered account.
 *
 * Posts a contribution journal (Dr Investment Asset / Cr Funding Account) and
 * creates or updates the holding. Honours the plan's allow_negative_balance
 * flag: when false, insufficient funding balance rejects the purchase.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-017, FR-INV-018
 */
class PurchaseService
{
    private $planDao;
    private $glMapping;
    private $poster;
    private $contribDao;
    private $holdingDao;
    private $securityDao;
    private $invTransDao;

    public function __construct(
        PlanDAO $planDao = null,
        GLMappingDAO $glMapping = null,
        JournalPostingService $poster = null,
        ContributionDAO $contribDao = null,
        HoldingDAO $holdingDao = null,
        SecurityDAO $securityDao = null,
        InvTransDAO $invTransDao = null
    ) {
        $this->planDao     = $planDao ?: new PlanDAO();
        $this->glMapping   = $glMapping ?: new GLMappingDAO();
        $this->poster      = $poster ?: new JournalPostingService();
        $this->contribDao  = $contribDao ?: new ContributionDAO();
        $this->holdingDao  = $holdingDao ?: new HoldingDAO();
        $this->securityDao = $securityDao ?: new SecurityDAO();
        $this->invTransDao = $invTransDao ?: new InvTransDAO();
    }

    public function create(PurchaseDTO $dto): array
    {
        $plan = $this->planDao->get($dto->plan_id);
        if (!$plan) {
            return ['success' => false, 'error' => 'Plan not found'];
        }
        if (!empty($plan['death_date'])) {
            return ['success' => false, 'error' => 'Plan is locked (death date set)'];
        }
        $planType = $plan['plan_type'];

        $investmentAsset = $this->glMapping->getCode($planType, 'investment_asset');
        $fundingAccount  = $this->glMapping->getCode($planType, 'funding_clearing');
        if (!$investmentAsset || !$fundingAccount) {
            return ['success' => false, 'error' => 'GL mapping incomplete for plan type ' . $planType];
        }

        // When negative balance is not allowed, verify funding balance covers
        // the purchase. This is a soft guard; real balance lookup uses FA GL.
        if (!$dto->allow_negative_balance && (bool) ($plan['allow_negative_balance'] ?? false) === false) {
            $fundingBalance = $this->getFundingBalance($fundingAccount);
            if ($fundingBalance < $dto->amount) {
                return [
                    'success' => false,
                    'error' => 'Insufficient funding balance: available '
                        . number_format($fundingBalance, 2) . ', required '
                        . number_format($dto->amount, 2),
                ];
            }
        }

        // Post contribution journal: Dr Investment Asset / Cr Funding Account.
        $contribDto = new ContributionDTO([
            'plan_id'    => $dto->plan_id,
            'date'       => $dto->purchase_date,
            'gross'      => $dto->amount,
            'deductible' => 0.0,
            'room_used'  => 0.0,
            'receipt_no' => 'PURCH-' . ($dto->purchase_id ?? 'NEW'),
            'tax_year'   => (int) date('Y', strtotime($dto->purchase_date ?: date('Y-m-d'))),
        ]);
        $journalResult = $this->poster->postContribution(
            $contribDto, $investmentAsset, $fundingAccount
        );
        if (!$journalResult) {
            return ['success' => false, 'error' => 'Failed to post purchase journal'];
        }
        $contribDto->gl_trans_id = $journalResult;
        $contribId = $this->contribDao->create($contribDto);

        // Create/update holding. Reuse security service valuation for cost basis.
        $security = $this->securityDao->getBySymbol($dto->symbol);
        if (!$security) {
            return ['success' => false, 'error' => 'Security not found: ' . $dto->symbol];
        }

        $existingHoldings = $this->holdingDao->search([
            'plan_id' => $dto->plan_id,
            'security_id' => (int) $security['security_id'],
        ], 1);
        $qty = $dto->quantity;
        $costBasisPerUnit = $dto->price;
        if (!empty($existingHoldings)) {
            $existing = $existingHoldings[0];
            $qty = (float) $existing['quantity'] + $dto->quantity;
            $oldCost = (float) $existing['cost_basis'];
            $newCost = $oldCost + ($dto->quantity * $dto->price);
            $costBasisPerUnit = $qty > 0 ? $newCost / $qty : $dto->price;
        }

        $holdingDto = new HoldingDTO([
            'plan_id'              => $dto->plan_id,
            'security_id'          => (int) $security['security_id'],
            'quantity'             => $qty,
            'cost_basis_per_unit'  => $costBasisPerUnit,
            'market_price'         => $dto->price,
            'market_value'         => $qty * $dto->price,
            'cost_basis'           => $qty * $costBasisPerUnit,
            'unrealized_gain_loss' => 0.0,
            'last_reval_date'      => $dto->purchase_date,
        ]);
        $holdingId = $this->holdingDao->create($holdingDto);

        hook_invoke_all('investment_purchased', [
            'plan_id' => $dto->plan_id,
            'plan_type' => $planType,
            'security_id' => (int) $security['security_id'],
            'symbol' => $dto->symbol,
            'amount' => $dto->amount,
            'funding_account_code' => $fundingAccount,
            'gl_trans_id' => $journalResult,
            'holding_id' => $holdingId,
        ]);

        // Record in the investment transaction register.
        $this->invTransDao->create(new InvTransDTO([
            'plan_id'       => $dto->plan_id,
            'security_id'   => (int) $security['security_id'],
            'symbol'        => $dto->symbol,
            'sub_type'      => 'purchase',
            'quantity'      => $dto->quantity,
            'price'         => $dto->price,
            'amount'        => $dto->amount,
            'gl_trans_type' => ST_JOURNAL,
            'gl_trans_no'   => $journalResult,
            'trans_date'    => $dto->purchase_date,
            'memo'          => 'Purchase ' . $dto->symbol,
        ]));

        return [
            'success' => true,
            'purchase_id' => $contribId,
            'holding_id' => $holdingId,
            'gl_trans_id' => $journalResult,
        ];
    }

    public function search(array $criteria, int $limit = 100, int $offset = 0): array
    {
        return $this->contribDao->search($criteria, $limit, $offset);
    }

    public function countAll(): int
    {
        return $this->contribDao->countAll();
    }

    /**
     * Soft balance check for a funding account using FA GL balance.
     *
     * @param string $accountCode
     * @return float
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-018
     */
    private function getFundingBalance(string $accountCode): float
    {
        if (function_exists('hook_invoke_first')) {
            $result = hook_invoke_first('ksf_FA_NativeResponder', 'FETCH_BALANCE', [
                'code' => $accountCode,
            ], null);
            if (is_array($result) && isset($result['balance'])) {
                return (float) $result['balance'];
            }
        }
        return 0.0;
    }
}
