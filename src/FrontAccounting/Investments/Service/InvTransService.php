<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Service;

use ksfraser\FrontAccounting\Investments\DAO\InvTransDAO;
use ksfraser\FrontAccounting\Investments\DTO\InvTransDTO;

/**
 * Investment transaction register (inv_trans) service.
 *
 * Records each investment transaction (purchase, sale, transfer, dividend,
 * split, reverse-split, cancel, revaluation) linking back to the balanced
 * double-entry posted to native FA 0_gl_trans via gl_trans_type/gl_trans_no.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-021
 */
class InvTransService
{
    private $dao;

    public function __construct(InvTransDAO $dao = null)
    {
        $this->dao = $dao ?: new InvTransDAO();
    }

    public function search(array $criteria, int $limit = 100, int $offset = 0): array
    {
        return $this->dao->search($criteria, $limit, $offset);
    }

    public function countAll(): int
    {
        return $this->dao->countAll();
    }

    public function create(InvTransDTO $dto): array
    {
        $id = $this->dao->create($dto);
        return ['success' => true, 'inv_trans_id' => $id];
    }

    public function delete(int $inv_trans_id): array
    {
        $ok = $this->dao->delete($inv_trans_id);
        return ['success' => (bool) $ok];
    }

    public function getLatestPriceBySymbol(string $symbol): ?array
    {
        return $this->dao->getLatestPriceBySymbol($symbol);
    }

    public function getPriceHistory(string $symbol, int $limit = 30): array
    {
        return $this->dao->getPriceHistory($symbol, $limit);
    }
}
