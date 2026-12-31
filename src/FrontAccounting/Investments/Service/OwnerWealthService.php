<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Service;

use ksfraser\FrontAccounting\Investments\DAO\ContributionDAO;
use ksfraser\FrontAccounting\Investments\DAO\FeeDAO;
use ksfraser\FrontAccounting\Investments\DAO\HoldingDAO;
use ksfraser\FrontAccounting\Investments\DAO\IncomeDistributionDAO;
use ksfraser\FrontAccounting\Investments\DAO\OwnerDAO;
use ksfraser\FrontAccounting\Investments\DAO\PlanDAO;
use ksfraser\FrontAccounting\Investments\DAO\SecurityDAO;
use ksfraser\FrontAccounting\Investments\DAO\TaxYearDAO;
use ksfraser\FrontAccounting\Investments\DAO\WithdrawalDAO;
use ksfraser\FrontAccounting\Investments\DTO\OwnerDTO;
use ksfraser\FrontAccounting\Investments\DTO\WealthSummaryVO;

/**
 * Owner wealth aggregation service.
 *
 * Rolls up all plans, holdings, income and fees per beneficial owner
 * (individual or household) into a WealthSummaryVO, classified by plan type
 * (registered vs non-registered, TFSA, RRSP, RRIF, LIRA/LRSP, RESP, FHSA,
 * RDSP, DPSP).
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-024
 */
class OwnerWealthService
{
    private $ownerDao;
    private $planDao;
    private $holdingDao;
    private $securityDao;
    private $contribDao;
    private $withdrawalDao;
    private $incomeDao;
    private $feeDao;
    private $taxYearDao;

    /** Registered plan types (sheltered from tax). */
    private const REGISTERED_TYPES = [
        'RRSP' => true, 'TFSA' => true, 'RESP' => true, 'RRIF' => true,
        'LIRA' => true, 'LRSP' => true, 'FHSA' => true, 'RDSP' => true,
    ];

    /** Locked-in plan types. */
    private const LOCKED_IN_TYPES = ['LIRA' => true, 'LRSP' => true, 'RRIF' => true];

    public function __construct(
        OwnerDAO $ownerDao = null,
        PlanDAO $planDao = null,
        HoldingDAO $holdingDao = null,
        SecurityDAO $securityDao = null,
        ContributionDAO $contribDao = null,
        WithdrawalDAO $withdrawalDao = null,
        IncomeDistributionDAO $incomeDao = null,
        FeeDAO $feeDao = null,
        TaxYearDAO $taxYearDao = null
    ) {
        $this->ownerDao     = $ownerDao ?: new OwnerDAO();
        $this->planDao      = $planDao ?: new PlanDAO();
        $this->holdingDao   = $holdingDao ?: new HoldingDAO();
        $this->securityDao  = $securityDao ?: new SecurityDAO();
        $this->contribDao   = $contribDao ?: new ContributionDAO();
        $this->withdrawalDao= $withdrawalDao ?: new WithdrawalDAO();
        $this->incomeDao    = $incomeDao ?: new IncomeDistributionDAO();
        $this->feeDao       = $feeDao ?: new FeeDAO();
        $this->taxYearDao   = $taxYearDao ?: new TaxYearDAO();
    }

