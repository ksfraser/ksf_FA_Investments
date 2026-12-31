<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DAO;

use ksfraser\FrontAccounting\Investments\DTO\OptionDTO;

/**
 * DAO for 0_ksf_investment_options - Options.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-034
 */
class OptionDAO
{
    private $table;

    public function __construct()
    {
        $this->table = TB_PREF . 'ksf_investment_options';
    }

    public function search(array $criteria, int $limit = 100, int $offset = 0): array
    {
        $conditions = [];
        if (isset($criteria['plan_id'])) {
            $conditions[] = "plan_id = " . (int) $criteria['plan_id'];
        }
        if (isset($criteria['underlying_security_id'])) {
            $conditions[] = "underlying_security_id = " . (int) $criteria['underlying_security_id'];
        }
        if (isset($criteria['option_type']) && $criteria['option_type'] !== '') {
            $conditions[] = "option_type = '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['option_type']) . "'";
        }
        if (isset($criteria['position_type']) && $criteria['position_type'] !== '') {
            $conditions[] = "position_type = '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['position_type']) . "'";
        }
        if (isset($criteria['status']) && $criteria['status'] !== '') {
            $conditions[] = "status = '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['status']) . "'";
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $sql = "SELECT * FROM {$this->table} {$where}
            ORDER BY expiry_date ASC, option_id DESC
            LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        $res = db_query($sql, 'Could not search options');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function countAll(): int
    {
        $res = db_query("SELECT COUNT(*) AS c FROM {$this->table}", 'Could not count options');
        $row = db_fetch_assoc($res);
        return (int) $row['c'];
    }

    public function create(OptionDTO $dto): int
    {
        $sql = "INSERT INTO {$this->table} (
            plan_id, underlying_security_id, underlying_symbol, option_type,
            position_type, strike_price, contract_size, number_of_contracts,
            expiry_date, premium_paid_per_contract,
            current_market_price_per_contract, implied_volatility, delta,
            status, opened_date, closed_date, realized_pnl
        ) VALUES (
            " . (int) $dto->plan_id . ",
            " . ($dto->underlying_security_id === null ? 'NULL' : (int) $dto->underlying_security_id) . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->underlying_symbol) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->option_type) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->position_type) . "',
            " . (float) $dto->strike_price . ",
            " . (int) $dto->contract_size . ",
            " . (int) $dto->number_of_contracts . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->expiry_date) . "',
            " . (float) $dto->premium_paid_per_contract . ",
            " . (float) $dto->current_market_price_per_contract . ",
            " . (float) $dto->implied_volatility . ",
            " . (float) $dto->delta . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->status) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->opened_date) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->closed_date ?? '') . "',
            " . (float) $dto->realized_pnl . "
        )";
        if (!db_query($sql, 'Could not create option')) {
            return 0;
        }
        return (int) db_insert_id($GLOBALS['db'], $this->table);
    }

    public function getByPlan(int $planId): array
    {
        $sql = "SELECT * FROM {$this->table}
            WHERE plan_id = " . (int) $planId
            . " ORDER BY expiry_date ASC";
        $res = db_query($sql, 'Could not get options by plan');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function delete(int $optionId): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE option_id = " . (int) $optionId;
        return (bool) db_query($sql, 'Could not delete option');
    }
}
