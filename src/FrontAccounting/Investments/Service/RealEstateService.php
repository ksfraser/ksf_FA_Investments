<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Service;

use ksfraser\FrontAccounting\Investments\DAO\RealEstateDAO;

/**
 * Real estate service - personal real estate tracking (not landlord/rental).
 *
 * Computes current market value, equity (value minus mortgage), and annual
 * carrying costs (property tax + insurance).
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-032
 */
class RealEstateService
{
    private $dao;

    public function __construct(RealEstateDAO $dao = null)
    {
        $this->dao = $dao ?: new RealEstateDAO();
    }

    /**
     * Get all real estate for an owner with equity calculations.
     *
     * @param int $ownerId
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-032
     */
    public function getOwnerProperties(int $ownerId): array
    {
        $properties = $this->dao->getByOwner($ownerId);
        $results = [];
        foreach ($properties as $prop) {
            $equity = (float) $prop['current_appraised_value'] - (float) $prop['mortgage_balance'];
            $results[] = array_merge($prop, [
                'equity' => round($equity, 2),
                'loan_to_value' => (float) $prop['current_appraised_value'] > 0
                    ? round((float) $prop['mortgage_balance'] / (float) $prop['current_appraised_value'] * 100, 2)
                    : 0.0,
                'annual_carrying_cost' => round((float) $prop['annual_property_tax'] + (float) $prop['annual_insurance'], 2),
            ]);
        }
        return $results;
    }

    /**
     * Get portfolio-level real estate summary.
     *
     * @param int $ownerId
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-032
     */
    public function getOwnerSummary(int $ownerId): array
    {
        $props = $this->getOwnerProperties($ownerId);
        $totalValue = 0.0;
        $totalMortgage = 0.0;
        $totalEquity = 0.0;
        $totalTaxInsurance = 0.0;
        foreach ($props as $p) {
            $totalValue += (float) $p['current_appraised_value'];
            $totalMortgage += (float) $p['mortgage_balance'];
            $totalEquity += (float) $p['equity'];
            $totalTaxInsurance += (float) $p['annual_property_tax'] + (float) $p['annual_insurance'];
        }
        return [
            'owner_id' => $ownerId,
            'property_count' => count($props),
            'total_market_value' => round($totalValue, 2),
            'total_mortgage_balance' => round($totalMortgage, 2),
            'total_equity' => round($totalEquity, 2),
            'annual_carrying_cost' => round($totalTaxInsurance, 2),
            'properties' => $props,
        ];
    }
}
