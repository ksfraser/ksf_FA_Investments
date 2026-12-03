<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DTO;

/**
 * Data transfer object for segregated funds - insurance guarantees,
 * reset features, insurance wrapper.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-033
 */
class SegregatedFundDTO
{
    public $sf_id;
    public $plan_id;
    public $security_id;
    public $fund_name;
    public $insurance_company;
    public $contract_number;
    public $maturity_guarantee_pct;
    public $death_benefit_guarantee_pct;
    public $reset_feature;
    public $last_reset_date;
    public $next_reset_date;
    public $maturity_date;
    public $annuitant_age;
    public $beneficiary_on_death;
    public $current_value;
    public $guaranteed_value;
    public $status;               // active|matured|surrendered|death_claim

    public function __construct(array $data = [])
    {
        $this->sf_id                     = isset($data['sf_id']) ? (int) $data['sf_id'] : null;
        $this->plan_id                   = isset($data['plan_id']) ? (int) $data['plan_id'] : null;
        $this->security_id               = isset($data['security_id']) ? (int) $data['security_id'] : null;
        $this->fund_name                 = $data['fund_name'] ?? '';
        $this->insurance_company         = $data['insurance_company'] ?? '';
        $this->contract_number           = $data['contract_number'] ?? '';
        $this->maturity_guarantee_pct    = (float) ($data['maturity_guarantee_pct'] ?? 0.0);
        $this->death_benefit_guarantee_pct = (float) ($data['death_benefit_guarantee_pct'] ?? 0.0);
        $this->reset_feature             = (bool) ($data['reset_feature'] ?? false);
        $this->last_reset_date           = $data['last_reset_date'] ?? null;
        $this->next_reset_date           = $data['next_reset_date'] ?? null;
        $this->maturity_date             = $data['maturity_date'] ?? null;
        $this->annuitant_age             = isset($data['annuitant_age']) ? (int) $data['annuitant_age'] : null;
        $this->beneficiary_on_death      = (bool) ($data['beneficiary_on_death'] ?? false);
        $this->current_value             = (float) ($data['current_value'] ?? 0.0);
        $this->guaranteed_value          = (float) ($data['guaranteed_value'] ?? 0.0);
        $this->status                    = $data['status'] ?? '';
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
