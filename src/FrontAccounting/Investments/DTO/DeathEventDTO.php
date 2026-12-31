<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DTO;

/**
 * Data transfer object for death events / estate processing - deemed
 * disposition at death, spousal rollover, beneficiary payout processing.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-036
 */
class DeathEventDTO
{
    public $event_id;
    public $plan_id;
    public $owner_id;
    public $date_of_death;
    public $date_reported;
    public $deemed_disposition_amount;
    public $capital_gain_on_death;
    public $spousal_rollover;
    public $spouse_crm_person_id;
    public $beneficiary_payout_amount;
    public $estate_inclusion_amount;
    public $taxes_withheld;
    public $final_tax_return_filed;
    public $clearance_certificate_obtained;
    public $status;               // reported|processing|settled|closed

    public function __construct(array $data = [])
    {
        $this->event_id                = isset($data['event_id']) ? (int) $data['event_id'] : null;
        $this->plan_id                 = isset($data['plan_id']) ? (int) $data['plan_id'] : null;
        $this->owner_id                = isset($data['owner_id']) ? (int) $data['owner_id'] : null;
        $this->date_of_death           = $data['date_of_death'] ?? null;
        $this->date_reported           = $data['date_reported'] ?? null;
        $this->deemed_disposition_amount = (float) ($data['deemed_disposition_amount'] ?? 0.0);
        $this->capital_gain_on_death   = (float) ($data['capital_gain_on_death'] ?? 0.0);
        $this->spousal_rollover        = (bool) ($data['spousal_rollover'] ?? false);
        $this->spouse_crm_person_id    = isset($data['spouse_crm_person_id']) ? (int) $data['spouse_crm_person_id'] : null;
        $this->beneficiary_payout_amount = (float) ($data['beneficiary_payout_amount'] ?? 0.0);
        $this->estate_inclusion_amount = (float) ($data['estate_inclusion_amount'] ?? 0.0);
        $this->taxes_withheld          = (float) ($data['taxes_withheld'] ?? 0.0);
        $this->final_tax_return_filed  = (bool) ($data['final_tax_return_filed'] ?? false);
        $this->clearance_certificate_obtained = (bool) ($data['clearance_certificate_obtained'] ?? false);
        $this->status                  = $data['status'] ?? '';
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
