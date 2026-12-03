<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DAO;

use ksfraser\FrontAccounting\Investments\DTO\ACBTransactionDTO;

/**
 * DAO for 0_ksf_investment_acb_transactions - Adjusted Cost Base tracking.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-030
 */
class ACBTransactionDAO
{
    private $table;

    public function __construct()
    {
        $this->table = TB_PREF . 'ksf_investment_acb_transactions';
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
        if (isset($criteria['symbol']) && $criteria['symbol'] !== '') {
            $conditions[] = "symbol = '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['symbol']) . "'";
        }
        if (isset($criteria['sub_type']) && $criteria['sub_type'] !== '') {
            $conditions[] = "sub_type = '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['sub_type']) . "'";
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $sql = "SELECT * FROM {$this->table} {$where}
            ORDER BY transaction_date DESC, acb_transaction_id DESC
            LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        $res = db_query($sql, 'Could not search ACB transactions');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function countAll(): int
    {
        $res = db_query("SELECT COUNT(*) AS c FROM {$this->table}", 'Could not count ACB transactions');
        $row = db_fetch_assoc($res);
        return (int) $row['c'];
    }

    public function create(ACBTransactionDTO $dto): int
    {
        $sql = "INSERT INTO {$this->table} (
            plan_id, security_id, symbol, sub_type, quantity, price_per_unit,
            total_cost, acb_per_unit_after, total_acb_after, capital_gain_loss,
            superficial_loss, gl_trans_id, transaction_date
        ) VALUES (
            " . (int) $dto->plan_id . ",
            " . ($dto->security_id === null ? 'NULL' : (int) $dto->security_id) . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->symbol) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->sub_type) . "',
            " . (float) $dto->quantity . ",
            " . (float) $dto->price_per_unit . ",
            " . (float) $dto->total_cost . ",
            " . (float) $dto->acb_per_unit_after . ",
            " . (float) $dto->total_acb_after . ",
            " . (float) $dto->capital_gain_loss . ",
            " . (float) $dto->superficial_loss . ",
            " . ($dto->gl_trans_id === null ? 'NULL' : (int) $dto->gl_trans_id) . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->transaction_date) . "'
        )";
        if (!db_query($sql, 'Could not create ACB transaction')) {
            return 0;
        }
        return (int) db_insert_id($GLOBALS['db'], $this->table);
    }

    public function getBySecurityAndPlan(int $planId, int $securityId): array
    {
        $sql = "SELECT * FROM {$this->table}
            WHERE plan_id = " . (int) $planId . " AND security_id = " . (int) $securityId
            . " ORDER BY transaction_date ASC, acb_transaction_id ASC";
        $res = db_query($sql, 'Could not get ACB transactions by security');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function delete(int $acbTransactionId): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE acb_transaction_id = " . (int) $acbTransactionId;
        return (bool) db_query($sql, 'Could not delete ACB transaction');
    }
}
