<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DAO;

use ksfraser\FrontAccounting\Investments\DTO\FeeDTO;

/**
 * DAO for 0_ksf_investment_fees (management, trailer, advisory, transaction,
 * administration fees on accounts).
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-026
 */
class FeeDAO
{
    private $table;

    public function __construct()
    {
        $this->table = TB_PREF . 'ksf_investment_fees';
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
        if (isset($criteria['sub_type']) && $criteria['sub_type'] !== '') {
            $conditions[] = "sub_type = '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['sub_type']) . "'";
        }
        if (isset($criteria['tax_year'])) {
            $conditions[] = "tax_year = " . (int) $criteria['tax_year'];
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $sql = "SELECT * FROM {$this->table} {$where}
            ORDER BY fee_date DESC, fee_id DESC
            LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        $res = db_query($sql, 'Could not search fees');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function countAll(): int
    {
        $res = db_query("SELECT COUNT(*) AS c FROM {$this->table}", 'Could not count fees');
        $row = db_fetch_assoc($res);
        return (int) $row['c'];
    }

    public function create(FeeDTO $dto): int
    {
        $sql = "INSERT INTO {$this->table} (
            plan_id, security_id, sub_type, fee_amount, tax_amount,
            net_amount, tax_deductible, tax_year, gl_trans_id, fee_date,
            billing_period_start, billing_period_end
        ) VALUES (
            " . (int) $dto->plan_id . ",
            " . ($dto->security_id === null ? 'NULL' : (int) $dto->security_id) . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->sub_type) . "',
            " . (float) $dto->fee_amount . ",
            " . (float) $dto->tax_amount . ",
            " . (float) $dto->net_amount . ",
            " . ($dto->tax_deductible ? 1 : 0) . ",
            " . (int) $dto->tax_year . ",
            " . ($dto->gl_trans_id === null ? 'NULL' : (int) $dto->gl_trans_id) . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->fee_date) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->billing_period_start ?? '') . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->billing_period_end ?? '') . "'
        )";
        if (!db_query($sql, 'Could not create fee')) {
            return 0;
        }
        return (int) db_insert_id($GLOBALS['db'], $this->table);
    }

    public function totalsByPlanAndYear(int $plan_id, int $tax_year): array
    {
        $sql = "SELECT
            COALESCE(SUM(fee_amount),0) AS fee_amount,
            COALESCE(SUM(tax_amount),0) AS tax_amount,
            COALESCE(SUM(net_amount),0) AS net_amount
        FROM {$this->table}
        WHERE plan_id = " . (int) $plan_id . " AND tax_year = " . (int) $tax_year;
        $res = db_query($sql, 'Could not total fees');
        $row = db_fetch_assoc($res);
        return [
            'fee_amount' => (float) $row['fee_amount'],
            'tax_amount' => (float) $row['tax_amount'],
            'net_amount' => (float) $row['net_amount'],
        ];
    }

    public function delete(int $fee_id): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE fee_id = " . (int) $fee_id;
        return (bool) db_query($sql, 'Could not delete fee');
    }
}
