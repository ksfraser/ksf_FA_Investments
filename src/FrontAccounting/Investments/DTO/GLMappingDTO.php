<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DTO;

/**
 * Data transfer object for a GL account mapping (plan type × role → GL code).
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-002
 */
class GLMappingDTO
{
    public $mapping_id;
    public $plan_type;
    public $role;
    public $gl_account_code;

    public function __construct(array $data = [])
    {
        $this->mapping_id     = isset($data['mapping_id']) ? (int) $data['mapping_id'] : null;
        $this->plan_type      = $data['plan_type'] ?? '';
        $this->role           = $data['role'] ?? '';
        $this->gl_account_code= $data['gl_account_code'] ?? '';
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
