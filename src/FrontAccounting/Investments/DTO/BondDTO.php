<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DTO;

/**
 * Data transfer object for bonds.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-031
 */
class BondDTO
{
    public $bond_id;
    public $plan_id;
    public $security_id;
    public $issuer;
    public $issuer_type;        // government|corporate|municipal
    public $face_value;
    public $coupon_rate;
    public $coupon_frequency;   // annual|semi_annual|quarterly|monthly
    public $issue_date;
    public $maturity_date;
    public $yield_to_maturity;
    public $credit_rating;
    public $credit_agency;
    public $current_market_value;
    public $acquired_price;
    public $status;             // active|matured|redeemed|defaulted|sold

    public function __construct(array $data = [])
    {
        $this->bond_id              = isset($data['bond_id']) ? (int) $data['bond_id'] : null;
        $this->plan_id              = isset($data['plan_id']) ? (int) $data['plan_id'] : null;
        $this->security_id          = isset($data['security_id']) ? (int) $data['security_id'] : null;
        $this->issuer               = $data['issuer'] ?? '';
        $this->issuer_type          = $data['issuer_type'] ?? '';
        $this->face_value           = (float) ($data['face_value'] ?? 0.0);
        $this->coupon_rate          = (float) ($data['coupon_rate'] ?? 0.0);
        $this->coupon_frequency     = $data['coupon_frequency'] ?? '';
        $this->issue_date           = $data['issue_date'] ?? null;
        $this->maturity_date        = $data['maturity_date'] ?? null;
        $this->yield_to_maturity    = (float) ($data['yield_to_maturity'] ?? 0.0);
        $this->credit_rating        = $data['credit_rating'] ?? '';
        $this->credit_agency        = $data['credit_agency'] ?? '';
        $this->current_market_value = (float) ($data['current_market_value'] ?? 0.0);
        $this->acquired_price       = (float) ($data['acquired_price'] ?? 0.0);
        $this->status               = $data['status'] ?? '';
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
