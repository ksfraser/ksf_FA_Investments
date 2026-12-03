<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DAO;

use ksfraser\FrontAccounting\Investments\DTO\BondDTO;

/**
 * DAO for 0_ksf_investment_bonds - Bonds.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-031
 */
class BondDAO
{
    private $table;

    public function __construct()
    {
        $this->table = TB_PREF . 'ksf_investment_bonds';
    }

    public function search(array $criteria, int $limit = 100, int $offset = 0): array
    {
        $conditions = [];
        if (isset($criteria['plan_id'])) {
            $conditions[] = "plan_id = " . (int) $criteria['plan_id'];
        }
        if (isset($criteria['security_id'])) {
            $conditions[] = "security_id = " . (int) $criteria['security_id'];
        }
        if (isset($criteria['status']) && $criteria['status'] !== '') {
            $conditions[] = "status = '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['status']) . "'";
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $sql = "SELECT * FROM {$this->table} {$where}
            ORDER BY maturity_date ASC, bond_id DESC
            LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        $res = db_query($sql, 'Could not search bonds');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function countAll(): int
    {
        $res = db_query("SELECT COUNT(*) AS c FROM {$this->table}", 'Could not count bonds');
        $row = db_fetch_assoc($res);
        return (int) $row['c'];
    }

    public function create(BondDTO $dto): int
    {
        $sql = "INSERT INTO {$this->table} (
            plan_id, security_id, issuer, issuer_type, face_value, coupon_rate,
            coupon_frequency, issue_date, maturity_date, yield_to_maturity,
            credit_rating, credit_agency, current_market_value, acquired_price, status
        ) VALUES (
            " . (int) $dto->plan_id . ",
            " . ($dto->security_id === null ? 'NULL' : (int) $dto->security_id) . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->issuer) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->issuer_type) . "',
            " . (float) $dto->face_value . ",
            " . (float) $dto->coupon_rate . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->coupon_frequency) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->issue_date) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->maturity_date) . "',
            " . (float) $dto->yield_to_maturity . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->credit_rating) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->credit_agency) . "',
            " . (float) $dto->current_market_value . ",
            " . (float) $dto->acquired_price . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->status) . "'
        )";
        if (!db_query($sql, 'Could not create bond')) {
            return 0;
        }
        return (int) db_insert_id($GLOBALS['db'], $this->table);
    }

    public function getByPlan(int $planId): array
    {
        $sql = "SELECT * FROM {$this->table}
            WHERE plan_id = " . (int) $planId
            . " ORDER BY maturity_date ASC";
        $res = db_query($sql, 'Could not get bonds by plan');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function delete(int $bondId): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE bond_id = " . (int) $bondId;
        return (bool) db_query($sql, 'Could not delete bond');
    }
}
