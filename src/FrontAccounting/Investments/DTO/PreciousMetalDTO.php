<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DTO;

/**
 * Data transfer object for precious metals - physical vs paper, weight,
 * purity, storage location, spot price vs premium.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-032
 */
class PreciousMetalDTO
{
    public $pm_id;
    public $plan_id;
    public $metal_type;           // gold|silver|platinum|palladium
    public $holding_type;         // physical|paper|etf
    public $weight_oz;
    public $purity;               // fineness as decimal
    public $purchase_price_per_oz;
    public $current_spot_price_per_oz;
    public $storage_location;
    public $storage_fee_annual;
    public $insurance_annual;
    public $acquired_date;
    public $status;               // active|sold|stored|in_transit

    public function __construct(array $data = [])
    {
        $this->pm_id                   = isset($data['pm_id']) ? (int) $data['pm_id'] : null;
        $this->plan_id                 = isset($data['plan_id']) ? (int) $data['plan_id'] : null;
        $this->metal_type              = $data['metal_type'] ?? '';
        $this->holding_type            = $data['holding_type'] ?? '';
        $this->weight_oz               = (float) ($data['weight_oz'] ?? 0.0);
        $this->purity                  = (float) ($data['purity'] ?? 0.0);
        $this->purchase_price_per_oz   = (float) ($data['purchase_price_per_oz'] ?? 0.0);
        $this->current_spot_price_per_oz = (float) ($data['current_spot_price_per_oz'] ?? 0.0);
        $this->storage_location        = $data['storage_location'] ?? '';
        $this->storage_fee_annual      = (float) ($data['storage_fee_annual'] ?? 0.0);
        $this->insurance_annual        = (float) ($data['insurance_annual'] ?? 0.0);
        $this->acquired_date           = $data['acquired_date'] ?? null;
        $this->status                  = $data['status'] ?? '';
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
