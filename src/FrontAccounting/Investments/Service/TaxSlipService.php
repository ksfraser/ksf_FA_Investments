<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Service;

use ksfraser\FrontAccounting\Investments\DAO\ContributionDAO;
use ksfraser\FrontAccounting\Investments\DAO\IncomeDistributionDAO;
use ksfraser\FrontAccounting\Investments\DAO\PlanDAO;
use ksfraser\FrontAccounting\Investments\DAO\WithdrawalDAO;

/**
 * Tax slip generation from investment transaction data.
 *
 * Generates slip box data (not the actual CRA forms) for:
 *   - T4RSP (RRSP withdrawals)
 *   - T4RIF (RRIF withdrawals)
 *   - T5 (dividends/interest from non-registered accounts)
 *   - T4A (RESP/RDSP/DPSP distributions)
 *   - T4FHSA (FHSA withdrawals)
 *   - NR4 (non-resident tax withheld)
 *
 * This is a calculation/helper service; actual slip printing/form filing is
 * out of scope.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-028
 */
class TaxSlipService
{
    private $planDao;
    private $contribDao;
    private $withdrawalDao;
    private $incomeDao;
    private $planTypeEngine;

    public function __construct(
        PlanDAO $planDao = null,
        ContributionDAO $contribDao = null,
        WithdrawalDAO $withdrawalDao = null,
        IncomeDistributionDAO $incomeDao = null,
        \Ksfraser\Investment\Engine\PlanTypeEngine $planTypeEngine = null
    ) {
        $this->planDao      = $planDao ?: new PlanDAO();
        $this->contribDao   = $contribDao ?: new ContributionDAO();
        $this->withdrawalDao= $withdrawalDao ?: new WithdrawalDAO();
        $this->incomeDao    = $incomeDao ?: new IncomeDistributionDAO();
        $this->planTypeEngine = $planTypeEngine ?: new \Ksfraser\Investment\Engine\PlanTypeEngine();
    }

    /**
     * Generate all applicable slips for a plan in a tax year.
     *
     * @param int $planId
     * @param int $taxYear
     * @return array ['slips'=>[]] where each slip is ['slip_type'=>..., 'boxes'=>[], 'recipient'=>...]
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-028
     */
    public function generateForPlan(int $planId, int $taxYear): array
    {
        $plan = $this->planDao->get($planId);
        if (!$plan) {
            return ['slips' => [], 'errors' => ['Plan not found']];
        }
        $planType = $plan['plan_type'];

        try {
            $pt = $this->planTypeEngine->get($planType);
        } catch (\Ksfraser\Investment\Exception\PlanTypeNotFoundException $e) {
            return ['slips' => [], 'errors' => ['Unknown plan type: ' . $planType]];
        }

        $slips = [];

        // Withdrawals -> T4RSP / T4RIF / T4FHSA / T4A.
        $withdrawals = $this->withdrawalDao->search(['plan_id' => $planId, 'tax_year' => $taxYear], 1000, 0);
        $grossWd = 0.0;
        $withheldWd = 0.0;
        foreach ($withdrawals as $w) {
            $grossWd  += (float) ($w['gross'] ?? 0.0);
            $withheldWd += (float) ($w['withholding'] ?? 0.0);
        }
        if ($grossWd > 0) {
            $slipType = $this->slipTypeForPlan($planType);
            $slips[] = [
                'slip_type' => $slipType,
                'recipient' => [
                    'plan_id' => $planId,
                    'plan_type' => $planType,
                    'tax_year' => $taxYear,
                ],
                'boxes' => [
                    'gross_withdrawal' => round($grossWd, 2),
                    'tax_withheld' => round($withheldWd, 2),
                    'net_withdrawal' => round($grossWd - $withheldWd, 2),
                ],
            ];
        }

        // RRSP/FHSA contributions -> receipt (not a CRA slip, but reported).
        $contribs = $this->contribDao->search(['plan_id' => $planId, 'tax_year' => $taxYear], 1000, 0);
        $deductible = 0.0;
        foreach ($contribs as $c) {
            $deductible += (float) ($c['deductible'] ?? 0.0);
        }
        if ($deductible > 0) {
            $slips[] = [
                'slip_type' => 'RRSP_RECEIPT',
                'recipient' => [
                    'plan_id' => $planId,
                    'plan_type' => $planType,
                    'tax_year' => $taxYear,
                ],
                'boxes' => [
                    'deductible_contribution' => round($deductible, 2),
                    'receipt_count' => count($contribs),
                ],
            ];
        }

        // Income distributions -> T5 / T3 / T4A / NR4.
        $incomes = $this->incomeDao->search(['plan_id' => $planId, 'tax_year' => $taxYear], 1000, 0);
        $grossDiv = 0.0;
        $grossInt = 0.0;
        $foreignTax = 0.0;
        foreach ($incomes as $i) {
            $amt = (float) ($i['gross_amount'] ?? 0.0);
            if (in_array($i['sub_type'], ['dividend', 'foreign_dividend'])) {
                $grossDiv += $amt;
            } elseif ($i['sub_type'] === 'interest') {
                $grossInt += $amt;
            }
            $foreignTax += (float) ($i['foreign_tax_paid'] ?? 0.0);
        }
        if ($grossDiv > 0 || $grossInt > 0) {
            $slipType = $pt->tax_free_growth ? 'NONE' : 'T5';
            if ($grossDiv > 0) {
                $slips[] = [
                    'slip_type' => $slipType,
                    'recipient' => [
                        'plan_id' => $planId,
                        'plan_type' => $planType,
                        'tax_year' => $taxYear,
                    ],
                    'boxes' => [
                        'dividends' => round($grossDiv, 2),
                        'interest' => round($grossInt, 2),
                        'foreign_tax_paid' => round($foreignTax, 2),
                    ],
                ];
            }
        }

        return ['slips' => $slips, 'errors' => []];
    }

    /**
     * Map a plan type to its withdrawal slip type.
     *
     * @param string $planType
     * @return string
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-028
     */
    private function slipTypeForPlan(string $planType): string
    {
        $map = [
            'RRSP' => 'T4RSP',
            'RRIF' => 'T4RIF',
            'FHSA' => 'T4FHSA',
            'RESP' => 'T4A',
            'RDSP' => 'T4A',
            'DPSP' => 'T4PSP',
            'LIRA' => 'T4RIF',
            'LRSP' => 'T4RIF',
            'TFSA' => 'NONE',
        ];
        return $map[$planType] ?? 'T4RSP';
    }

    /**
     * Generate slips for all plans of an owner.
     *
     * @param int $ownerId
     * @param int $taxYear
     * @return array<int, array> planId => slips result
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-028
     */
    public function generateForOwner(int $ownerId, int $taxYear): array
    {
        $plans = $this->planDao->search([], 1000, 0);
        $out = [];
        foreach ($plans as $p) {
            $ownerMatch = (isset($p['crm_person_id']) && (int) $p['crm_person_id'] === $ownerId)
                || (isset($p['owner_id']) && (int) $p['owner_id'] === $ownerId)
                || (isset($p['investor_id']) && (int) $p['investor_id'] === $ownerId);
            if (!$ownerMatch) {
                continue;
            }
            $out[(int) $p['plan_id']] = $this->generateForPlan((int) $p['plan_id'], $taxYear);
        }
        return $out;
    }
}
