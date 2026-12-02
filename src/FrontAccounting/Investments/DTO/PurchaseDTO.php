<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DTO;

/**
 * Data transfer object for an investment purchase within a registered account.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-017
 */
class PurchaseDTO
{
    public $purchase_id;
    public $plan_id;
    public $security_id;
    public $symbol;
    public $asset_class;
    public $quantity;
    public $price;
    public $amount;          // total purchase amount
    public $funding_account_code;
    public $purchase_date;
    public $allow_negative_balance = false;
    public $gl_trans_id;

    public function __construct(array $data = [])
    {
        $this->purchase_id              = isset($data['purchase_id']) ? (int) $data['purchase_id'] : null;
        $this->plan_id                  = isset($data['plan_id']) ? (int) $data['plan_id'] : null;
        $this->security_id              = isset($data['security_id']) ? (int) $data['security_id'] : null;
        $this->symbol                   = $data['symbol'] ?? '';
        $this->asset_class              = $data['asset_class'] ?? 'stock';
        $this->quantity                 = (float) ($data['quantity'] ?? 0.0);
        $this->price                    = (float) ($data['price'] ?? 0.0);
        $this->amount                   = (float) ($data['amount'] ?? 0.0);
        $this->funding_account_code     = $data['funding_account_code'] ?? '';
        $this->purchase_date            = $data['purchase_date'] ?? null;
        $this->allow_negative_balance   = (bool) ($data['allow_negative_balance'] ?? false);
        $this->gl_trans_id              = isset($data['gl_trans_id']) ? (int) $data['gl_trans_id'] : null;
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
