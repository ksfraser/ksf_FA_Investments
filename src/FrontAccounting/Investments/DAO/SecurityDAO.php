<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DAO;

use ksfraser\FrontAccounting\Investments\DTO\SecurityDTO;

/**
 * DAO for 0_ksf_investment_securities.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-006
 */
class SecurityDAO
{
    private $table;

    public function __construct()
    {
        $this->table = TB_PREF . 'ksf_investment_securities';
    }

    public function search(array $criteria, int $limit = 100, int $offset = 0): array
    {
        $conditions = [];
        if (isset($criteria['asset_class']) && $criteria['asset_class'] !== '') {
            $conditions[] = "asset_class = '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['asset_class']) . "'";
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $sql = "SELECT * FROM {$this->table} {$where} LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        $res = db_query($sql, 'Could not search securities');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function getBySymbol(string $symbol): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE symbol = '" . mysqli_real_escape_string($GLOBALS['db'], $symbol) . "' LIMIT 1";
        $res = db_query($sql, 'Could not get security');
        if (!$res) {
            return null;
        }
        return db_fetch_assoc($res);
    }

    public function create(SecurityDTO $dto): int
    {
        $sql = "INSERT INTO {$this->table} (
            symbol, fund_code, name, asset_class, identifier_type,
            valuation_method, currency, active
        ) VALUES (
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->symbol) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->fund_code) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->name) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->asset_class) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->identifier_type) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->valuation_method) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->currency) . "',
            " . ($dto->active ? 1 : 0) . "
        )";
        if (!db_query($sql, 'Could not create security')) {
            return 0;
        }
        return (int) db_insert_id($GLOBALS['db'], $this->table);
    }

    public function update(SecurityDTO $dto): bool
    {
        $sql = "UPDATE {$this->table} SET
            symbol = '" . mysqli_real_escape_string($GLOBALS['db'], $dto->symbol) . "',
            name = '" . mysqli_real_escape_string($GLOBALS['db'], $dto->name) . "',
            asset_class = '" . mysqli_real_escape_string($GLOBALS['db'], $dto->asset_class) . "',
            active = " . ($dto->active ? 1 : 0) . "
            WHERE security_id = " . (int) $dto->security_id;
        return (bool) db_query($sql, 'Could not update security');
    }

    public function delete(int $security_id): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE security_id = " . (int) $security_id;
        return (bool) db_query($sql, 'Could not delete security');
    }

    public function countAll(): int
    {
        $res = db_query("SELECT COUNT(*) AS c FROM {$this->table}", 'Could not count securities');
        $row = db_fetch_assoc($res);
        return (int) $row['c'];
    }

    /**
     * Latest price per symbol, optionally filtered by symbol.
     *
     * @param string $symbol
     * @param int    $limit
     * @param int    $offset
     * @return array<int, array<string, mixed>>
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-022
     */
    public function getLatestPrices(string $symbol = '', int $limit = 20, int $offset = 0): array
    {
        $where = '';
        if ($symbol !== '') {
            $where = "WHERE symbol = '" . mysqli_real_escape_string($GLOBALS['db'], $symbol) . "'";
        }
        $sql = "SELECT sp.* FROM {$this->table} sp
            INNER JOIN (
                SELECT symbol, MAX(date_) AS max_date
                FROM " . TB_PREF . "ksf_investment_security_prices
                {$where}
                GROUP BY symbol
            ) latest ON sp.symbol = latest.symbol AND sp.date_ = latest.max_date
            ORDER BY sp.symbol
            LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        $res = db_query($sql, 'Could not get latest prices');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }
}
