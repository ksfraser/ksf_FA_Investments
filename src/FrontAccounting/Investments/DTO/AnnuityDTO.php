<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DTO;

/**
 * Data transfer object for annuities - payout schedule, life-contingent vs
 * period certain, commencement date, beneficiary options.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-033
 */
class AnnuityDTO
{
    public $annuity_id;
    public $plan_id;
    public $annuitant_crm_person_id;
    public $issuer;
    public $contract_number;
    public $annuity_type;           // life_contingent|period_certain|variable|indexed|immediate|deferred
    public $purchase_price;
    public $monthly_payout;
    public $payout_frequency;       // monthly|quarterly|semi_annual|annual
    public $commencement_date;
    public $deferral_period_months;
    public $period_certain_years;
    public $guarantee_period_years;
    public $beneficiary_on_death;
    public $spousal_continuation;
    public $current_value;
    public $status;                 // active|payout|surrendered|death_claim|expired

    public function __construct(array $data = [])
    {
        $this->annuity_id             = isset($data['annuity_id']) ? (int) $data['annuity_id'] : null;
        $this->plan_id                = isset($data['plan_id']) ? (int) $data['plan_id'] : null;
        $this->annuitant_crm_person_id = isset($data['annuitant_crm_person_id']) ? (int) $data['annuitant_crm_person_id'] : null;
        $this->issuer                 = $data['issuer'] ?? '';
        $this->contract_number        = $data['contract_number'] ?? '';
        $this->annuity_type           = $data['annuity_type'] ?? '';
        $this->purchase_price         = (float) ($data['purchase_price'] ?? 0.0);
        $this->monthly_payout         = (float) ($data['monthly_payout'] ?? 0.0);
        $this->payout_frequency       = $data['payout_frequency'] ?? '';
        $this->commencement_date      = $data['commencement_date'] ?? null;
        $this->deferral_period_months = (int) ($data['deferral_period_months'] ?? 0);
        $this->period_certain_years   = isset($data['period_certain_years']) ? (int) $data['period_certain_years'] : null;
        $this->guarantee_period_years = isset($data['guarantee_period_years']) ? (int) $data['guarantee_period_years'] : null;
        $this->beneficiary_on_death   = (bool) ($data['beneficiary_on_death'] ?? false);
        $this->spousal_continuation   = (bool) ($data['spousal_continuation'] ?? false);
        $this->current_value          = (float) ($data['current_value'] ?? 0.0);
        $this->status                 = $data['status'] ?? '';
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
