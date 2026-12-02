<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DTO;

/**
 * Data transfer object for an investment transaction register row (inv_trans).
 *
 * Mirrors the balanced double-entry posted to native FA 0_gl_trans via
 * gl_trans_type/gl_trans_no, while carrying investment-specific dimensions
 * (symbol, quantity, price, sub_type).
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-021
 */
class InvTransDTO
{
    public $inv_trans_id;
    public $plan_id;
    public $security_id;
    public $symbol;
    public $sub_type;
    public $quantity;
    public $price;
    public $amount;
    public $gl_trans_type;
    public $gl_trans_no;
    public $trans_date;
    public $memo;

    public function __construct(array $data = [])
    {
        $this->inv_trans_id   = isset($data['inv_trans_id']) ? (int) $data['inv_trans_id'] : null;
        $this->plan_id        = isset($data['plan_id']) ? (int) $data['plan_id'] : null;
        $this->security_id    = isset($data['security_id']) ? (int) $data['security_id'] : null;
        $this->symbol         = $data['symbol'] ?? '';
        $this->sub_type       = $data['sub_type'] ?? '';
        $this->quantity       = (float) ($data['quantity'] ?? 0.0);
        $this->price          = (float) ($data['price'] ?? 0.0);
        $this->amount         = (float) ($data['amount'] ?? 0.0);
        $this->gl_trans_type  = isset($data['gl_trans_type']) ? (int) $data['gl_trans_type'] : 0;
        $this->gl_trans_no    = isset($data['gl_trans_no']) ? (int) $data['gl_trans_no'] : 0;
        $this->trans_date     = $data['trans_date'] ?? null;
        $this->memo           = $data['memo'] ?? '';
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
