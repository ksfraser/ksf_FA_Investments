<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DAO;

use ksfraser\FrontAccounting\Investments\DTO\WithdrawalDTO;

/**
 * DAO for 0_ksf_investment_withdrawals.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-004
 */
class WithdrawalDAO
{
    private $table;

    public function __construct()
    {
        $this->table = TB_PREF . 'ksf_investment_withdrawals';
    }

    public function search(array $criteria, int $limit = 100, int $offset = 0): array
    {
        $conditions = [];
        if (isset($criteria['plan_id'])) {
            $conditions[] = "plan_id = " . (int) $criteria['plan_id'];
        }
        if (isset($criteria['tax_year'])) {
            $conditions[] = "tax_year = " . (int) $criteria['tax_year'];
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $sql = "SELECT * FROM {$this->table} {$where} ORDER BY date_ DESC
            LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        $res = db_query($sql, 'Could not search withdrawals');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function countAll(): int
    {
        $res = db_query("SELECT COUNT(*) AS c FROM {$this->table}", 'Could not count withdrawals');
        $row = db_fetch_assoc($res);
        return (int) $row['c'];
    }

    public function create(WithdrawalDTO $dto): int
    {
        $sql = "INSERT INTO {$this->table} (
            plan_id, date_, gross, withholding, net, tax_year,
            minimum_required, gl_trans_id_a, gl_trans_id_b
        ) VALUES (
            " . (int) $dto->plan_id . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->date) . "',
            " . (float) $dto->gross . ",
            " . (float) $dto->withholding . ",
            " . (float) $dto->net . ",
            " . (int) $dto->tax_year . ",
            " . (float) $dto->minimum_required . ",
            " . ($dto->gl_trans_id_a === null ? 'NULL' : (int) $dto->gl_trans_id_a) . ",
            " . ($dto->gl_trans_id_b === null ? 'NULL' : (int) $dto->gl_trans_id_b) . "
        )";
        if (!db_query($sql, 'Could not create withdrawal')) {
            return 0;
        }
        return (int) db_insert_id($GLOBALS['db'], $this->table);
    }

    public function totalTaxable(int $plan_id, int $tax_year): float
    {
        $sql = "SELECT COALESCE(SUM(gross),0) AS total FROM {$this->table}
            WHERE plan_id = " . (int) $plan_id . " AND tax_year = " . (int) $tax_year;
        $res = db_query($sql, 'Could not total withdrawals');
        $row = db_fetch_assoc($res);
        return (float) $row['total'];
    }
}
