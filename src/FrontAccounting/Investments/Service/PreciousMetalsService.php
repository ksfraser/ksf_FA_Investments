<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Service;

use ksfraser\FrontAccounting\Investments\DAO\PreciousMetalDAO;

/**
 * Precious metals service - physical vs paper, weight, purity, spot price.
 *
 * Computes current market value based on spot price and weight/purity.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-032
 */
class PreciousMetalsService
{
    private $dao;

    public function __construct(PreciousMetalDAO $dao = null)
    {
        $this->dao = $dao ?: new PreciousMetalDAO();
    }

    /**
     * Get all precious metals for a plan with current spot valuation.
     *
     * @param int $planId
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-032
     */
    public function getPlanMetals(int $planId): array
    {
        $metals = $this->dao->getByPlan($planId);
        $results = [];
        foreach ($metals as $m) {
            $pureWeight = (float) $m['weight_oz'] * (float) $m['purity'];
            $marketValue = $pureWeight * (float) $m['current_spot_price_per_oz'];
            $costBasis = (float) $m['weight_oz'] * (float) $m['purchase_price_per_oz'];
            $results[] = array_merge($m, [
                'pure_weight_oz' => round($pureWeight, 6),
                'market_value' => round($marketValue, 2),
                'cost_basis' => round($costBasis, 2),
                'unrealized_gain_loss' => round($marketValue - $costBasis, 2),
            ]);
        }
        return $results;
    }

    /**
     * Get summary for all metals across a plan.
     *
     * @param int $planId
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-032
     */
    public function getPlanSummary(int $planId): array
    {
        $metals = $this->getPlanMetals($planId);
        $totalValue = 0.0;
        $totalCost = 0.0;
        foreach ($metals as $m) {
            $totalValue += (float) $m['market_value'];
            $totalCost += (float) $m['cost_basis'];
        }
        return [
            'plan_id' => $planId,
            'metal_count' => count($metals),
            'total_market_value' => round($totalValue, 2),
            'total_cost_basis' => round($totalCost, 2),
            'total_unrealized_gain_loss' => round($totalValue - $totalCost, 2),
            'metals' => $metals,
        ];
    }
}
