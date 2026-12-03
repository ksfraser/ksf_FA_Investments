<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DAO;

use ksfraser\FrontAccounting\Investments\DTO\GuaranteedInvestmentDTO;

/**
 * DAO for 0_ksf_investment_guaranteed_investments - GICs/T-Bills/GIAs.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-031
 */
class GuaranteedInvestmentDAO
{
    private $table;

    public function __construct()
    {
        $this->table = TB_PREF . 'ksf_investment_guaranteed_investments';
    }

    public function search(array $criteria, int $limit = 100, int $offset = 0): array
    {
        $conditions = [];
        if (isset($criteria['plan_id'])) {
            $conditions[] = "plan_id = " . (int) $criteria['plan_id'];
        }
        if (isset($criteria['investment_type']) && $criteria['investment_type'] !== '') {
            $conditions[] = "investment_type = '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['investment_type']) . "'";
        }
        if (isset($criteria['status']) && $criteria['status'] !== '') {
            $conditions[] = "status = '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['status']) . "'";
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $sql = "SELECT * FROM {$this->table} {$where}
            ORDER BY maturity_date ASC, gi_id DESC
            LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        $res = db_query($sql, 'Could not search guaranteed investments');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function countAll(): int
    {
        $res = db_query("SELECT COUNT(*) AS c FROM {$this->table}", 'Could not count guaranteed investments');
        $row = db_fetch_assoc($res);
        return (int) $row['c'];
    }

    public function create(GuaranteedInvestmentDTO $dto): int
    {
        $sql = "INSERT INTO {$this->table} (
            plan_id, institution, investment_type, principal_amount, interest_rate,
            compounding_frequency, term_months, issue_date, maturity_date,
            early_withdrawal_penalty_pct, auto_renew, redeemable, current_value, status
        ) VALUES (
            " . (int) $dto->plan_id . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->institution) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->investment_type) . "',
            " . (float) $dto->principal_amount . ",
            " . (float) $dto->interest_rate . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->compounding_frequency) . "',
            " . (int) $dto->term_months . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->issue_date) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->maturity_date) . "',
            " . (float) $dto->early_withdrawal_penalty_pct . ",
            " . ($dto->auto_renew ? 1 : 0) . ",
            " . ($dto->redeemable ? 1 : 0) . ",
            " . (float) $dto->current_value . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->status) . "'
        )";
        if (!db_query($sql, 'Could not create guaranteed investment')) {
            return 0;
        }
        return (int) db_insert_id($GLOBALS['db'], $this->table);
    }

    public function getByPlan(int $planId): array
    {
        $sql = "SELECT * FROM {$this->table}
            WHERE plan_id = " . (int) $planId
            . " ORDER BY maturity_date ASC";
        $res = db_query($sql, 'Could not get guaranteed investments by plan');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function delete(int $giId): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE gi_id = " . (int) $giId;
        return (bool) db_query($sql, 'Could not delete guaranteed investment');
    }
}
