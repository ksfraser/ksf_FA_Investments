<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Service;

use ksfraser\FrontAccounting\Investments\DAO\BeneficiaryDAO;
use ksfraser\FrontAccounting\Investments\DAO\PlanDAO;
use ksfraser\FrontAccounting\Investments\DTO\BeneficiaryDTO;

/**
 * Beneficiary / successor holder service for a plan account.
 *
 * A plan account may have multiple beneficiaries. A successor holder
 * (spouse/common-law partner for TFSA/RRSP/RRIF) steps into the account on
 * death: no deemed disposition and the successor's own contribution limits are
 * unaffected. `revocable` marks whether the designation can be changed.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-009
 */
class BeneficiaryService
{
    private $dao;
    private $planDao;

    public function __construct(BeneficiaryDAO $dao = null, PlanDAO $planDao = null)
    {
        $this->dao   = $dao ?: new BeneficiaryDAO();
        $this->planDao = $planDao ?: new PlanDAO();
    }

    public function search(array $criteria, int $limit = 100): array
    {
        return $this->dao->search($criteria, $limit);
    }

    public function get(int $beneficiary_id): ?array
    {
        return $this->dao->get($beneficiary_id);
    }

    public function create(BeneficiaryDTO $dto): array
    {
        // Only one successor holder per plan.
        if ($dto->beneficiary_type === 'successor_holder' && $this->dao->hasSuccessorHolder((int) $dto->plan_id)) {
            return ['success' => false, 'error' => 'A successor holder already exists for this plan'];
        }
        $plan = $this->planDao->get($dto->plan_id);
        if (!$plan) {
            return ['success' => false, 'error' => 'Plan not found'];
        }
        if (!empty($plan['death_date'])) {
            return ['success' => false, 'error' => 'Plan is locked (death date set)'];
        }
        $id = $this->dao->create($dto);
        if ($dto->beneficiary_type === 'successor_holder') {
            $planDto = new \ksfraser\FrontAccounting\Investments\DTO\PlanDTO(array_merge($plan, [
                'has_successor_holder' => true,
                'successor_holder_name' => $dto->beneficiary_name,
                'successor_holder_investor_id' => $dto->plan_id, // placeholder; caller should set actual investor id
            ]));
            $this->planDao->update($planDto);
        }
        return ['success' => true, 'beneficiary_id' => $id];
    }

    public function update(BeneficiaryDTO $dto): array
    {
        if ($dto->beneficiary_type === 'successor_holder' && $this->dao->hasSuccessorHolder((int) $dto->plan_id)) {
            $existing = $this->dao->get($dto->beneficiary_id);
            if ($existing && $existing['plan_id'] != $dto->plan_id) {
                return ['success' => false, 'error' => 'A successor holder already exists for this plan'];
            }
        }
        $ok = $this->dao->update($dto);
        return ['success' => (bool) $ok];
    }

    public function delete(int $beneficiary_id): array
    {
        $beneficiary = $this->dao->get($beneficiary_id);
        if (!$beneficiary) {
            return ['success' => false, 'error' => 'Beneficiary not found'];
        }
        $ok = $this->dao->delete($beneficiary_id);
        if ($ok && $beneficiary['beneficiary_type'] === 'successor_holder') {
            // Clear successor holder flag on plan when removing the successor.
            $plans = $this->planDao->search(['plan_id' => (string) $beneficiary['plan_id']], 1);
            if ($plans) {
                $dto = new \ksfraser\FrontAccounting\Investments\DTO\PlanDTO($plans[0]);
                $dto->has_successor_holder = false;
                $dto->successor_holder_name = '';
                $dto->successor_holder_investor_id = null;
                $this->planDao->update($dto);
            }
        }
        return ['success' => (bool) $ok];
    }

    public function hasSuccessorHolder(int $plan_id): bool
    {
        return $this->dao->hasSuccessorHolder($plan_id);
    }
}
