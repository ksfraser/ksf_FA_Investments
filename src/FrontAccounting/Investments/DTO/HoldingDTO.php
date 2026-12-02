<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DTO;

/**
 * Data transfer object for a plan security holding.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-006
 */
class HoldingDTO
{
    public $holding_id;
    public $plan_id;
    public $security_id;
    public $quantity;
    public $cost_basis_per_unit;
    public $market_price;
    public $market_value;
    public $cost_basis;
    public $unrealized_gain_loss;
    public $last_reval_date;

    public function __construct(array $data = [])
    {
        $this->holding_id           = isset($data['holding_id']) ? (int) $data['holding_id'] : null;
        $this->plan_id              = isset($data['plan_id']) ? (int) $data['plan_id'] : null;
        $this->security_id          = isset($data['security_id']) ? (int) $data['security_id'] : null;
        $this->quantity             = (float) ($data['quantity'] ?? 0.0);
        $this->cost_basis_per_unit  = (float) ($data['cost_basis_per_unit'] ?? 0.0);
        $this->market_price         = (float) ($data['market_price'] ?? 0.0);
        $this->market_value         = (float) ($data['market_value'] ?? 0.0);
        $this->cost_basis           = (float) ($data['cost_basis'] ?? 0.0);
        $this->unrealized_gain_loss = (float) ($data['unrealized_gain_loss'] ?? 0.0);
        $this->last_reval_date      = $data['last_reval_date'] ?? null;
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
