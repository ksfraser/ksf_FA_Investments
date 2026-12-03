<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DAO;

use ksfraser\FrontAccounting\Investments\DTO\SegregatedFundDTO;

/**
 * DAO for 0_ksf_investment_segregated_funds - Segregated funds with insurance
 * guarantees.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-033
 */
class SegregatedFundDAO
{
    private $table;

    public function __construct()
    {
        $this->table = TB_PREF . 'ksf_investment_segregated_funds';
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
            ORDER BY maturity_date ASC, sf_id DESC
            LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        $res = db_query($sql, 'Could not search segregated funds');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function countAll(): int
    {
        $res = db_query("SELECT COUNT(*) AS c FROM {$this->table}", 'Could not count segregated funds');
        $row = db_fetch_assoc($res);
        return (int) $row['c'];
    }

    public function create(SegregatedFundDTO $dto): int
    {
        $sql = "INSERT INTO {$this->table} (
            plan_id, security_id, fund_name, insurance_company, contract_number,
            maturity_guarantee_pct, death_benefit_guarantee_pct, reset_feature,
            last_reset_date, next_reset_date, maturity_date, annuitant_age,
            beneficiary_on_death, current_value, guaranteed_value, status
        ) VALUES (
            " . (int) $dto->plan_id . ",
            " . ($dto->security_id === null ? 'NULL' : (int) $dto->security_id) . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->fund_name) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->insurance_company) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->contract_number) . "',
            " . (float) $dto->maturity_guarantee_pct . ",
            " . (float) $dto->death_benefit_guarantee_pct . ",
            " . ($dto->reset_feature ? 1 : 0) . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->last_reset_date ?? '') . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->next_reset_date ?? '') . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->maturity_date ?? '') . "',
            " . ($dto->annuitant_age === null ? 'NULL' : (int) $dto->annuitant_age) . ",
            " . ($dto->beneficiary_on_death ? 1 : 0) . ",
            " . (float) $dto->current_value . ",
            " . (float) $dto->guaranteed_value . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->status) . "'
        )";
        if (!db_query($sql, 'Could not create segregated fund')) {
            return 0;
        }
        return (int) db_insert_id($GLOBALS['db'], $this->table);
    }

    public function getByPlan(int $planId): array
    {
        $sql = "SELECT * FROM {$this->table}
            WHERE plan_id = " . (int) $planId
            . " ORDER BY maturity_date ASC";
        $res = db_query($sql, 'Could not get segregated funds by plan');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function delete(int $sfId): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE sf_id = " . (int) $sfId;
        return (bool) db_query($sql, 'Could not delete segregated fund');
    }
}
