<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DAO;

use ksfraser\FrontAccounting\Investments\DTO\OwnerDTO;

/**
 * DAO for 0_ksf_investment_plan_owners (beneficial owner / household records).
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-024
 */
class OwnerDAO
{
    private $table;

    public function __construct()
    {
        $this->table = TB_PREF . 'ksf_investment_plan_owners';
    }

    public function search(array $criteria, int $limit = 100, int $offset = 0): array
    {
        $conditions = [];
        if (isset($criteria['crm_person_id'])) {
            $conditions[] = "crm_person_id = " . (int) $criteria['crm_person_id'];
        }
        if (isset($criteria['debtor_no'])) {
            $conditions[] = "debtor_no = " . (int) $criteria['debtor_no'];
        }
        if (isset($criteria['household_id']) && $criteria['household_id'] !== '') {
            $conditions[] = "household_id = '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['household_id']) . "'";
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $sql = "SELECT * FROM {$this->table} {$where}
            ORDER BY owner_name LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        $res = db_query($sql, 'Could not search plan owners');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function countAll(): int
    {
        $res = db_query("SELECT COUNT(*) AS c FROM {$this->table}", 'Could not count plan owners');
        $row = db_fetch_assoc($res);
        return (int) $row['c'];
    }

    public function get(int $owner_id): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE owner_id = " . (int) $owner_id . " LIMIT 1";
        $res = db_query($sql, 'Could not get plan owner');
        if (!$res) {
            return null;
        }
        return db_fetch_assoc($res);
    }

    public function getByCrmPerson(int $crm_person_id): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE crm_person_id = " . (int) $crm_person_id . " LIMIT 1";
        $res = db_query($sql, 'Could not get plan owner by CRM person');
        if (!$res) {
            return null;
        }
        return db_fetch_assoc($res);
    }

    public function create(OwnerDTO $dto): int
    {
        $sql = "INSERT INTO {$this->table} (
            crm_person_id, debtor_no, owner_name, email, phone, address,
            tax_province, date_of_birth, spouse_crm_person_id, household_id
        ) VALUES (
            " . ($dto->crm_person_id === null ? 'NULL' : (int) $dto->crm_person_id) . ",
            " . ($dto->debtor_no === null ? 'NULL' : (int) $dto->debtor_no) . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->owner_name) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->email) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->phone) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->address) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->tax_province) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->date_of_birth ?? '') . "',
            " . ($dto->spouse_crm_person_id === null ? 'NULL' : (int) $dto->spouse_crm_person_id) . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->household_id) . "'
        )";
        if (!db_query($sql, 'Could not create plan owner')) {
            return 0;
        }
        return (int) db_insert_id($GLOBALS['db'], $this->table);
    }

    public function update(OwnerDTO $dto): bool
    {
        $sql = "UPDATE {$this->table} SET
            crm_person_id = " . ($dto->crm_person_id === null ? 'NULL' : (int) $dto->crm_person_id) . ",
            debtor_no = " . ($dto->debtor_no === null ? 'NULL' : (int) $dto->debtor_no) . ",
            owner_name = '" . mysqli_real_escape_string($GLOBALS['db'], $dto->owner_name) . "',
            email = '" . mysqli_real_escape_string($GLOBALS['db'], $dto->email) . "',
            phone = '" . mysqli_real_escape_string($GLOBALS['db'], $dto->phone) . "',
            address = '" . mysqli_real_escape_string($GLOBALS['db'], $dto->address) . "',
            tax_province = '" . mysqli_real_escape_string($GLOBALS['db'], $dto->tax_province) . "',
            date_of_birth = '" . mysqli_real_escape_string($GLOBALS['db'], $dto->date_of_birth ?? '') . "',
            spouse_crm_person_id = " . ($dto->spouse_crm_person_id === null ? 'NULL' : (int) $dto->spouse_crm_person_id) . ",
            household_id = '" . mysqli_real_escape_string($GLOBALS['db'], $dto->household_id) . "'
            WHERE owner_id = " . (int) $dto->owner_id;
        return (bool) db_query($sql, 'Could not update plan owner');
    }

    public function delete(int $owner_id): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE owner_id = " . (int) $owner_id;
        return (bool) db_query($sql, 'Could not delete plan owner');
    }
}
