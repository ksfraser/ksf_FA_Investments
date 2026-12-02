<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Service;

use Ksfraser\Investment\Engine\JournalEntryBuilder;
use ksfraser\FrontAccounting\Investments\DAO\ContributionDAO;
use ksfraser\FrontAccounting\Investments\DAO\GLMappingDAO;
use ksfraser\FrontAccounting\Investments\DAO\HoldingDAO;
use ksfraser\FrontAccounting\Investments\DAO\InvTransDAO;
use ksfraser\FrontAccounting\Investments\DAO\PlanDAO;
use ksfraser\FrontAccounting\Investments\DAO\SecurityDAO;
use ksfraser\FrontAccounting\Investments\DAO\WithdrawalDAO;
use ksfraser\FrontAccounting\Investments\DTO\SaleDTO;
use ksfraser\FrontAccounting\Investments\DTO\InvTransDTO;
use ksfraser\FrontAccounting\Investments\DTO\WithdrawalDTO;

/**
 * Sale service: sells an asset held within a registered account.
 *
 * Posts a sale journal: Dr Funding Account (proceeds) / Cr Investment Asset
 * (proceeds). For registered taxable plans (RRSP/RRIF/LIRA/LRSP), the full
 * gross proceeds are recognized as taxable withdrawal income (Entry B per
 * FR-INV-004). Realized gain/loss = proceeds − cost basis of sold units.
 * Holding quantity is reduced accordingly.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-019
 */
class SaleService
{
    private $planDao;
    private $glMapping;
    private $poster;
    private $holdingDao;
    private $withdrawalDao;
    private $securityDao;
    private $journalBuilder;
    private $invTransDao;

    public function __construct(
        PlanDAO $planDao = null,
        GLMappingDAO $glMapping = null,
        JournalPostingService $poster = null,
        HoldingDAO $holdingDao = null,
        WithdrawalDAO $withdrawalDao = null,
        SecurityDAO $securityDao = null,
        InvTransDAO $invTransDao = null
    ) {
        $this->planDao      = $planDao ?: new PlanDAO();
        $this->glMapping    = $glMapping ?: new GLMappingDAO();
        $this->poster       = $poster ?: new JournalPostingService();
        $this->holdingDao   = $holdingDao ?: new HoldingDAO();
        $this->withdrawalDao= $withdrawalDao ?: new WithdrawalDAO();
        $this->securityDao  = $securityDao ?: new SecurityDAO();
        $this->journalBuilder = new JournalEntryBuilder();
        $this->invTransDao  = $invTransDao ?: new InvTransDAO();
    }

