<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DTO;

/**
 * Data transfer object for a fee charged on an investment account
 * (management, trailer, advisory, transaction, administration, etc.).
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-026
 */
class FeeDTO
{
    public $fee_id;
    public $plan_id;
    public $security_id;
    public $sub_type;          // management|trailer|advisory|transaction|administration|transfer_out|dormancy
    public $fee_amount;
    public $tax_amount;
    public $net_amount;
    public $tax_deductible = false;   // non-registered fee deductibility flag
    public $tax_year;
    public $gl_trans_id;
    public $fee_date;
    public $billing_period_start;
    public $billing_period_end;
    public $created_at;

    public function __construct(array $data = [])
    {
        $this->fee_id             = isset($data['fee_id']) ? (int) $data['fee_id'] : null;
        $this->plan_id            = isset($data['plan_id']) ? (int) $data['plan_id'] : null;
        $this->security_id        = isset($data['security_id']) ? (int) $data['security_id'] : null;
        $this->sub_type           = $data['sub_type'] ?? '';
        $this->fee_amount         = (float) ($data['fee_amount'] ?? 0.0);
        $this->tax_amount         = (float) ($data['tax_amount'] ?? 0.0);
        $this->net_amount         = (float) ($data['net_amount'] ?? 0.0);
        $this->tax_deductible     = (bool) ($data['tax_deductible'] ?? false);
        $this->tax_year           = (int) ($data['tax_year'] ?? date('Y'));
        $this->gl_trans_id        = isset($data['gl_trans_id']) ? (int) $data['gl_trans_id'] : null;
        $this->fee_date           = $data['fee_date'] ?? null;
        $this->billing_period_start = $data['billing_period_start'] ?? null;
        $this->billing_period_end   = $data['billing_period_end'] ?? null;
        $this->created_at         = $data['created_at'] ?? null;
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
