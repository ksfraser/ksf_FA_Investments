<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DTO;

/**
 * Data transfer object for GICs / T-Bills / Guaranteed Investment Accounts.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-031
 */
class GuaranteedInvestmentDTO
{
    public $gi_id;
    public $plan_id;
    public $institution;
    public $investment_type;        // GIC|T_BILL|GIA|HISA
    public $principal_amount;
    public $interest_rate;
    public $compounding_frequency;  // annual|semi_annual|quarterly|monthly|daily
    public $term_months;
    public $issue_date;
    public $maturity_date;
    public $early_withdrawal_penalty_pct;
    public $auto_renew;
    public $redeemable;
    public $current_value;
    public $status;                 // active|matured|redeemed|expired

    public function __construct(array $data = [])
    {
        $this->gi_id                      = isset($data['gi_id']) ? (int) $data['gi_id'] : null;
        $this->plan_id                    = isset($data['plan_id']) ? (int) $data['plan_id'] : null;
        $this->institution                = $data['institution'] ?? '';
        $this->investment_type            = $data['investment_type'] ?? '';
        $this->principal_amount           = (float) ($data['principal_amount'] ?? 0.0);
        $this->interest_rate              = (float) ($data['interest_rate'] ?? 0.0);
        $this->compounding_frequency      = $data['compounding_frequency'] ?? '';
        $this->term_months                = (int) ($data['term_months'] ?? 0);
        $this->issue_date                 = $data['issue_date'] ?? null;
        $this->maturity_date              = $data['maturity_date'] ?? null;
        $this->early_withdrawal_penalty_pct = (float) ($data['early_withdrawal_penalty_pct'] ?? 0.0);
        $this->auto_renew                 = (bool) ($data['auto_renew'] ?? false);
        $this->redeemable                 = (bool) ($data['redeemable'] ?? false);
        $this->current_value              = (float) ($data['current_value'] ?? 0.0);
        $this->status                     = $data['status'] ?? '';
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