    public function create(SaleDTO $dto): array
    {
        $plan = $this->planDao->get($dto->plan_id);
        if (!$plan) {
            return ['success' => false, 'error' => 'Plan not found'];
        }
        if (!empty($plan['death_date'])) {
            return ['success' => false, 'error' => 'Plan is locked (death date set)'];
        }
        $planType = $plan['plan_type'];

        // Validate sufficient holding quantity.
        $holdings = $this->holdingDao->search([
            'plan_id' => $dto->plan_id,
            'security_id' => $dto->security_id,
        ], 1);
        if (empty($holdings)) {
            return ['success' => false, 'error' => 'No holding for security ' . $dto->symbol . ' in plan'];
        }
        $holding = $holdings[0];
        if ((float) $holding['quantity'] < $dto->quantity) {
            return [
                'success' => false,
                'error' => 'Insufficient quantity: available '
                    . number_format((float) $holding['quantity'], 6) . ', requested '
                    . number_format($dto->quantity, 6),
            ];
        }

        $investmentAsset = $this->glMapping->getCode($planType, 'investment_asset');
        $fundingAccount  = $this->glMapping->getCode($planType, 'funding_clearing');
        if (!$investmentAsset || !$fundingAccount) {
            return ['success' => false, 'error' => 'GL mapping incomplete for plan type ' . $planType];
        }

        $proceeds = $dto->proceeds ?: ($dto->quantity * $dto->price);
        $costBasisSold = $dto->quantity * (float) ($holding['cost_basis_per_unit'] ?? 0.0);
        $realizedGainLoss = round($proceeds - $costBasisSold, 2);
        $dto->proceeds = $proceeds;
        $dto->realized_gain_loss = $realizedGainLoss;

        // Entry A: Dr Funding (proceeds) / Cr Investment Asset (proceeds).
        $lines = $this->journalBuilder->withdrawalEntryA(
            $fundingAccount, $this->glMapping->getCode($planType, 'income_tax_prepaid') ?: $fundingAccount,
            $investmentAsset, $proceeds, 0.0, $dto->sale_date, 'Sale ' . $dto->symbol
        );
        // withdrawalEntryA expects 3 accounts; for sale we only use savings(=funding) and investment_asset,
        // with withholding 0 so tax_prepaid line is zero. Rebuild cleanly:
        $lines = [
            new \Ksfraser\Investment\VO\JournalLine($fundingAccount, $proceeds, 'Sale ' . $dto->symbol, $dto->sale_date),
            new \Ksfraser\Investment\VO\JournalLine($investmentAsset, -$proceeds, 'Sale ' . $dto->symbol, $dto->sale_date),
        ];

        $transNo = $this->poster->postJournal(ST_JOURNAL, $dto->sale_date, $lines, 'Sale ' . $dto->plan_id);
        if (!$transNo) {
            return ['success' => false, 'error' => 'Failed to post sale journal'];
        }
        $dto->gl_trans_id = $transNo;

        // Entry B for taxable registered plans: Dr Withdrawal Offset / Cr Withdrawal Income (gross proceeds).
        $taxable = false;
        try {
            $planTypeEngine = new \Ksfraser\Investment\Engine\PlanTypeEngine();
            $planTypeObj = $planTypeEngine->get($planType);
            $taxable = $planTypeObj->taxable_withdrawals;
        } catch (\Ksfraser\Investment\Exception\PlanTypeNotFoundException $e) {
            $taxable = false;
        }

        $withdrawalId = null;
        if ($taxable) {
            $offsetAcct = $this->glMapping->getCode($planType, 'withdrawal_offset');
            $incomeAcct = $this->glMapping->getCode($planType, 'withdrawal_income');
            if ($offsetAcct && $incomeAcct) {
                $linesB = [
                    new \Ksfraser\Investment\VO\JournalLine($offsetAcct, $proceeds, 'Sale income ' . $dto->symbol, $dto->sale_date),
                    new \Ksfraser\Investment\VO\JournalLine($incomeAcct, -$proceeds, 'Sale income ' . $dto->symbol, $dto->sale_date),
                ];
                $transNoB = $this->poster->postJournal(ST_JOURNAL, $dto->sale_date, $linesB, 'Sale income ' . $dto->plan_id);
                if ($transNoB) {
                    $wdto = new WithdrawalDTO([
                        'plan_id' => $dto->plan_id,
                        'date' => $dto->sale_date,
                        'gross' => $proceeds,
                        'withholding' => 0.0,
                        'net' => $proceeds,
                        'tax_year' => (int) date('Y', strtotime($dto->sale_date ?: date('Y-m-d'))),
                        'minimum_required' => 0.0,
                        'gl_trans_id_a' => $transNo,
                        'gl_trans_id_b' => $transNoB,
                    ]);
                    $withdrawalId = $this->withdrawalDao->create($wdto);
                    $dto->withdrawal_id = $withdrawalId;
                }
            }
        }

        // Reduce holding quantity and adjust cost basis.
        $newQty = (float) $holding['quantity'] - $dto->quantity;
        $newCostBasis = round((float) $holding['cost_basis']) - $costBasisSold;
        if ($newCostBasis < 0) {
            $newCostBasis = 0.0;
        }
        $holdingDto = new \ksfraser\FrontAccounting\Investments\DTO\HoldingDTO(array_merge($holding, [
            'quantity'             => $newQty,
            'cost_basis'           => $newCostBasis,
            'market_value'         => $newQty * (float) ($holding['market_price'] ?? 0.0),
            'unrealized_gain_loss' => 0.0,
            'last_reval_date'      => $dto->sale_date,
        ]));
        if ($newQty <= 0) {
            $this->holdingDao->delete((int) $holding['holding_id']);
        } else {
            $this->holdingDao->update($holdingDto);
        }

        hook_invoke_all('investment_sold', [
            'plan_id' => $dto->plan_id, 'plan_type' => $planType,
            'security_id' => $dto->security_id, 'symbol' => $dto->symbol,
            'quantity' => $dto->quantity, 'proceeds' => $proceeds,
            'realized_gain_loss' => $realizedGainLoss,
            'gl_trans_id' => $transNo, 'withdrawal_id' => $withdrawalId,
        ]);

        // Record in the investment transaction register.
        $this->invTransDao->create(new InvTransDTO([
            'plan_id'       => $dto->plan_id,
            'security_id'   => $dto->security_id,
            'symbol'        => $dto->symbol,
            'sub_type'      => 'sale',
            'quantity'      => $dto->quantity,
            'price'         => $dto->price,
            'amount'        => $dto->proceeds,
            'gl_trans_type' => ST_JOURNAL,
            'gl_trans_no'   => $transNo,
            'trans_date'    => $dto->sale_date,
            'memo'          => 'Sale ' . $dto->symbol,
        ]));

        return [
            'success' => true,
            'sale_id' => $dto->gl_trans_id,
            'gl_trans_id' => $transNo,
            'withdrawal_id' => $withdrawalId,
            'proceeds' => $proceeds,
            'realized_gain_loss' => $realizedGainLoss,
        ];
    }

    public function search(array $criteria, int $limit = 100, int $offset = 0): array
    {
        return $this->withdrawalDao->search($criteria, $limit, $offset);
    }

    public function countAll(): int
    {
        return $this->withdrawalDao->countAll();
    }
}
