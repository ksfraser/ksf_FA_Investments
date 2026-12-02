<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DAO;

/**
 * DAO for 0_ksf_investment_gl_mapping.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-002
 */
class GLMappingDAO
{
    private $table;

    public function __construct()
    {
        $this->table = TB_PREF . 'ksf_investment_gl_mapping';
    }

    public function search(array $criteria, int $limit = 100): array
    {
        $conditions = [];
        if (isset($criteria['plan_type']) && $criteria['plan_type'] !== '') {
            $conditions[] = "plan_type = '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['plan_type']) . "'";
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $sql = "SELECT * FROM {$this->table} {$where} LIMIT " . (int) $limit;
        $res = db_query($sql, 'Could not search GL mappings');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function getCode(string $plan_type, string $role): ?string
    {
        $sql = "SELECT gl_account_code FROM {$this->table}
            WHERE plan_type = '" . mysqli_real_escape_string($GLOBALS['db'], $plan_type) . "'
            AND role = '" . mysqli_real_escape_string($GLOBALS['db'], $role) . "' LIMIT 1";
        $res = db_query($sql, 'Could not get GL mapping');
        if (!$res) {
            return null;
        }
        $row = db_fetch_assoc($res);
        return $row ? $row['gl_account_code'] : null;
    }

    public function upsert(string $plan_type, string $role, string $gl_account_code): bool
    {
        $sql = "INSERT INTO {$this->table} (plan_type, role, gl_account_code)
            VALUES ('" . mysqli_real_escape_string($GLOBALS['db'], $plan_type) . "',
                    '" . mysqli_real_escape_string($GLOBALS['db'], $role) . "',
                    '" . mysqli_real_escape_string($GLOBALS['db'], $gl_account_code) . "')
            ON DUPLICATE KEY UPDATE gl_account_code = VALUES(gl_account_code)";
        return (bool) db_query($sql, 'Could not upsert GL mapping');
    }
}
