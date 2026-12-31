<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DAO;

use ksfraser\FrontAccounting\Investments\DTO\HBPLLPTransactionDTO;

/**
 * DAO for 0_ksf_investment_hbp_llp - HBP/LLP tracking.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-035
 */
class HBPLLPTransactionDAO
{
    private $table;

    public function __construct()
    {
        $this->table = TB_PREF . 'ksf_investment_hbp_llp';
    }

    public function search(array $criteria, int $limit = 100, int $offset = 0): array
    {
        $conditions = [];
        if (isset($criteria['plan_id'])) {
            $conditions[] = "plan_id = " . (int) $criteria['plan_id'];
        }
        if (isset($criteria['owner_id'])) {
            $conditions[] = "owner_id = " . (int) $criteria['owner_id'];
        }
        if (isset($criteria['program_type']) && $criteria['program_type'] !== '') {
            $conditions[] = "program_type = '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['program_type']) . "'";
        }
        if (isset($criteria['status']) && $criteria['status'] !== '') {
            $conditions[] = "status = '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['status']) . "'";
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $sql = "SELECT * FROM {$this->table} {$where}
            ORDER BY withdrawal_date DESC, hl_id DESC
            LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        $res = db_query($sql, 'Could not search HBP/LLP transactions');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function countAll(): int
    {
        $res = db_query("SELECT COUNT(*) AS c FROM {$this->table}", 'Could not count HBP/LLP transactions');
        $row = db_fetch_assoc($res);
        return (int) $row['c'];
    }

    public function create(HBPLLPTransactionDTO $dto): int
    {
        $sql = "INSERT INTO {$this->table} (
            plan_id, owner_id, program_type, withdrawal_date, withdrawal_amount,
            total_eligible_amount, repayment_start_year, repayment_period_years,
            annual_repayment_amount, amount_repaid_to_date, amount_outstanding,
            next_repayment_due, status
        ) VALUES (
            " . (int) $dto->plan_id . ",
            " . (int) $dto->owner_id . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->program_type) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->withdrawal_date) . "',
            " . (float) $dto->withdrawal_amount . ",
            " . (float) $dto->total_eligible_amount . ",
            " . (int) $dto->repayment_start_year . ",
            " . (int) $dto->repayment_period_years . ",
            " . (float) $dto->annual_repayment_amount . ",
            " . (float) $dto->amount_repaid_to_date . ",
            " . (float) $dto->amount_outstanding . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->next_repayment_due ?? '') . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->status) . "'
        )";
        if (!db_query($sql, 'Could not create HBP/LLP transaction')) {
            return 0;
        }
        return (int) db_insert_id($GLOBALS['db'], $this->table);
    }

    public function getByOwner(int $ownerId): array
    {
        $sql = "SELECT * FROM {$this->table}
            WHERE owner_id = " . (int) $ownerId
            . " ORDER BY withdrawal_date DESC";
        $res = db_query($sql, 'Could not get HBP/LLP by owner');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function delete(int $hlId): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE hl_id = " . (int) $hlId;
        return (bool) db_query($sql, 'Could not delete HBP/LLP transaction');
    }
}
