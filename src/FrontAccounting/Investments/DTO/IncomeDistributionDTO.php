<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DTO;

/**
 * Data transfer object for an income / distribution transaction within a
 * registered or non-registered account (dividend, interest, capital gains
 * distribution, return of capital, foreign dividend).
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-025
 */
class IncomeDistributionDTO
{
    public $distribution_id;
    public $plan_id;
    public $security_id;
    public $symbol;
    public $sub_type;          // dividend|interest|capital_gain_distribution|return_of_capital|foreign_dividend
    public $gross_amount;
    public $withholding_tax;
    public $net_amount;
    public $eligible_dividend = false;
    public $foreign_tax_paid;
    public $tax_year;
    public $reporting_slip;    // T5, T3, T4A, NR4, etc.
    public $gl_trans_id;
    public $distribution_date;
    public $reinvested = false;
    public $created_at;

    public function __construct(array $data = [])
    {
        $this->distribution_id  = isset($data['distribution_id']) ? (int) $data['distribution_id'] : null;
        $this->plan_id          = isset($data['plan_id']) ? (int) $data['plan_id'] : null;
        $this->security_id      = isset($data['security_id']) ? (int) $data['security_id'] : null;
        $this->symbol           = $data['symbol'] ?? '';
        $this->sub_type         = $data['sub_type'] ?? '';
        $this->gross_amount     = (float) ($data['gross_amount'] ?? 0.0);
        $this->withholding_tax  = (float) ($data['withholding_tax'] ?? 0.0);
        $this->net_amount       = (float) ($data['net_amount'] ?? 0.0);
        $this->eligible_dividend= (bool) ($data['eligible_dividend'] ?? false);
        $this->foreign_tax_paid = (float) ($data['foreign_tax_paid'] ?? 0.0);
        $this->tax_year         = (int) ($data['tax_year'] ?? date('Y'));
        $this->reporting_slip   = $data['reporting_slip'] ?? null;
        $this->gl_trans_id      = isset($data['gl_trans_id']) ? (int) $data['gl_trans_id'] : null;
        $this->distribution_date= $data['distribution_date'] ?? null;
        $this->reinvested       = (bool) ($data['reinvested'] ?? false);
        $this->created_at       = $data['created_at'] ?? null;
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
