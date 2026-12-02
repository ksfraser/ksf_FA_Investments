<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Service;

use ksfraser\FrontAccounting\Investments\DAO\GLMappingDAO;
use ksfraser\FrontAccounting\Investments\DAO\IncomeDistributionDAO;
use ksfraser\FrontAccounting\Investments\DAO\PlanDAO;
use ksfraser\FrontAccounting\Investments\DTO\IncomeDistributionDTO;
use Ksfraser\Investment\Engine\JournalEntryBuilder;

/**
 * Income / distribution service.
 *
 * Records dividends, interest, capital gains distributions, return of capital
 * and foreign dividends within an account. Posts a balanced journal:
 *   - Dividend/interest received: Dr Investment Asset (cash) / Cr Dividend
 *     Income or Interest Income (taxable for non-registered; sheltered for
 *     registered).
 *   - Reinvested (DRIP): same journal but the cash stays in the account and
 *     buys more units (handled by updating the holding quantity/cost basis).
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-025
 */
class IncomeDistributionService
{
    private $dao;
    private $planDao;
    private $glMapping;
    private $poster;
    private $journalBuilder;

    public function __construct(
        IncomeDistributionDAO $dao = null,
        PlanDAO $planDao = null,
        GLMappingDAO $glMapping = null,
        JournalPostingService $poster = null,
        JournalEntryBuilder $journalBuilder = null
    ) {
        $this->dao       = $dao ?: new IncomeDistributionDAO();
        $this->planDao   = $planDao ?: new PlanDAO();
        $this->glMapping = $glMapping ?: new GLMappingDAO();
        $this->poster    = $poster ?: new JournalPostingService();
        $this->journalBuilder = $journalBuilder ?: new JournalEntryBuilder();
    }

    /**
     * Record an income distribution and post the balancing journal.
     *
     * For registered plans (RRSP/TFSA/RESP/RRIF/LIRA/LRSP/FHSA/RDSP/DPSP)
     * the income is sheltered: Dr Investment Asset / Cr Investment Income
     * (registered). For non-registered accounts it is taxable: Dr Investment
     * Asset / Cr Dividend Income or Interest Income.
     *
     * @param IncomeDistributionDTO $dto
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-025
     */
    public function create(IncomeDistributionDTO $dto): array
    {
        $plan = $this->planDao->get($dto->plan_id);
        if (!$plan) {
            return ['success' => false, 'error' => 'Plan not found'];
        }
        $planType = $plan['plan_type'];

        $incomeAsset = $this->glMapping->getCode($planType, 'investment_asset');
        $incomeAcct  = $this->glMapping->getCode($planType, $this->incomeAccountRole($dto->sub_type));
        if (!$incomeAsset || !$incomeAcct) {
            return ['success' => false, 'error' => 'GL mapping incomplete for plan type ' . $planType];
        }

        // Journal: Dr Investment Asset (cash received) / Cr Income (income recognition).
        $lines = [
            new \Ksfraser\Investment\VO\JournalLine($incomeAsset, $dto->net_amount, 'Income: ' . $dto->symbol, $dto->distribution_date),
            new \Ksfraser\Investment\VO\JournalLine($incomeAcct, -$dto->net_amount, 'Income: ' . $dto->symbol, $dto->distribution_date),
        ];

        $transNo = $this->poster->postJournal(\ST_JOURNAL, $dto->distribution_date, $lines, 'Income ' . $dto->symbol);
        if (!$transNo) {
            return ['success' => false, 'error' => 'Failed to post income journal'];
        }
        $dto->gl_trans_id = $transNo;

        $id = $this->dao->create($dto);

        // If reinvested (DRIP), update the holding quantity/cost basis.
        if ($dto->reinvested && $dto->security_id) {
            $this->reinvest($dto->plan_id, $dto->security_id, $dto->net_amount, $dto->price, $dto->distribution_date);
        }

        \hook_invoke_all('investment_income', [
            'plan_id' => $dto->plan_id, 'plan_type' => $planType,
            'security_id' => $dto->security_id, 'symbol' => $dto->symbol,
            'sub_type' => $dto->sub_type, 'gross' => $dto->gross_amount,
            'net' => $dto->net_amount, 'tax_year' => $dto->tax_year,
            'gl_trans_id' => $transNo, 'distribution_id' => $id,
        ]);

        return ['success' => true, 'distribution_id' => $id, 'gl_trans_id' => $transNo];
    }

    /**
     * Reinvest a distribution (DRIP): increase holding quantity at the price.
     *
     * @param int $planId
     * @param int $securityId
     * @param float $amount
     * @param float $price
     * @param string $date
     * @return void
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-025
     */
    private function reinvest(int $planId, int $securityId, float $amount, float $price, string $date): void
    {
        $holdings = $this->holdingDaoSearch($planId, $securityId);
        if (empty($holdings)) {
            return;
        }
        $holding = $holdings[0];
        $addedQty = $amount / $price;
        $newQty   = (float) $holding['quantity'] + $addedQty;
        $oldCost  = (float) $holding['cost_basis'];
        $newCost  = round($oldCost + $amount, 2);
        $newCostPerUnit = $newQty > 0 ? $newCost / $newQty : $price;

        $holdingDto = new \ksfraser\FrontAccounting\Investments\DTO\HoldingDTO(array_merge($holding, [
            'quantity'             => $newQty,
            'cost_basis_per_unit'  => $newCostPerUnit,
            'cost_basis'           => $newCost,
            'market_value'         => $newQty * $price,
            'unrealized_gain_loss' => round($newQty * $price - $newCost, 2),
            'last_reval_date'      => $date,
        ]));
        $this->holdingDao->update($holdingDto);
    }

    /**
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-025
     */
    private function holdingDaoSearch(int $planId, int $securityId): array
    {
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\HoldingDAO();
        return $dao->search(['plan_id' => $planId, 'security_id' => $securityId], 1);
    }

    /**
     * Map an income sub_type to a GL mapping role.
     *
     * @param string $subType
     * @return string
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-025
     */
    private function incomeAccountRole(string $subType): string
    {
        switch ($subType) {
            case 'interest':
                return 'interest_income';
            case 'dividend':
            case 'foreign_dividend':
            case 'capital_gain_distribution':
            case 'return_of_capital':
            default:
                return 'dividend_income';
        }
    }

    public function search(array $criteria, int $limit = 100, int $offset = 0): array
    {
        return $this->dao->search($criteria, $limit, $offset);
    }

    public function countAll(): int
    {
        return $this->dao->countAll();
    }

    public function delete(int $distributionId): bool
    {
        return $this->dao->delete($distributionId);
    }
}
