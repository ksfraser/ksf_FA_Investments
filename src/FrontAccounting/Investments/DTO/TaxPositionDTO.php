<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DTO;

/**
 * Data transfer object for a tax-year position.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-005
 */
class TaxPositionDTO
{
    public $investor_id;
    public $tax_year;
    public $book_net_income;
    public $deductions;
    public $taxable_withdrawals;
    public $grossed_up_dividends;
    public $capital_gains;
    public $taxable_income;
    public $estimated_tax;
    public $marginal_rate;

    public function __construct(array $data = [])
    {
        $this->investor_id          = isset($data['investor_id']) ? (int) $data['investor_id'] : 0;
        $this->tax_year             = (int) ($data['tax_year'] ?? date('Y'));
        $this->book_net_income      = (float) ($data['book_net_income'] ?? 0.0);
        $this->deductions           = (float) ($data['deductions'] ?? 0.0);
        $this->taxable_withdrawals  = (float) ($data['taxable_withdrawals'] ?? 0.0);
        $this->grossed_up_dividends = (float) ($data['grossed_up_dividends'] ?? 0.0);
        $this->capital_gains        = (float) ($data['capital_gains'] ?? 0.0);
        $this->taxable_income       = (float) ($data['taxable_income'] ?? 0.0);
        $this->estimated_tax        = (float) ($data['estimated_tax'] ?? 0.0);
        $this->marginal_rate        = (float) ($data['marginal_rate'] ?? 0.0);
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
