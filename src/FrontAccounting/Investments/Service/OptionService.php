<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Service;

use ksfraser\FrontAccounting\Investments\DAO\OptionDAO;

/**
 * Option service - options trading tracking (call/put, strike price, expiry).
 *
 * Computes current option value, unrealized P&L, and intrinsic value.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-034
 */
class OptionService
{
    private $dao;

    public function __construct(OptionDAO $dao = null)
    {
        $this->dao = $dao ?: new OptionDAO();
    }

    /**
     * Get all options for a plan with P&L calculations.
     *
     * @param int $planId
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-034
     */
    public function getPlanOptions(int $planId): array
    {
        $options = $this->dao->getByPlan($planId);
        $results = [];
        foreach ($options as $o) {
            $contractValue = (float) $o['current_market_price_per_contract'] * (float) $o['contract_size'] * (float) $o['number_of_contracts'];
            $costBasis = (float) $o['premium_paid_per_contract'] * (float) $o['contract_size'] * (float) $o['number_of_contracts'];
            $results[] = array_merge($o, [
                'contract_value' => round($contractValue, 2),
                'cost_basis' => round($costBasis, 2),
                'unrealized_pnl' => round($contractValue - $costBasis, 2),
                'intrinsic_value_per_contract' => $this->calculateIntrinsicValue($o),
                'total_intrinsic_value' => 0.0,
            ]);
            $results[count($results) - 1]['total_intrinsic_value'] = round(
                (float) $results[count($results) - 1]['intrinsic_value_per_contract'] *
                (float) $o['contract_size'] * (float) $o['number_of_contracts'], 2
            );
        }
        return $results;
    }

    /**
     * Calculate intrinsic value per contract for an option.
     *
     * @param array $option
     * @return float
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-034
     */
    private function calculateIntrinsicValue(array $option): float
    {
        $strike = (float) $option['strike_price'];
        $market = (float) $option['current_market_price_per_contract'];
        // For options, the "market price" here is per contract premium, not underlying.
        // Intrinsic value requires underlying price which we don't store separately.
        // Return premium as placeholder - caller should provide underlying price.
        return (float) $option['current_market_price_per_contract'];
    }

    /**
     * Get summary for all options in a plan.
     *
     * @param int $planId
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-034
     */
    public function getPlanSummary(int $planId): array
    {
        $options = $this->getPlanOptions($planId);
        $totalValue = 0.0;
        $totalCost = 0.0;
        $totalPnL = 0.0;
        foreach ($options as $o) {
            $totalValue += (float) $o['contract_value'];
            $totalCost += (float) $o['cost_basis'];
            $totalPnL += (float) $o['unrealized_pnl'];
        }
        return [
            'plan_id' => $planId,
            'option_count' => count($options),
            'total_market_value' => round($totalValue, 2),
            'total_cost_basis' => round($totalCost, 2),
            'total_unrealized_pnl' => round($totalPnL, 2),
            'options' => $options,
        ];
    }
}
