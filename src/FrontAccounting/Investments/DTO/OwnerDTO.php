<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DTO;

/**
 * Data transfer object for a plan owner / beneficial owner / household record.
 *
 * One owner may hold multiple plans across types and institutions. Links to a
 * CRM contact person (ksf_FA_CRM / 0_crm_persons) when the owner is a client
 * contact, and to an FA debtor when the owner is an in-house account.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-024
 */
class OwnerDTO
{
    public $owner_id;
    public $crm_person_id;
    public $debtor_no;
    public $owner_name;
    public $email;
    public $phone;
    public $address;
    public $tax_province;
    public $date_of_birth;
    public $spouse_crm_person_id;
    public $household_id;
    public $created_at;
    public $updated_at;

    public function __construct(array $data = [])
    {
        $this->owner_id           = isset($data['owner_id']) ? (int) $data['owner_id'] : null;
        $this->crm_person_id      = isset($data['crm_person_id']) ? (int) $data['crm_person_id'] : null;
        $this->debtor_no          = isset($data['debtor_no']) ? (int) $data['debtor_no'] : null;
        $this->owner_name         = $data['owner_name'] ?? '';
        $this->email              = $data['email'] ?? '';
        $this->phone              = $data['phone'] ?? '';
        $this->address            = $data['address'] ?? '';
        $this->tax_province       = $data['tax_province'] ?? '';
        $this->date_of_birth      = $data['date_of_birth'] ?? null;
        $this->spouse_crm_person_id = isset($data['spouse_crm_person_id']) ? (int) $data['spouse_crm_person_id'] : null;
        $this->household_id       = $data['household_id'] ?? '';
        $this->created_at         = $data['created_at'] ?? null;
        $this->updated_at         = $data['updated_at'] ?? null;
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
