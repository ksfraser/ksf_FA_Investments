<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DTO;

/**
 * Data transfer object for a plan contribution.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-003
 */
class ContributionDTO
{
    public $contribution_id;
    public $plan_id;
    public $date;
    public $gross;
    public $deductible;
    public $room_used;
    public $receipt_no;
    public $tax_year;
    public $gl_trans_id;

    public function __construct(array $data = [])
    {
        $this->contribution_id = isset($data['contribution_id']) ? (int) $data['contribution_id'] : null;
        $this->plan_id         = isset($data['plan_id']) ? (int) $data['plan_id'] : null;
        $this->date            = $data['date'] ?? null;
        $this->gross           = (float) ($data['gross'] ?? 0.0);
        $this->deductible      = (float) ($data['deductible'] ?? 0.0);
        $this->room_used       = (float) ($data['room_used'] ?? 0.0);
        $this->receipt_no      = $data['receipt_no'] ?? '';
        $this->tax_year        = (int) ($data['tax_year'] ?? date('Y'));
        $this->gl_trans_id     = isset($data['gl_trans_id']) ? (int) $data['gl_trans_id'] : null;
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
