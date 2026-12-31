<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DTO;

/**
 * Data transfer object for an in-kind asset transfer between accounts.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-020
 */
class TransferDTO
{
    public $transfer_id;
    public $source_plan_id;
    public $destination_plan_id;
    public $security_id;
    public $symbol;
    public $asset_class;
    public $quantity;
    public $price;
    public $transfer_value;     // quantity × price
    public $source_funding_account_code;
    public $destination_funding_account_code;
    public $transfer_date;
    public $taxable_event = false; // true for cross-type deemed disposition
    public $source_gl_trans_id;
    public $destination_gl_trans_id;

    public function __construct(array $data = [])
    {
        $this->transfer_id                      = isset($data['transfer_id']) ? (int) $data['transfer_id'] : null;
        $this->source_plan_id                   = isset($data['source_plan_id']) ? (int) $data['source_plan_id'] : null;
        $this->destination_plan_id              = isset($data['destination_plan_id']) ? (int) $data['destination_plan_id'] : null;
        $this->security_id                      = isset($data['security_id']) ? (int) $data['security_id'] : null;
        $this->symbol                           = $data['symbol'] ?? '';
        $this->asset_class                      = $data['asset_class'] ?? 'stock';
        $this->quantity                         = (float) ($data['quantity'] ?? 0.0);
        $this->price                            = (float) ($data['price'] ?? 0.0);
        $this->transfer_value                   = (float) ($data['transfer_value'] ?? 0.0);
        $this->source_funding_account_code      = $data['source_funding_account_code'] ?? '';
        $this->destination_funding_account_code = $data['destination_funding_account_code'] ?? '';
        $this->transfer_date                    = $data['transfer_date'] ?? null;
        $this->taxable_event                    = (bool) ($data['taxable_event'] ?? false);
        $this->source_gl_trans_id               = isset($data['source_gl_trans_id']) ? (int) $data['source_gl_trans_id'] : null;
        $this->destination_gl_trans_id          = isset($data['destination_gl_trans_id']) ? (int) $data['destination_gl_trans_id'] : null;
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
