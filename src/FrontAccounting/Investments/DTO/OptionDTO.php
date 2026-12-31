<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DTO;

/**
 * Data transfer object for options - call/put, strike price, expiry,
 * underlying security.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-034
 */
class OptionDTO
{
    public $option_id;
    public $plan_id;
    public $underlying_security_id;
    public $underlying_symbol;
    public $option_type;            // call|put
    public $position_type;          // long|short
    public $strike_price;
    public $contract_size;          // shares per contract
    public $number_of_contracts;
    public $expiry_date;
    public $premium_paid_per_contract;
    public $current_market_price_per_contract;
    public $implied_volatility;
    public $delta;
    public $status;                 // open|exercised|expired|closed|assigned
    public $opened_date;
    public $closed_date;
    public $realized_pnl;

    public function __construct(array $data = [])
    {
        $this->option_id                = isset($data['option_id']) ? (int) $data['option_id'] : null;
        $this->plan_id                  = isset($data['plan_id']) ? (int) $data['plan_id'] : null;
        $this->underlying_security_id   = isset($data['underlying_security_id']) ? (int) $data['underlying_security_id'] : null;
        $this->underlying_symbol        = $data['underlying_symbol'] ?? '';
        $this->option_type              = $data['option_type'] ?? '';
        $this->position_type            = $data['position_type'] ?? '';
        $this->strike_price             = (float) ($data['strike_price'] ?? 0.0);
        $this->contract_size            = (int) ($data['contract_size'] ?? 100);
        $this->number_of_contracts      = (int) ($data['number_of_contracts'] ?? 0);
        $this->expiry_date              = $data['expiry_date'] ?? null;
        $this->premium_paid_per_contract = (float) ($data['premium_paid_per_contract'] ?? 0.0);
        $this->current_market_price_per_contract = (float) ($data['current_market_price_per_contract'] ?? 0.0);
        $this->implied_volatility       = (float) ($data['implied_volatility'] ?? 0.0);
        $this->delta                    = (float) ($data['delta'] ?? 0.0);
        $this->status                   = $data['status'] ?? '';
        $this->opened_date              = $data['opened_date'] ?? null;
        $this->closed_date              = $data['closed_date'] ?? null;
        $this->realized_pnl             = (float) ($data['realized_pnl'] ?? 0.0);
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
