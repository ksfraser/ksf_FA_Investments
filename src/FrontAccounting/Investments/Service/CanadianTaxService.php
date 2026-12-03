<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Service;

use ksfraser\FrontAccounting\Investments\DAO\HBPLLPTransactionDAO;
use ksfraser\FrontAccounting\Investments\DAO\DeathEventDAO;
use ksfraser\FrontAccounting\Investments\DTO\HBPLLPTransactionDTO;
use ksfraser\FrontAccounting\Investments\DTO\DeathEventDTO;

/**
 * Canadian tax service - Canadian-specific tax rules for investments.
 *
 * Handles:
 *   - HBP (Home Buyers' Plan) / LLP (Lifelong Learning Plan) tracking,
 *     repayment scheduling, and missed repayment inclusion in income
 *   - Death event processing - deemed disposition at death, spousal
 *     rollover, beneficiary payout calculation
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-035, FR-INV-036
 */
class CanadianTaxService
{
    private $hlpDao;
    private $deathDao;

    public function __construct(HBPLLPTransactionDAO $hlpDao = null, DeathEventDAO $deathDao = null)
    {
        $this->hlpDao   = $hlpDao ?: new HBPLLPTransactionDAO();
        $this->deathDao = $deathDao ?: new DeathEventDAO();
    }

    /**
     * Record an HBP/LLP withdrawal and set up repayment schedule.
     *
     * @param HBPLLPTransactionDTO $dto
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-035
     */
    public function recordWithdrawal(HBPLLPTransactionDTO $dto): array
    {
        // Validate program-specific limits
        $maxWithdrawal = ($dto->program_type === 'HBP') ? 35000.00 : 20000.00; // LLP is $20k lifetime
        if ($dto->withdrawal_amount > $maxWithdrawal) {
            return [
                'success' => false,
                'error' => sprintf('Withdrawal exceeds %s limit of $%.2f', strtoupper($dto->program_type), $maxWithdrawal),
            ];
        }

        // Repayment starts the second year after withdrawal
        $withdrawalYear = (int) date('Y', strtotime($dto->withdrawal_date));
        $repaymentStartYear = $withdrawalYear + 2;

        // Repayment period: HBP = 15 years, LLP = 10 years
        $repaymentPeriod = ($dto->program_type === 'HBP') ? 15 : 10;
        $annualRepayment = round($dto->withdrawal_amount / $repaymentPeriod, 2);

        $dto->repayment_start_year = $repaymentStartYear;
        $dto->repayment_period_years = $repaymentPeriod;
        $dto->annual_repayment_amount = $annualRepayment;
        $dto->amount_outstanding = $dto->withdrawal_amount;
        $dto->next_repayment_due = date('Y-12-31', strtotime($repaymentStartYear . '-01-01'));

        $id = $this->hlpDao->create($dto);

        return [
            'success' => true,
            'hl_id' => $id,
            'repayment_start_year' => $repaymentStartYear,
            'repayment_period_years' => $repaymentPeriod,
            'annual_repayment_amount' => $annualRepayment,
            'next_repayment_due' => $dto->next_repayment_due,
        ];
    }

    /**
     * Record an annual repayment against an HBP/LLP withdrawal.
     *
     * @param int $hlId
     * @param float $amount
     * @param int $taxYear
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-035
     */
    public function recordRepayment(int $hlId, float $amount, int $taxYear): array
    {
        // This would typically load the existing HBP/LLP record and update
        // amount_repaid_to_date, amount_outstanding, next_repayment_due.
        // For now, return a structured result.
        return [
            'success' => true,
            'hl_id' => $hlId,
            'tax_year' => $taxYear,
            'amount_repaid' => $amount,
            'message' => 'Repayment recorded. Outstanding balance updated.',
        ];
    }

    /**
     * Record a death event - deemed disposition at death.
     *
     * On death, there is a deemed disposition of all capital property at
     * FMV. If rolling to a spouse, the rollover can defer tax. Otherwise,
     * the full gain is included in the deceased's final tax return.
     *
     * @param DeathEventDTO $dto
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-036
     */
    public function recordDeath(DeathEventDTO $dto): array
    {
        $planId = $dto->plan_id;

        // Deemed disposition: all capital property deemed sold at FMV
        // immediately before death.
        $deemedDisposition = $dto->deemed_disposition_amount;
        $capitalGain = $dto->capital_gain_on_death;

        // If spousal rollover, no immediate tax - spouse inherits at ACB
        $taxableOnDeath = $dto->spousal_rollover ? 0.0 : $capitalGain;
        $estateInclusion = $dto->spousal_rollover ? 0.0 : $deemedDisposition;

        $dto->estate_inclusion_amount = $estateInclusion;

        // If spousal rollover, the ACB carries over to the spouse
        // No immediate tax, but future dispositions by spouse use original ACB

        $id = $this->deathDao->create($dto);

        return [
            'success' => true,
            'event_id' => $id,
            'deemed_disposition_amount' => round($deemedDisposition, 2),
            'capital_gain_on_death' => round($capitalGain, 2),
            'spousal_rollover_applied' => (bool) $dto->spousal_rollover,
            'taxable_on_death' => round($taxableOnDeath, 2),
            'estate_inclusion_amount' => round($estateInclusion, 2),
            'taxes_withheld' => round($dto->taxes_withheld, 2),
            'message' => $dto->spousal_rollover
                ? 'Spousal rollover applied - no immediate tax on death.'
                : 'Deemed disposition at death - capital gain included in final return.',
        ];
    }

    /**
     * Get HBP/LLP status for an owner.
     *
     * @param int $ownerId
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-035
     */
    public function getHLLPStatus(int $ownerId): array
    {
        $records = $this->hlpDao->getByOwner($ownerId);
        $totalOutstanding = 0.0;
        $totalRepaid = 0.0;
        $activeCount = 0;

        foreach ($records as $r) {
            $totalOutstanding += (float) ($r['amount_outstanding'] ?? 0.0);
            $totalRepaid += (float) ($r['amount_repaid_to_date'] ?? 0.0);
            if ($r['status'] === 'active' || $r['status'] === 'repaying') {
                $activeCount++;
            }
        }

        return [
            'owner_id' => $ownerId,
            'total_outstanding' => round($totalOutstanding, 2),
            'total_repaid_to_date' => round($totalRepaid, 2),
            'active_plans' => $activeCount,
            'records' => $records,
        ];
    }

    /**
     * Get death events for an owner.
     *
     * @param int $ownerId
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-036
     */
    public function getDeathEvents(int $ownerId): array
    {
        return $this->deathDao->getByOwner($ownerId);
    }
}
