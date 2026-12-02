<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DAO;

use ksfraser\FrontAccounting\Investments\DTO\HoldingDTO;

/**
 * DAO for 0_ksf_investment_holdings.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-006
 */
class HoldingDAO
{
    private $table;

    public function __construct()
    {
        $this->table = TB_PREF . 'ksf_investment_holdings';
    }

    public function search(array $criteria, int $limit = 100): array
    {
        $conditions = [];
        if (isset($criteria['plan_id'])) {
            $conditions[] = "plan_id = " . (int) $criteria['plan_id'];
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $sql = "SELECT * FROM {$this->table} {$where} LIMIT " . (int) $limit;
        $res = db_query($sql, 'Could not search holdings');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function create(HoldingDTO $dto): int
    {
        $sql = "INSERT INTO {$this->table} (
            plan_id, security_id, quantity, cost_basis_per_unit,
            market_price, market_value, cost_basis,
            unrealized_gain_loss, last_reval_date
        ) VALUES (
            " . (int) $dto->plan_id . ",
            " . (int) $dto->security_id . ",
            " . (float) $dto->quantity . ",
            " . (float) $dto->cost_basis_per_unit . ",
            " . (float) $dto->market_price . ",
            " . (float) $dto->market_value . ",
            " . (float) $dto->cost_basis . ",
            " . (float) $dto->unrealized_gain_loss . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->last_reval_date ?? '') . "'
        )";
        if (!db_query($sql, 'Could not create holding')) {
            return 0;
        }
        return (int) db_insert_id($GLOBALS['db'], $this->table);
    }

    public function update(HoldingDTO $dto): bool
    {
        $sql = "UPDATE {$this->table} SET
            market_price = " . (float) $dto->market_price . ",
            market_value = " . (float) $dto->market_value . ",
            unrealized_gain_loss = " . (float) $dto->unrealized_gain_loss . ",
            last_reval_date = '" . mysqli_real_escape_string($GLOBALS['db'], $dto->last_reval_date ?? '') . "'
            WHERE holding_id = " . (int) $dto->holding_id;
        return (bool) db_query($sql, 'Could not update holding');
    }

    public function delete(int $holding_id): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE holding_id = " . (int) $holding_id;
        return (bool) db_query($sql, 'Could not delete holding');
    }
}
