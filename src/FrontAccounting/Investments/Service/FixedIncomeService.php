<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Service;

use ksfraser\FrontAccounting\Investments\DAO\GuaranteedInvestmentDAO;
use ksfraser\FrontAccounting\Investments\DAO\BondDAO;

/**
 * Fixed income service - GICs, T-Bills, GIAs, bonds.
 *
 * Calculates accrued interest, maturity values, yield-to-maturity, and
 * tracks guaranteed investment certificates and bonds.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-031
 */
class FixedIncomeService
{
    private $giDao;
    private $bondDao;

    public function __construct(GuaranteedInvestmentDAO $giDao = null, BondDAO $bondDao = null)
    {
        $this->giDao   = $giDao ?: new GuaranteedInvestmentDAO();
        $this->bondDao = $bondDao ?: new BondDAO();
    }

    /**
     * Calculate accrued interest for a GIC as of a given date.
     *
     * @param array $gi Guaranteed investment row
     * @param string $asOfDate Date to accrue to (Y-m-d)
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-031
     */
    public function calculateAccruedInterest(array $gi, string $asOfDate): array
    {
        $issueDate = new \DateTime($gi['issue_date']);
        $asOf = new \DateTime($asOfDate);
        $issueDate = $issueDate > $asOf ? $asOf : $issueDate;

        $days = $issueDate->diff($asOf)->days;
        $years = $days / 365.0;

        $principal = (float) $gi['principal_amount'];
        $rate = (float) $gi['interest_rate'];
        $freq = $gi['compounding_frequency'];

        $n = 1; // compounding periods per year
        switch ($freq) {
            case 'annual':   $n = 1; break;
            case 'semi_annual': $n = 2; break;
            case 'quarterly': $n = 4; break;
            case 'monthly':   $n = 12; break;
            case 'daily':     $n = 365; break;
        }

        $accrued = $principal * pow(1 + $rate / $n, $n * $years) - $principal;
        $currentValue = $principal + $accrued;

        return [
            'gi_id' => $gi['gi_id'],
            'principal' => round($principal, 2),
            'accrued_interest' => round($accrued, 2),
            'current_value' => round($currentValue, 2),
            'days_held' => $days,
            'annual_rate' => $rate,
        ];
    }

    /**
     * Calculate yield-to-maturity approximation for a bond.
     *
     * @param array $bond Bond row
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-031
     */
    public function calculateYTM(array $bond): array
    {
        $faceValue = (float) $bond['face_value'];
        $couponRate = (float) $bond['coupon_rate'];
        $currentPrice = (float) $bond['current_market_value'] > 0
            ? (float) $bond['current_market_value']
            : $faceValue;
        $years = $this->yearsBetween($bond['issue_date'], $bond['maturity_date']);
        if ($years <= 0) {
            $years = 1.0;
        }

        $annualCoupon = $faceValue * $couponRate;

        // Approximate YTM formula
        $ytm = (($annualCoupon + (($faceValue - $currentPrice) / $years)))
            / (($faceValue + $currentPrice) / 2.0);

        return [
            'bond_id' => $bond['bond_id'],
            'face_value' => round($faceValue, 2),
            'annual_coupon' => round($annualCoupon, 2),
            'current_price' => round($currentPrice, 2),
            'years_to_maturity' => round($years, 2),
            'approx_ytm' => round($ytm * 100, 4), // as percentage
        ];
    }

    /**
     * Calculate bond duration (Macaulay duration approximation).
     *
     * @param array $bond
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-031
     */
    public function calculateDuration(array $bond): array
    {
        $ytmResult = $this->calculateYTM($bond);
        $ytm = $ytmResult['approx_ytm'] / 100.0;
        $faceValue = (float) $bond['face_value'];
        $couponRate = (float) $bond['coupon_rate'];
        $years = $this->yearsBetween($bond['issue_date'], $bond['maturity_date']);
        if ($years <= 0) {
            $years = 1.0;
        }

        $annualCoupon = $faceValue * $couponRate;
        $weightedYears = 0.0;
        $totalPV = 0.0;

        for ($t = 1; $t <= $years; $t++) {
            $cf = $annualCoupon;
            if ($t == (int) round($years)) {
                $cf += $faceValue;
            }
            $pv = $cf / pow(1 + $ytm, $t);
            $weightedYears += $t * $pv;
            $totalPV += $pv;
        }

        $duration = $totalPV > 0 ? $weightedYears / $totalPV : 0.0;

        return [
            'bond_id' => $bond['bond_id'],
            'duration_years' => round($duration, 2),
            'years_to_maturity' => round($years, 2),
            'ytm' => round($ytm * 100, 4),
        ];
    }

    /**
     * Calculate years between two dates.
     *
     * @param string $date1
     * @param string $date2
     * @return float
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-031
     */
    private function yearsBetween(string $date1, string $date2): float
    {
        $d1 = new \DateTime($date1);
        $d2 = new \DateTime($date2);
        return $d1->diff($d2)->days / 365.0;
    }

    /**
     * Get all GICs for a plan with accrued interest.
     *
     * @param int $planId
     * @param string $asOfDate
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-031
     */
    public function getGIAccruals(int $planId, string $asOfDate): array
    {
        $gis = $this->giDao->getByPlan($planId);
        $results = [];
        foreach ($gis as $gi) {
            $results[] = $this->calculateAccruedInterest($gi, $asOfDate);
        }
        return $results;
    }

    /**
     * Get all bonds for a plan with YTM.
     *
     * @param int $planId
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-031
     */
    public function getBondYields(int $planId): array
    {
        $bonds = $this->bondDao->getByPlan($planId);
        $results = [];
        foreach ($bonds as $bond) {
            $results[] = $this->calculateYTM($bond);
        }
        return $results;
    }
}
