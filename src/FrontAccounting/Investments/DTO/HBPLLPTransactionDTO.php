<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DTO;

/**
 * Data transfer object for HBP (Home Buyers' Plan) / LLP (Lifelong Learning
 * Plan) tracking - RRSP withdrawals used for home purchase or education,
 * with repayment schedule.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-035
 */
class HBPLLPTransactionDTO
{
    public $hl_id;
    public $plan_id;
    public $owner_id;
    public $program_type;           // HBP|LLP
    public $withdrawal_date;
    public $withdrawal_amount;
    public $total_eligible_amount;
    public $repayment_start_year;
    public $repayment_period_years;
    public $annual_repayment_amount;
    public $amount_repaid_to_date;
    public $amount_outstanding;
    public $next_repayment_due;
    public $status;                 // active|repaying|completed|defaulted|reverted_to_income

    public function __construct(array $data = [])
    {
        $this->hl_id                   = isset($data['hl_id']) ? (int) $data['hl_id'] : null;
        $this->plan_id                 = isset($data['plan_id']) ? (int) $data['plan_id'] : null;
        $this->owner_id                = isset($data['owner_id']) ? (int) $data['owner_id'] : null;
        $this->program_type            = $data['program_type'] ?? '';
        $this->withdrawal_date         = $data['withdrawal_date'] ?? null;
        $this->withdrawal_amount       = (float) ($data['withdrawal_amount'] ?? 0.0);
        $this->total_eligible_amount   = (float) ($data['total_eligible_amount'] ?? 0.0);
        $this->repayment_start_year    = (int) ($data['repayment_start_year'] ?? 0);
        $this->repayment_period_years  = (int) ($data['repayment_period_years'] ?? 0);
        $this->annual_repayment_amount = (float) ($data['annual_repayment_amount'] ?? 0.0);
        $this->amount_repaid_to_date   = (float) ($data['amount_repaid_to_date'] ?? 0.0);
        $this->amount_outstanding      = (float) ($data['amount_outstanding'] ?? 0.0);
        $this->next_repayment_due      = $data['next_repayment_due'] ?? null;
        $this->status                  = $data['status'] ?? '';
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
