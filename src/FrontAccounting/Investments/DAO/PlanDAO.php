<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DAO;

use ksfraser\FrontAccounting\Investments\DTO\PlanDTO;

/**
 * DAO for 0_ksf_investment_plans.
 *
 * Uses native FA db_* calls at runtime (no PDO in the FA adapter).
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-001
 */
class PlanDAO
{
    private $table;

    public function __construct()
    {
        global $db_connections;
        $this->table = TB_PREF . 'ksf_investment_plans';
    }

    public function search(array $criteria, int $limit = 100, int $offset = 0): array
    {
        $conditions = [];
        if (isset($criteria['plan_type']) && $criteria['plan_type'] !== '') {
            $conditions[] = "plan_type = '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['plan_type']) . "'";
        }
        if (isset($criteria['investor_id'])) {
            $conditions[] = "investor_id = " . (int) $criteria['investor_id'];
        }
        if (isset($criteria['status'])) {
            $conditions[] = "status = '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['status']) . "'";
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $sql = "SELECT * FROM {$this->table} {$where} LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        $res = db_query($sql, 'Could not search plans');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function get(int $plan_id): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE plan_id = " . (int) $plan_id . " LIMIT 1";
        $res = db_query($sql, 'Could not get plan');
        if (!$res) {
            return null;
        }
        return db_fetch_assoc($res);
    }

    public function create(PlanDTO $dto): int
    {
        $sql = "INSERT INTO {$this->table} (
            plan_type, investor_id, debtor_no, account_number, open_date,
            status, track_securities, allow_negative_balance, death_date,
            beneficial_owner_name, has_successor_holder, successor_holder_name, successor_holder_investor_id,
            crm_person_id, owner_id
        ) VALUES (
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->plan_type) . "',
            " . ($dto->investor_id === null ? 'NULL' : (int) $dto->investor_id) . ",
            " . ($dto->debtor_no === null ? 'NULL' : (int) $dto->debtor_no) . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->account_number) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->open_date ?? '') . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->status) . "',
            " . ($dto->track_securities ? 1 : 0) . ",
            " . ($dto->allow_negative_balance ? 1 : 0) . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->death_date ?? '') . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->beneficial_owner_name) . "',
            " . ($dto->has_successor_holder ? 1 : 0) . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->successor_holder_name) . "',
            " . ($dto->successor_holder_investor_id === null ? 'NULL' : (int) $dto->successor_holder_investor_id) . ",
            " . ($dto->crm_person_id === null ? 'NULL' : (int) $dto->crm_person_id) . ",
            " . ($dto->owner_id === null ? 'NULL' : (int) $dto->owner_id) . "
        )";
        if (!db_query($sql, 'Could not create plan')) {
            return 0;
        }
        return (int) db_insert_id($GLOBALS['db'], $this->table);
    }

    public function update(PlanDTO $dto): bool
    {
        $sql = "UPDATE {$this->table} SET
            plan_type = '" . mysqli_real_escape_string($GLOBALS['db'], $dto->plan_type) . "',
            status = '" . mysqli_real_escape_string($GLOBALS['db'], $dto->status) . "',
            track_securities = " . ($dto->track_securities ? 1 : 0) . ",
            allow_negative_balance = " . ($dto->allow_negative_balance ? 1 : 0) . ",
            death_date = '" . mysqli_real_escape_string($GLOBALS['db'], $dto->death_date ?? '') . "',
            beneficial_owner_name = '" . mysqli_real_escape_string($GLOBALS['db'], $dto->beneficial_owner_name) . "',
            has_successor_holder = " . ($dto->has_successor_holder ? 1 : 0) . ",
            successor_holder_name = '" . mysqli_real_escape_string($GLOBALS['db'], $dto->successor_holder_name) . "',
            successor_holder_investor_id = " . ($dto->successor_holder_investor_id === null ? 'NULL' : (int) $dto->successor_holder_investor_id) . ",
            crm_person_id = " . ($dto->crm_person_id === null ? 'NULL' : (int) $dto->crm_person_id) . ",
            owner_id = " . ($dto->owner_id === null ? 'NULL' : (int) $dto->owner_id) . "
            WHERE plan_id = " . (int) $dto->plan_id;
        return (bool) db_query($sql, 'Could not update plan');
    }

    public function delete(int $plan_id): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE plan_id = " . (int) $plan_id;
        return (bool) db_query($sql, 'Could not delete plan');
    }

    public function countAll(): int
    {
        $res = db_query("SELECT COUNT(*) AS c FROM {$this->table}", 'Could not count plans');
        $row = db_fetch_assoc($res);
        return (int) $row['c'];
    }
}
