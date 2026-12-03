<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DAO;

use ksfraser\FrontAccounting\Investments\DTO\PreciousMetalDTO;

/**
 * DAO for 0_ksf_investment_precious_metals - Precious metals.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-032
 */
class PreciousMetalDAO
{
    private $table;

    public function __construct()
    {
        $this->table = TB_PREF . 'ksf_investment_precious_metals';
    }

    public function search(array $criteria, int $limit = 100, int $offset = 0): array
    {
        $conditions = [];
        if (isset($criteria['plan_id'])) {
            $conditions[] = "plan_id = " . (int) $criteria['plan_id'];
        }
        if (isset($criteria['metal_type']) && $criteria['metal_type'] !== '') {
            $conditions[] = "metal_type = '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['metal_type']) . "'";
        }
        if (isset($criteria['holding_type']) && $criteria['holding_type'] !== '') {
            $conditions[] = "holding_type = '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['holding_type']) . "'";
        }
        if (isset($criteria['status']) && $criteria['status'] !== '') {
            $conditions[] = "status = '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['status']) . "'";
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $sql = "SELECT * FROM {$this->table} {$where}
            ORDER BY acquired_date DESC, pm_id DESC
            LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        $res = db_query($sql, 'Could not search precious metals');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function countAll(): int
    {
        $res = db_query("SELECT COUNT(*) AS c FROM {$this->table}", 'Could not count precious metals');
        $row = db_fetch_assoc($res);
        return (int) $row['c'];
    }

    public function create(PreciousMetalDTO $dto): int
    {
        $sql = "INSERT INTO {$this->table} (
            plan_id, metal_type, holding_type, weight_oz, purity,
            purchase_price_per_oz, current_spot_price_per_oz,
            storage_location, storage_fee_annual, insurance_annual,
            acquired_date, status
        ) VALUES (
            " . ($dto->plan_id === null ? 'NULL' : (int) $dto->plan_id) . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->metal_type) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->holding_type) . "',
            " . (float) $dto->weight_oz . ",
            " . (float) $dto->purity . ",
            " . (float) $dto->purchase_price_per_oz . ",
            " . (float) $dto->current_spot_price_per_oz . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->storage_location) . "',
            " . (float) $dto->storage_fee_annual . ",
            " . (float) $dto->insurance_annual . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->acquired_date) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->status) . "'
        )";
        if (!db_query($sql, 'Could not create precious metal')) {
            return 0;
        }
        return (int) db_insert_id($GLOBALS['db'], $this->table);
    }

    public function getByPlan(int $planId): array
    {
        $sql = "SELECT * FROM {$this->table}
            WHERE plan_id = " . (int) $planId
            . " ORDER BY metal_type ASC";
        $res = db_query($sql, 'Could not get precious metals by plan');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function delete(int $pmId): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE pm_id = " . (int) $pmId;
        return (bool) db_query($sql, 'Could not delete precious metal');
    }
}
