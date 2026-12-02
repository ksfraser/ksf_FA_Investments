<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DTO;

/**
 * Data transfer object for an investment plan.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-001
 */
class PlanDTO
{
    public $plan_id;
    public $plan_type;
    public $investor_id;
    public $debtor_no;
    public $account_number;
    public $open_date;
    public $status = 'active';
    public $track_securities = false;
    public $allow_negative_balance = false;
    public $death_date;
    public $beneficial_owner_name = '';
    public $has_successor_holder = false;
    public $successor_holder_name = '';
    public $successor_holder_investor_id;
    public $crm_person_id;
    public $owner_id;
    public $created_at;
    public $updated_at;

    public function __construct(array $data = [])
    {
        $this->plan_id                      = isset($data['plan_id']) ? (int) $data['plan_id'] : null;
        $this->plan_type                    = $data['plan_type'] ?? '';
        $this->investor_id                  = isset($data['investor_id']) ? (int) $data['investor_id'] : null;
        $this->debtor_no                    = isset($data['debtor_no']) ? (int) $data['debtor_no'] : null;
        $this->account_number               = $data['account_number'] ?? '';
        $this->open_date                    = $data['open_date'] ?? null;
        $this->status                       = $data['status'] ?? 'active';
        $this->track_securities             = (bool) ($data['track_securities'] ?? false);
        $this->allow_negative_balance       = (bool) ($data['allow_negative_balance'] ?? false);
        $this->death_date                   = $data['death_date'] ?? null;
        $this->beneficial_owner_name        = $data['beneficial_owner_name'] ?? '';
        $this->has_successor_holder         = (bool) ($data['has_successor_holder'] ?? false);
        $this->successor_holder_name        = $data['successor_holder_name'] ?? '';
        $this->successor_holder_investor_id = isset($data['successor_holder_investor_id']) ? (int) $data['successor_holder_investor_id'] : null;
        $this->crm_person_id                = isset($data['crm_person_id']) ? (int) $data['crm_person_id'] : null;
        $this->owner_id                     = isset($data['owner_id']) ? (int) $data['owner_id'] : null;
        $this->created_at                   = $data['created_at'] ?? null;
        $this->updated_at                   = $data['updated_at'] ?? null;
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
