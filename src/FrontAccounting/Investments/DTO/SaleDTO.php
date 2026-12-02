<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DTO;

/**
 * Data transfer object for an investment sale within a registered account.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-019
 */
class SaleDTO
{
    public $sale_id;
    public $plan_id;
    public $security_id;
    public $symbol;
    public $asset_class;
    public $quantity;
    public $price;
    public $proceeds;           // total sale proceeds
    public $realized_gain_loss; // proceeds − cost basis of sold units
    public $funding_account_code;
    public $sale_date;
    public $gl_trans_id;
    public $withdrawal_id;      // taxable withdrawal record for registered plans

    public function __construct(array $data = [])
    {
        $this->sale_id             = isset($data['sale_id']) ? (int) $data['sale_id'] : null;
        $this->plan_id             = isset($data['plan_id']) ? (int) $data['plan_id'] : null;
        $this->security_id         = isset($data['security_id']) ? (int) $data['security_id'] : null;
        $this->symbol              = $data['symbol'] ?? '';
        $this->asset_class         = $data['asset_class'] ?? 'stock';
        $this->quantity            = (float) ($data['quantity'] ?? 0.0);
        $this->price               = (float) ($data['price'] ?? 0.0);
        $this->proceeds            = (float) ($data['proceeds'] ?? 0.0);
        $this->realized_gain_loss  = (float) ($data['realized_gain_loss'] ?? 0.0);
        $this->funding_account_code= $data['funding_account_code'] ?? '';
        $this->sale_date           = $data['sale_date'] ?? null;
        $this->gl_trans_id         = isset($data['gl_trans_id']) ? (int) $data['gl_trans_id'] : null;
        $this->withdrawal_id       = isset($data['withdrawal_id']) ? (int) $data['withdrawal_id'] : null;
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
