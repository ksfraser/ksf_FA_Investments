<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DAO;

use ksfraser\FrontAccounting\Investments\DTO\BeneficiaryDTO;

/**
 * DAO for 0_ksf_investment_beneficiaries (per-account beneficiaries and
 * successor holders).
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-009
 */
class BeneficiaryDAO
{
    private $table;

    public function __construct()
    {
        $this->table = TB_PREF . 'ksf_investment_beneficiaries';
    }

    public function search(array $criteria, int $limit = 100): array
    {
        $conditions = [];
        if (isset($criteria['plan_id'])) {
            $conditions[] = "plan_id = " . (int) $criteria['plan_id'];
        }
        if (isset($criteria['beneficiary_type']) && $criteria['beneficiary_type'] !== '') {
            $conditions[] = "beneficiary_type = '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['beneficiary_type']) . "'";
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $sql = "SELECT * FROM {$this->table} {$where} ORDER BY beneficiary_type DESC, beneficiary_name LIMIT " . (int) $limit;
        $res = db_query($sql, 'Could not search beneficiaries');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function get(int $beneficiary_id): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE beneficiary_id = " . (int) $beneficiary_id . " LIMIT 1";
        $res = db_query($sql, 'Could not get beneficiary');
        if (!$res) {
            return null;
        }
        return db_fetch_assoc($res);
    }

    public function create(BeneficiaryDTO $dto): int
    {
        $sql = "INSERT INTO {$this->table} (
            plan_id, beneficiary_type, beneficiary_name, relationship, share, revocable,
            crm_person_id, contact_id
        ) VALUES (
            " . (int) $dto->plan_id . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->beneficiary_type) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->beneficiary_name) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->relationship) . "',
            " . (float) $dto->share . ",
            " . ($dto->revocable ? 1 : 0) . ",
            " . ($dto->crm_person_id === null ? 'NULL' : (int) $dto->crm_person_id) . ",
            " . ($dto->contact_id === null ? 'NULL' : (int) $dto->contact_id) . "
        )";
        if (!db_query($sql, 'Could not create beneficiary')) {
            return 0;
        }
        return (int) db_insert_id($GLOBALS['db'], $this->table);
    }

    public function update(BeneficiaryDTO $dto): bool
    {
        $sql = "UPDATE {$this->table} SET
            beneficiary_type = '" . mysqli_real_escape_string($GLOBALS['db'], $dto->beneficiary_type) . "',
            beneficiary_name = '" . mysqli_real_escape_string($GLOBALS['db'], $dto->beneficiary_name) . "',
            relationship = '" . mysqli_real_escape_string($GLOBALS['db'], $dto->relationship) . "',
            share = " . (float) $dto->share . ",
            revocable = " . ($dto->revocable ? 1 : 0) . ",
            crm_person_id = " . ($dto->crm_person_id === null ? 'NULL' : (int) $dto->crm_person_id) . ",
            contact_id = " . ($dto->contact_id === null ? 'NULL' : (int) $dto->contact_id) . "
            WHERE beneficiary_id = " . (int) $dto->beneficiary_id;
        return (bool) db_query($sql, 'Could not update beneficiary');
    }

    public function delete(int $beneficiary_id): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE beneficiary_id = " . (int) $beneficiary_id;
        return (bool) db_query($sql, 'Could not delete beneficiary');
    }

    public function hasSuccessorHolder(int $plan_id): bool
    {
        $sql = "SELECT COUNT(*) AS c FROM {$this->table}
            WHERE plan_id = " . (int) $plan_id . " AND beneficiary_type = 'successor_holder'";
        $res = db_query($sql, 'Could not check successor holder');
        $row = db_fetch_assoc($res);
        return (int) $row['c'] > 0;
    }
}
