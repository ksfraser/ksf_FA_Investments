<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DTO;

/**
 * Data transfer object for a plan withdrawal.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-004
 */
class WithdrawalDTO
{
    public $withdrawal_id;
    public $plan_id;
    public $date;
    public $gross;
    public $withholding;
    public $net;
    public $tax_year;
    public $minimum_required;
    public $gl_trans_id_a;
    public $gl_trans_id_b;

    public function __construct(array $data = [])
    {
        $this->withdrawal_id = isset($data['withdrawal_id']) ? (int) $data['withdrawal_id'] : null;
        $this->plan_id       = isset($data['plan_id']) ? (int) $data['plan_id'] : null;
        $this->date          = $data['date'] ?? null;
        $this->gross         = (float) ($data['gross'] ?? 0.0);
        $this->withholding   = (float) ($data['withholding'] ?? 0.0);
        $this->net           = (float) ($data['net'] ?? 0.0);
        $this->tax_year      = (int) ($data['tax_year'] ?? date('Y'));
        $this->minimum_required = (float) ($data['minimum_required'] ?? 0.0);
        $this->gl_trans_id_a = isset($data['gl_trans_id_a']) ? (int) $data['gl_trans_id_a'] : null;
        $this->gl_trans_id_b = isset($data['gl_trans_id_b']) ? (int) $data['gl_trans_id_b'] : null;
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
