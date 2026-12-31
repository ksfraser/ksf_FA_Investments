<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Service;

use ksfraser\FrontAccounting\Investments\DAO\PlanDAO;
use ksfraser\FrontAccounting\Investments\DAO\GLMappingDAO;
use ksfraser\FrontAccounting\Investments\DTO\PlanDTO;

/**
 * Plan service: CRUD + GL mapping enforcement + track_securities one-way flag.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-001, FR-INV-002, FR-INV-011
 */
class PlanService
{
    private $dao;
    private $glMapping;

    public function __construct(PlanDAO $dao = null, GLMappingDAO $glMapping = null)
    {
        $this->dao     = $dao ?: new PlanDAO();
        $this->glMapping = $glMapping ?: new GLMappingDAO();
    }

    public function search(array $criteria, int $limit = 100, int $offset = 0): array
    {
        return $this->dao->search($criteria, $limit, $offset);
    }

    public function get(int $plan_id): ?array
    {
        return $this->dao->get($plan_id);
    }

    public function exists(string $plan_type): ?array
    {
        return $this->dao->search(['plan_type' => $plan_type], 1);
    }

    public function create(PlanDTO $dto): array
    {
        // track_securities is one-way: once on, cannot be turned off.
        // On creation it is whatever the caller sets; enforce on update.
        if ($dto->plan_id !== null) {
            $existing = $this->dao->get((int) $dto->plan_id);
            if ($existing && !empty($existing['track_securities']) && !$dto->track_securities) {
                return ['success' => false, 'error' => 'track_securities cannot be disabled once enabled'];
            }
        }

        // Require GL mapping for the plan type before allowing posts later.
        $mapping = $this->glMapping->getCode($dto->plan_type, 'investment_asset');
        if (!$mapping) {
            return ['success' => false, 'error' => 'No GL mapping for plan type ' . $dto->plan_type . ' role investment_asset'];
        }

        $id = $this->dao->create($dto);
        return ['success' => true, 'plan_id' => $id];
    }

    public function update(PlanDTO $dto): array
    {
        $existing = $this->dao->get($dto->plan_id);
        if (!$existing) {
            return ['success' => false, 'error' => 'Plan not found'];
        }
        // One-way flag enforcement.
        if (!empty($existing['track_securities']) && !$dto->track_securities) {
            return ['success' => false, 'error' => 'track_securities cannot be disabled once enabled'];
        }
        if (!empty($existing['death_date'])) {
            return ['success' => false, 'error' => 'Plan is locked (death date set)'];
        }
        $ok = $this->dao->update($dto);
        return ['success' => (bool) $ok];
    }

    public function inactivate(string $code): array
    {
        // Soft-inactivate by status.
        $plans = $this->dao->search(['plan_type' => $code], 100);
        foreach ($plans as $plan) {
            // mark inactive via DTO
            $dto = new PlanDTO($plan);
            $dto->status = 'inactive';
            $this->dao->update($dto);
        }
        return ['success' => true, 'inactivated' => count($plans)];
    }

    public function delete(int $plan_id): array
    {
        $plan = $this->dao->get($plan_id);
        if (!$plan) {
            return ['success' => false, 'error' => 'Plan not found'];
        }
        if (!empty($plan['death_date'])) {
            return ['success' => false, 'error' => 'Plan is locked (death date set)'];
        }
        $ok = $this->dao->delete($plan_id);
        return ['success' => (bool) $ok];
    }

    public function countAll(): int
    {
        return $this->dao->countAll();
    }
}
