<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DAO;

use ksfraser\FrontAccounting\Investments\DTO\InvTransDTO;

/**
 * DAO for 0_ksf_investment_inv_trans — the investment transaction register.
 *
 * Mirrors balanced double-entry posted to native FA 0_gl_trans while carrying
 * investment-specific dimensions. Module-owned table.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-021
 */
class InvTransDAO
{
    private $table;

    public function __construct()
    {
        $this->table = TB_PREF . 'ksf_investment_inv_trans';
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
            $conditions[] = "symbol = '" . ksf_inv_escape($criteria['symbol']) . "'";
        }
        if (isset($criteria['sub_type']) && $criteria['sub_type'] !== '') {
            $conditions[] = "sub_type = '" . ksf_inv_escape($criteria['sub_type']) . "'";
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $sql = "SELECT * FROM {$this->table} {$where} ORDER BY trans_date DESC, inv_trans_id DESC
            LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        $res = db_query($sql, 'Could not search investment transactions');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function countAll(): int
    {
        $res = db_query("SELECT COUNT(*) AS c FROM {$this->table}", 'Could not count investment transactions');
        $row = db_fetch_assoc($res);
        return (int) $row['c'];
    }

    public function create(InvTransDTO $dto): int
    {
        $sql = "INSERT INTO {$this->table} (
            plan_id, security_id, symbol, sub_type, quantity, price, amount,
            gl_trans_type, gl_trans_no, trans_date, memo
        ) VALUES (
            " . (int) $dto->plan_id . ",
            " . ($dto->security_id === null ? 'NULL' : (int) $dto->security_id) . ",
            '" . ksf_inv_escape($dto->symbol) . "',
            '" . ksf_inv_escape($dto->sub_type) . "',
            " . (float) $dto->quantity . ",
            " . (float) $dto->price . ",
            " . (float) $dto->amount . ",
            " . (int) $dto->gl_trans_type . ",
            " . (int) $dto->gl_trans_no . ",
            '" . ksf_inv_escape($dto->trans_date) . "',
            '" . ksf_inv_escape($dto->memo) . "'
        )";
        if (!db_query($sql, 'Could not create investment transaction')) {
            return 0;
        }
        return (int) db_insert_id($GLOBALS['db'], $this->table);
    }

    public function delete(int $inv_trans_id): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE inv_trans_id = " . (int) $inv_trans_id;
        return (bool) db_query($sql, 'Could not delete investment transaction');
    }

    public function getLatestPriceBySymbol(string $symbol): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE symbol = '" . ksf_inv_escape($symbol) . "'
            ORDER BY trans_date DESC, inv_trans_id DESC LIMIT 1";
        $res = db_query($sql, 'Could not get latest price by symbol');
        if (!$res) {
            return null;
        }
        return db_fetch_assoc($res);
    }

    public function getPriceHistory(string $symbol, int $limit = 30): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE symbol = '" . ksf_inv_escape($symbol) . "'
            ORDER BY trans_date DESC, inv_trans_id DESC LIMIT " . (int) $limit;
        $res = db_query($sql, 'Could not get price history');
        if (!$res) {
            return [];
        }
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }
}