    /**
     * Compute the wealth summary for an owner.
     *
     * @param int $ownerId
     * @param int $taxYear
     * @return WealthSummaryVO
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-024
     */
    public function wealthSummary(int $ownerId, int $taxYear): WealthSummaryVO
    {
        $owner = $this->ownerDao->get($ownerId);
        if (!$owner) {
            return new WealthSummaryVO(['owner_id' => $ownerId]);
        }

        $dto = new OwnerDTO($owner);
        $vo  = new WealthSummaryVO([
            'owner_id'      => $dto->owner_id,
            'owner_name'    => $dto->owner_name,
            'crm_person_id' => $dto->crm_person_id,
            'debtor_no'     => $dto->debtor_no,
            'household_id'  => $dto->household_id,
            'tax_province'  => $dto->tax_province,
        ]);

        $plans = $this->planDao->search([], 1000, 0);
        $ownerPlans = array_filter($plans, function ($p) use ($dto) {
            return (isset($p['crm_person_id']) && (int) $p['crm_person_id'] === $dto->crm_person_id)
                || (isset($p['owner_id']) && (int) $p['owner_id'] === $dto->owner_id)
                || (isset($p['investor_id']) && (int) $p['investor_id'] === $dto->owner_id);
        });

        $vo->plan_count = count($ownerPlans);

        $totalMarketValue   = 0.0;
        $totalCostBasis     = 0.0;
        $totalUnrealized    = 0.0;
        $totalDeductions    = 0.0;
        $totalTaxableWd     = 0.0;
        $totalDividends     = 0.0;
        $totalCapGains      = 0.0;
        $regValue           = 0.0;
        $nonRegValue        = 0.0;
        $lockedInValue      = 0.0;
        $byType = ['TFSA'=>0.0,'RRSP'=>0.0,'RRIF'=>0.0,'RESP'=>0.0,'FHSA'=>0.0,
                   'LIRA'=>0.0,'LRSP'=>0.0,'RDSP'=>0.0,'DPSP'=>0.0];

        foreach ($ownerPlans as $plan) {
            $planType = $plan['plan_type'] ?? '';
            $planId   = (int) $plan['plan_id'];

            // Holdings for this plan.
            $holdings = $this->holdingDao->search(['plan_id' => $planId], 1000, 0);
            $planMv = 0.0;
            $planCb = 0.0;
            foreach ($holdings as $h) {
                $planMv  += (float) ($h['market_value'] ?? 0.0);
                $planCb  += (float) ($h['cost_basis'] ?? 0.0);
            }
            $totalMarketValue += $planMv;
            $totalCostBasis   += $planCb;

            // Classify by plan type.
            $registered = isset(self::REGISTERED_TYPES[$planType]);
            if ($registered) {
                $regValue += $planMv;
            } else {
                $nonRegValue += $planMv;
            }
            if (isset(self::LOCKED_IN_TYPES[$planType])) {
                $lockedInValue += $planMv;
            }
            if (isset($byType[$planType])) {
                $byType[$planType] += $planMv;
            }

            // Tax-year data for this plan.
            $deductible   = $this->contribDao->totalDeductible($planId, $taxYear);
            $taxableWd    = $this->withdrawalDao->totalTaxable($planId, $taxYear);
            $incomeTotals = $this->incomeDao->totalsByPlanAndYear($planId, $taxYear);
            $feeTotals    = $this->feeDao->totalsByPlanAndYear($planId, $taxYear);

            $totalDeductions   += $deductible;
            $totalTaxableWd    += $taxableWd;
            $totalDividends    += $incomeTotals['gross'];
            $totalCapGains     += 0.0; // capital gains computed on sale (realized gain/loss in inv_trans)
        }

        $vo->total_market_value    = round($totalMarketValue, 2);
        $vo->total_cost_basis      = round($totalCostBasis, 2);
        $vo->total_unrealized_gain_loss = round($totalMarketValue - $totalCostBasis, 2);
        $vo->total_deductions      = round($totalDeductions, 2);
        $vo->total_taxable_withdrawals = round($totalTaxableWd, 2);
        $vo->total_dividends       = round($totalDividends, 2);
        $vo->total_capital_gains   = round($totalCapGains, 2);

        // Estimated tax: use the tax year ledger if available.
        $ty = $this->taxYearDao->get($dto->crm_person_id ?? $dto->owner_id, $taxYear);
        if ($ty) {
            $vo->total_estimated_tax = (float) ($ty['estimated_tax'] ?? 0.0);
        }

        $vo->registered_value    = round($regValue, 2);
        $vo->non_registered_value= round($nonRegValue, 2);
        $vo->locked_in_value     = round($lockedInValue, 2);
        $vo->tfsa_value          = round($byType['TFSA'], 2);
        $vo->rsp_value           = round($byType['RRSP'], 2);
        $vo->rrif_value          = round($byType['RRIF'], 2);
        $vo->resp_value          = round($byType['RESP'], 2);
        $vo->fhsavalue           = round($byType['FHSA'], 2);
        $vo->lira_value          = round($byType['LIRA'], 2);
        $vo->lrsdp_value         = round($byType['LRSP'], 2);
        $vo->rdsp_value          = round($byType['RDSP'], 2);
        $vo->dpsp_value          = round($byType['DPSP'], 2);

        return $vo;
    }

    /**
     * List all owners with a one-line wealth summary each.
     *
     * @param int $taxYear
     * @return array<int, array> owner summaries
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-024
     */
    public function listOwnerSummaries(int $taxYear): array
    {
        $owners = $this->ownerDao->search([], 1000, 0);
        $out = [];
        foreach ($owners as $o) {
            $vo = $this->wealthSummary((int) $o['owner_id'], $taxYear);
            $out[] = $vo->toArray();
        }
        usort($out, function ($a, $b) {
            return (float) $b['total_market_value'] <=> (float) $a['total_market_value'];
        });
        return $out;
    }
}
