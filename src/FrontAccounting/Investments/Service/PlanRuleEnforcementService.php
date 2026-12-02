<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Service;

use ksfraser\FrontAccounting\Investments\DAO\ContributionDAO;
use ksfraser\FrontAccounting\Investments\DAO\HoldingDAO;
use ksfraser\FrontAccounting\Investments\DAO\PlanDAO;
use ksfraser\FrontAccounting\Investments\DAO\WithdrawalDAO;
use Ksfraser\Investment\Engine\PlanTypeEngine;

/**
 * Rule enforcement for registered plans.
 *
 * Enforces:
 *   - RRIF minimum withdrawals (CRA factor based on age).
 *   - RRSP/FHSA contribution room used vs annual/lifetime limits.
 *   - Locked-in account (LIRA/LRSP) withdrawal restrictions.
 *   - FHSA lifetime limit.
 *
 * Warnings are returned; enforcement (hard block) is left to the caller/UI.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-027
 */
class PlanRuleEnforcementService
{
    private $planDao;
    private $contribDao;
    private $withdrawalDao;
    private $holdingDao;
    private $planTypeEngine;

    public function __construct(
        PlanDAO $planDao = null,
        ContributionDAO $contribDao = null,
        WithdrawalDAO $withdrawalDao = null,
        HoldingDAO $holdingDao = null,
        PlanTypeEngine $planTypeEngine = null
    ) {
        $this->planDao       = $planDao ?: new PlanDAO();
        $this->contribDao    = $contribDao ?: new ContributionDAO();
        $this->withdrawalDao = $withdrawalDao ?: new WithdrawalDAO();
        $this->holdingDao    = $holdingDao ?: new HoldingDAO();
        $this->planTypeEngine= $planTypeEngine ?: new PlanTypeEngine();
    }

    /**
     * Evaluate all rules for a plan and return warnings/errors.
     *
     * @param int $planId
     * @param int $taxYear
     * @param int $clientAge Age of the plan holder (used for RRIF minimums).
     * @return array ['warnings'=>[], 'errors'=>[]]
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-027
     */
    public function evaluate(int $planId, int $taxYear, int $clientAge = 0): array
    {
        $plan = $this->planDao->get($planId);
        if (!$plan) {
            return ['warnings' => [], 'errors' => ['Plan not found']];
        }
        $planType = $plan['plan_type'];

        try {
            $pt = $this->planTypeEngine->get($planType);
        } catch (\Ksfraser\Investment\Exception\PlanTypeNotFoundException $e) {
            return ['warnings' => [], 'errors' => ['Unknown plan type: ' . $planType]];
        }

        $warnings = [];
        $errors = [];

        // RRIF minimum withdrawal (if past RRIF minimum age).
        if ($planType === 'RRIF' && $clientAge > 0) {
            $minFactor = $this->rrifFactor($clientAge);
            if ($minFactor !== null) {
                // Need plan market value - approximate from holdings.
                $mv = $this->planMarketValue($planId);
                $minimum = round($mv * $minFactor, 2);
                $withdrawn = $this->withdrawalDao->totalTaxable($planId, $taxYear);
                if ($withdrawn < $minimum) {
                    $warnings[] = sprintf(
                        'RRIF minimum withdrawal of $%.2f not yet met for tax year %d (withdrawn $%.2f).',
                        $minimum, $taxYear, $withdrawn
                    );
                }
            }
        }

        // Contribution room for deductible plans (RRSP/FHSA).
        if ($pt->tax_deductible_contributions) {
            $annualLimit = (float) $pt->annual_contribution_limit;
            $lifetimeLimit = (float) $pt->lifetime_limit;
            $used = $this->contribDao->totalDeductible($planId, $taxYear);

            if ($annualLimit > 0 && $used > $annualLimit) {
                $errors[] = sprintf(
                    'RRSP/FHSA annual contribution limit of $%.2f exceeded for tax year %d (used $%.2f).',
                    $annualLimit, $taxYear, $used
                );
            }
            if ($lifetimeLimit > 0 && $used > $lifetimeLimit) {
                $errors[] = sprintf(
                    'FHSA lifetime contribution limit of $%.2f exceeded (used $%.2f).',
                    $lifetimeLimit, $used
                );
            }
        }

        // Locked-in withdrawal restrictions.
        if ($pt->locked_in && $withdrawn = $this->withdrawalDao->totalTaxable($planId, $taxYear)) {
            if ($withdrawn > 0) {
                $warnings[] = sprintf(
                    'Locked-in plan (%s): withdrawals are restricted. $%.2f withdrawn in tax year %d.',
                    $planType, $withdrawn, $taxYear
                );
            }
        }

        return ['warnings' => $warnings, 'errors' => $errors];
    }

    /**
     * Evaluate all plans for an owner.
     *
     * @param int $ownerId
     * @param int $taxYear
     * @param int $clientAge
     * @return array<int, array> planId => evaluation
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-027
     */
    public function evaluateOwner(int $ownerId, int $taxYear, int $clientAge = 0): array
    {
        $plans = $this->planDao->search([], 1000, 0);
        $out = [];
        foreach ($plans as $p) {
            $ownerIdMatch = (isset($p['owner_id']) && (int) $p['owner_id'] === $ownerId)
                || (isset($p['crm_person_id']) && (int) $p['crm_person_id'] === $ownerId)
                || (isset($p['investor_id']) && (int) $p['investor_id'] === $ownerId);
            if (!$ownerIdMatch) {
                continue;
            }
            $out[(int) $p['plan_id']] = $this->evaluate((int) $p['plan_id'], $taxYear, $clientAge);
        }
        return $out;
    }

    /**
     * CRA RRIF minimum withdrawal factor by age (approximate, current factors).
     *
     * @param int $age
     * @return float|null
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-027
     */
    private function rrifFactor(int $age): ?float
    {
        // Approximate CRA RRIF minimum factors (age-based).
        $factors = [
            55 => 0.0286, 56 => 0.0294, 57 => 0.0303, 58 => 0.0313, 59 => 0.0323,
            60 => 0.0333, 61 => 0.0345, 62 => 0.0357, 63 => 0.0370, 64 => 0.0385,
            65 => 0.0400, 66 => 0.0417, 67 => 0.0435, 68 => 0.0455, 69 => 0.0476,
            70 => 0.0500, 71 => 0.0528, 72 => 0.0540, 73 => 0.0553, 74 => 0.0567,
            75 => 0.0582, 76 => 0.0598, 77 => 0.0617, 78 => 0.0636, 79 => 0.0658,
            80 => 0.0682, 81 => 0.0708, 82 => 0.0738, 83 => 0.0771, 84 => 0.0808,
            85 => 0.0851, 86 => 0.0899, 87 => 0.0955, 88 => 0.1021, 89 => 0.1099,
            90 => 0.1192, 91 => 0.1306, 92 => 0.1449, 93 => 0.1639, 94 => 0.1879,
            95 => 0.2000,
        ];
        return $factors[$age] ?? null;
    }

    /**
     * Approximate plan market value from holdings.
     *
     * @param int $planId
     * @return float
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-027
     */
    private function planMarketValue(int $planId): float
    {
        $holdings = $this->holdingDaoSearch($planId);
        $mv = 0.0;
        foreach ($holdings as $h) {
            $mv += (float) ($h['market_value'] ?? 0.0);
        }
        return $mv;
    }

    /**
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-027
     */
    private function holdingDaoSearch(int $planId): array
    {
        return $this->holdingDao->search(['plan_id' => $planId], 1000, 0);
    }
}
