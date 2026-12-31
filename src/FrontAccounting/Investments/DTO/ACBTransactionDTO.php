<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DTO;

/**
 * Data transfer object for ACB (Adjusted Cost Base) tracking per security per plan.
 *
 * Each buy/sell/transfer creates an ACB transaction row used to compute capital
 * gains/losses on disposition, apply superficial loss rules, and track the
 * per-unit cost base over time.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-030
 */
class ACBTransactionDTO
{
    public $acb_transaction_id;
    public $plan_id;
    public $security_id;
    public $symbol;
    public $sub_type;        // buy|sell|transfer_in|transfer_out|reinvest|return_of_capital|deemed_disposition
    public $quantity;
    public $price_per_unit;
    public $total_cost;
    public $acb_per_unit_after;
    public $total_acb_after;
    public $capital_gain_loss;
    public $superficial_loss;
    public $gl_trans_id;
    public $transaction_date;

    public function __construct(array $data = [])
    {
        $this->acb_transaction_id  = isset($data['acb_transaction_id']) ? (int) $data['acb_transaction_id'] : null;
        $this->plan_id             = isset($data['plan_id']) ? (int) $data['plan_id'] : null;
        $this->security_id         = isset($data['security_id']) ? (int) $data['security_id'] : null;
        $this->symbol              = $data['symbol'] ?? '';
        $this->sub_type            = $data['sub_type'] ?? '';
        $this->quantity            = (float) ($data['quantity'] ?? 0.0);
        $this->price_per_unit      = (float) ($data['price_per_unit'] ?? 0.0);
        $this->total_cost          = (float) ($data['total_cost'] ?? 0.0);
        $this->acb_per_unit_after  = (float) ($data['acb_per_unit_after'] ?? 0.0);
        $this->total_acb_after     = (float) ($data['total_acb_after'] ?? 0.0);
        $this->capital_gain_loss   = (float) ($data['capital_gain_loss'] ?? 0.0);
        $this->superficial_loss    = (float) ($data['superficial_loss'] ?? 0.0);
        $this->gl_trans_id         = isset($data['gl_trans_id']) ? (int) $data['gl_trans_id'] : null;
        $this->transaction_date    = $data['transaction_date'] ?? null;
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
