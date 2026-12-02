<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DAO;

/**
 * DAO for 0_ksf_investment_security_prices.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-006
 */
class SecurityPriceDAO
{
    private $table;

    public function __construct()
    {
        $this->table = TB_PREF . 'ksf_investment_security_prices';
    }

    public function upsert(string $symbol, string $date, float $price, string $source): bool
    {
        $sql = "INSERT INTO {$this->table} (symbol, date_, price, source)
            VALUES ('" . ksf_inv_escape($symbol) . "',
                    '" . ksf_inv_escape($date) . "',
                    " . (float) $price . ",
                    '" . ksf_inv_escape($source) . "')
            ON DUPLICATE KEY UPDATE price = VALUES(price), source = VALUES(source)";
        return (bool) db_query($sql, 'Could not upsert security price');
    }

    public function getLatest(string $symbol): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE symbol = '" . ksf_inv_escape($symbol) . "'
            ORDER BY date_ DESC LIMIT 1";
        $res = db_query($sql, 'Could not get latest price');
        if (!$res) {
            return null;
        }
        $row = db_fetch_assoc($res);
        return $row ?: null;
    }

    public function getHistory(string $symbol, int $limit = 30): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE symbol = '" . ksf_inv_escape($symbol) . "'
            ORDER BY date_ DESC LIMIT " . (int) $limit;
        $res = db_query($sql, 'Could not get price history');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }
}
