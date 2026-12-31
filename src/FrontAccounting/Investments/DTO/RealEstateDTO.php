<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DTO;

/**
 * Data transfer object for real estate (personal, not landlord/rental).
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-032
 */
class RealEstateDTO
{
    public $re_id;
    public $plan_id;
    public $owner_id;
    public $property_type;        // principal_residence|vacation_property|rental_property|land|commercial
    public $address;
    public $city;
    public $province;
    public $postal_code;
    public $purchase_date;
    public $purchase_price;
    public $current_appraised_value;
    public $last_appraisal_date;
    public $next_appraisal_date;
    public $mortgage_balance;
    public $annual_property_tax;
    public $annual_insurance;
    public $status;               // active|sold|transferred

    public function __construct(array $data = [])
    {
        $this->re_id                 = isset($data['re_id']) ? (int) $data['re_id'] : null;
        $this->plan_id               = isset($data['plan_id']) ? (int) $data['plan_id'] : null;
        $this->owner_id              = isset($data['owner_id']) ? (int) $data['owner_id'] : null;
        $this->property_type         = $data['property_type'] ?? '';
        $this->address               = $data['address'] ?? '';
        $this->city                  = $data['city'] ?? '';
        $this->province              = $data['province'] ?? '';
        $this->postal_code           = $data['postal_code'] ?? '';
        $this->purchase_date         = $data['purchase_date'] ?? null;
        $this->purchase_price        = (float) ($data['purchase_price'] ?? 0.0);
        $this->current_appraised_value = (float) ($data['current_appraised_value'] ?? 0.0);
        $this->last_appraisal_date   = $data['last_appraisal_date'] ?? null;
        $this->next_appraisal_date   = $data['next_appraisal_date'] ?? null;
        $this->mortgage_balance      = (float) ($data['mortgage_balance'] ?? 0.0);
        $this->annual_property_tax   = (float) ($data['annual_property_tax'] ?? 0.0);
        $this->annual_insurance      = (float) ($data['annual_insurance'] ?? 0.0);
        $this->status                = $data['status'] ?? '';
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
