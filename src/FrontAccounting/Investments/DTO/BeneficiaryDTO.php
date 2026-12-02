<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DTO;

/**
 * Data transfer object for a plan beneficiary or successor holder.
 *
 * A beneficiary receives a payout on the holder's death (deemed disposition
 * applies). A successor holder steps into the account (TFSA/RRSP/RRIF spouse):
 * no deemed disposition and the successor's own contribution limits are
 * unaffected. `revocable` indicates whether the designation can be changed.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-009
 */
class BeneficiaryDTO
{
    public $beneficiary_id;
    public $plan_id;
    public $beneficiary_type = 'beneficiary'; // beneficiary | successor_holder
    public $beneficiary_name;
    public $relationship;
    public $share = 0.00;
    public $revocable = true; // true = revocable, false = irrevocable/non-revocable
    public $last_updated;
    public $crm_person_id;
    public $contact_id;

    public function __construct(array $data = [])
    {
        $this->beneficiary_id   = isset($data['beneficiary_id']) ? (int) $data['beneficiary_id'] : null;
        $this->plan_id          = isset($data['plan_id']) ? (int) $data['plan_id'] : null;
        $this->beneficiary_type = $data['beneficiary_type'] ?? 'beneficiary';
        $this->beneficiary_name = $data['beneficiary_name'] ?? '';
        $this->relationship     = $data['relationship'] ?? '';
        $this->share            = (float) ($data['share'] ?? 0.0);
        $this->revocable        = (bool) ($data['revocable'] ?? true);
        $this->last_updated     = $data['last_updated'] ?? null;
        $this->crm_person_id    = isset($data['crm_person_id']) ? (int) $data['crm_person_id'] : null;
        $this->contact_id       = isset($data['contact_id']) ? (int) $data['contact_id'] : null;
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
