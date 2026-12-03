<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Service;

use ksfraser\FrontAccounting\Investments\DAO\SegregatedFundDAO;

/**
 * Segregated fund service - insurance guarantees, maturity/death benefits,
 * reset features.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-033
 */
class SegregatedFundService
{
    private $dao;

    public function __construct(SegregatedFundDAO $dao = null)
    {
        $this->dao = $dao ?: new SegregatedFundDAO();
    }

    /**
     * Get all segregated funds for a plan with guarantee calculations.
     *
     * @param int $planId
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-033
     */
    public function getPlanFunds(int $planId): array
    {
        $funds = $this->dao->getByPlan($planId);
        $results = [];
        foreach ($funds as $f) {
            $mgPct = (float) $f['maturity_guarantee_pct'];
            $dbPct = (float) $f['death_benefit_guarantee_pct'];
            // If percentage is stored as a whole number (e.g., 75), convert to decimal
            if ($mgPct > 1.0) { $mgPct /= 100.0; }
            if ($dbPct > 1.0) { $dbPct /= 100.0; }
            $maturityValue = (float) $f['current_value'] * $mgPct;
            $deathValue = (float) $f['current_value'] * $dbPct;
            $results[] = array_merge($f, [
                'guaranteed_maturity_value' => round($maturityValue, 2),
                'guaranteed_death_value' => round($deathValue, 2),
                'guarantee_shortfall' => round(max(0, $maturityValue - (float) $f['current_value']), 2),
            ]);
        }
        return $results;
    }

    /**
     * Get summary for all segregated funds in a plan.
     *
     * @param int $planId
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-033
     */
    public function getPlanSummary(int $planId): array
    {
        $funds = $this->getPlanFunds($planId);
        $totalValue = 0.0;
        $totalGuaranteed = 0.0;
        foreach ($funds as $f) {
            $totalValue += (float) $f['current_value'];
            $totalGuaranteed += (float) $f['guaranteed_maturity_value'];
        }
        return [
            'plan_id' => $planId,
            'fund_count' => count($funds),
            'total_market_value' => round($totalValue, 2),
            'total_guaranteed_maturity_value' => round($totalGuaranteed, 2),
            'guarantee_shortfall' => round(max(0, $totalGuaranteed - $totalValue), 2),
            'funds' => $funds,
        ];
    }
}
