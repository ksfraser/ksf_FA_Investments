<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DTO;

/**
 * Immutable value object: aggregated wealth summary for one beneficial owner
 * (individual or household) across all plans, securities, income and fees.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-024
 */
class WealthSummaryVO
{
    public $owner_id;
    public $owner_name;
    public $crm_person_id;
    public $debtor_no;
    public $household_id;
    public $tax_province;
    public $plan_count;
    public $total_market_value;
    public $total_cost_basis;
    public $total_unrealized_gain_loss;
    public $total_book_income;         // book P&L attributable to owner
    public $total_deductions;          // RRSP/FHSA contributions (deductible)
    public $total_taxable_withdrawals;
    public $total_dividends;           // gross dividends
    public $total_capital_gains;
    public $total_estimated_tax;
    public $registered_value;          // RRSP/TFSA/RESP/RRIF/LIRA/LRSP/FHSA/RDSP
    public $non_registered_value;
    public $locked_in_value;           // LIRA/LRSP/RRIF locked-in
    public $tfsa_value;                // tax-free
    public $rsp_value;                 // RRSP
    public $rrif_value;                // RRIF
    public $resp_value;                // RESP
    public $fhsavalue;                 // FHSA
    public $lira_value;                // LIRA
    public $lrsdp_value;               // LRSP
    public $rdsp_value;                // RDSP
    public $dpsp_value;                // DPSP

    public function __construct(array $data = [])
    {
        $this->owner_id            = isset($data['owner_id']) ? (int) $data['owner_id'] : null;
        $this->owner_name          = $data['owner_name'] ?? '';
        $this->crm_person_id       = isset($data['crm_person_id']) ? (int) $data['crm_person_id'] : null;
        $this->debtor_no           = isset($data['debtor_no']) ? (int) $data['debtor_no'] : null;
        $this->household_id        = $data['household_id'] ?? '';
        $this->tax_province        = $data['tax_province'] ?? '';
        $this->plan_count          = (int) ($data['plan_count'] ?? 0);
        $this->total_market_value  = (float) ($data['total_market_value'] ?? 0.0);
        $this->total_cost_basis    = (float) ($data['total_cost_basis'] ?? 0.0);
        $this->total_unrealized_gain_loss = (float) ($data['total_unrealized_gain_loss'] ?? 0.0);
        $this->total_book_income   = (float) ($data['total_book_income'] ?? 0.0);
        $this->total_deductions    = (float) ($data['total_deductions'] ?? 0.0);
        $this->total_taxable_withdrawals = (float) ($data['total_taxable_withdrawals'] ?? 0.0);
        $this->total_dividends     = (float) ($data['total_dividends'] ?? 0.0);
        $this->total_capital_gains = (float) ($data['total_capital_gains'] ?? 0.0);
        $this->total_estimated_tax = (float) ($data['total_estimated_tax'] ?? 0.0);
        $this->registered_value    = (float) ($data['registered_value'] ?? 0.0);
        $this->non_registered_value= (float) ($data['non_registered_value'] ?? 0.0);
        $this->locked_in_value     = (float) ($data['locked_in_value'] ?? 0.0);
        $this->tfsa_value          = (float) ($data['tfsa_value'] ?? 0.0);
        $this->rsp_value           = (float) ($data['rsp_value'] ?? 0.0);
        $this->rrif_value          = (float) ($data['rrif_value'] ?? 0.0);
        $this->resp_value          = (float) ($data['resp_value'] ?? 0.0);
        $this->fhsavalue           = (float) ($data['fhsavalue'] ?? 0.0);
        $this->lira_value          = (float) ($data['lira_value'] ?? 0.0);
        $this->lrsdp_value         = (float) ($data['lrsdp_value'] ?? 0.0);
        $this->rdsp_value          = (float) ($data['rdsp_value'] ?? 0.0);
        $this->dpsp_value          = (float) ($data['dpsp_value'] ?? 0.0);
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
