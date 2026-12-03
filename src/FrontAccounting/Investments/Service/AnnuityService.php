<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Service;

use ksfraser\FrontAccounting\Investments\DAO\AnnuityDAO;

/**
 * Annuity service - payout schedule, life-contingent vs period certain,
 * commencement date, beneficiary options.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-033
 */
class AnnuityService
{
    private $dao;

    public function __construct(AnnuityDAO $dao = null)
    {
        $this->dao = $dao ?: new AnnuityDAO();
    }

    /**
     * Get all annuities for a plan with payout calculations.
     *
     * @param int $planId
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-033
     */
    public function getPlanAnnuities(int $planId): array
    {
        $annuities = $this->dao->getByPlan($planId);
        $results = [];
        foreach ($annuities as $a) {
            $annualPayout = (float) $a['monthly_payout'] * 12.0;
            $totalPayoutOverPeriod = $annualPayout * (float) $a['guarantee_period_years'];
            $results[] = array_merge($a, [
                'annual_payout' => round($annualPayout, 2),
                'total_payout_over_guarantee_period' => round($totalPayoutOverPeriod, 2),
                'payout_rate' => (float) $a['purchase_price'] > 0
                    ? round($annualPayout / (float) $a['purchase_price'] * 100, 2)
                    : 0.0,
            ]);
        }
        return $results;
    }

    /**
     * Get summary for all annuities in a plan.
     *
     * @param int $planId
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-033
     */
    public function getPlanSummary(int $planId): array
    {
        $annuities = $this->getPlanAnnuities($planId);
        $totalPurchase = 0.0;
        $totalCurrentValue = 0.0;
        $totalAnnualPayout = 0.0;
        foreach ($annuities as $a) {
            $totalPurchase += (float) $a['purchase_price'];
            $totalCurrentValue += (float) $a['current_value'];
            $totalAnnualPayout += (float) $a['annual_payout'];
        }
        return [
            'plan_id' => $planId,
            'annuity_count' => count($annuities),
            'total_purchase_price' => round($totalPurchase, 2),
            'total_current_value' => round($totalCurrentValue, 2),
            'total_annual_payout' => round($totalAnnualPayout, 2),
            'overall_payout_rate' => (float) $totalPurchase > 0
                ? round($totalAnnualPayout / $totalPurchase * 100, 2)
                : 0.0,
            'annuities' => $annuities,
        ];
    }
}
