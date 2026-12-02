<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Service;

use ksfraser\FrontAccounting\Investments\DAO\OwnerDAO;
use ksfraser\FrontAccounting\Investments\DTO\OwnerDTO;

/**
 * Owner service: CRUD for beneficial owner / household records.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-024
 */
class OwnerService
{
    private $dao;

    public function __construct(OwnerDAO $dao = null)
    {
        $this->dao = $dao ?: new OwnerDAO();
    }

    public function search(array $criteria, int $limit = 100, int $offset = 0): array
    {
        return $this->dao->search($criteria, $limit, $offset);
    }

    public function countAll(): int
    {
        return $this->dao->countAll();
    }

    public function get(int $owner_id): ?array
    {
        return $this->dao->get($owner_id);
    }

    public function create(OwnerDTO $dto): array
    {
        $id = $this->dao->create($dto);
        return ['success' => true, 'owner_id' => $id];
    }

    public function update(OwnerDTO $dto): array
    {
        $ok = $this->dao->update($dto);
        return ['success' => (bool) $ok];
    }

    public function delete(int $owner_id): array
    {
        $ok = $this->dao->delete($owner_id);
        return ['success' => (bool) $ok];
    }
}
