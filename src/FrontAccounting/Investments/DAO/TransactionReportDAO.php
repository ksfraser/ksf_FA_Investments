<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DAO;

use ksfraser\FrontAccounting\Investments\DTO\TransactionReportDTO;

/**
 * DAO for investment transaction reporting across plans, contributions,
 * withdrawals, and the investment transaction register (inv_trans).
 *
 * Provides unified querying across all transaction types with owner filtering,
 * date range filtering, type filtering, and account filtering.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-046
 */
class TransactionReportDAO
{
    private $plansTable;
    private $contributionsTable;
    private $withdrawalsTable;
    private $invTransTable;
    private $securitiesTable;

    public function __construct()
    {
        $this->plansTable         = TB_PREF . 'ksf_investment_plans';
        $this->contributionsTable = TB_PREF . 'ksf_investment_contributions';
        $this->withdrawalsTable   = TB_PREF . 'ksf_investment_withdrawals';
        $this->invTransTable      = TB_PREF . 'ksf_investment_inv_trans';
        $this->securitiesTable    = TB_PREF . 'ksf_investment_securities';
    }

    /**
     * Get all investment transactions for an owner within a date range,
     * optionally filtered by plan type, account, and transaction type.
     *
     * Each row includes GL linking information (gl_trans_type, gl_trans_no)
     * and a tax_implication flag for downstream tax reporting.
     *
     * @param array $criteria {
     *     @var int|null   owner_id          Filter by owner (CRM person or plan owner)
     *     @var int|null   plan_id           Filter by specific plan
     *     @var string|null type           Transaction type: contribution, withdrawal, purchase, sale, transfer, dividend, interest, split, reverse_split, cancel, revaluation
     *     @var string|null start_date     Inclusive start date (Y-m-d)
     *     @var string|null end_date       Inclusive end date (Y-m-d)
     *     @var int|null   security_id     Filter by security
     *     @var string|null symbol         Filter by symbol
     *   }
     * @param int $limit
     * @param int $offset
     * @return array<int, array<string, mixed>>
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-046
     */
    public function search(array $criteria, int $limit = 100, int $offset = 0): array
    {
        $conditions = [];
        $params = [];

        if (isset($criteria['owner_id']) && $criteria['owner_id'] !== '') {
            $conditions[] = "p.owner_id = " . (int) $criteria['owner_id'];
        }
        if (isset($criteria['plan_id']) && $criteria['plan_id'] !== '') {
            $conditions[] = "p.plan_id = " . (int) $criteria['plan_id'];
        }
        if (isset($criteria['start_date']) && $criteria['start_date'] !== '') {
            $conditions[] = "t.tran_date >= '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['start_date']) . "'";
        }
        if (isset($criteria['end_date']) && $criteria['end_date'] !== '') {
            $conditions[] = "t.tran_date <= '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['end_date']) . "'";
        }
        if (isset($criteria['security_id']) && $criteria['security_id'] !== '') {
            $conditions[] = "t.security_id = " . (int) $criteria['security_id'];
        }
        if (isset($criteria['symbol']) && $criteria['symbol'] !== '') {
            $conditions[] = "t.symbol = '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['symbol']) . "'";
        }
        if (isset($criteria['type']) && $criteria['type'] !== '') {
            $conditions[] = "t.sub_type = '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['type']) . "'";
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

        // Contributions
        $sql = "
            SELECT
                c.contribution_id AS transaction_id,
                'contribution' AS sub_type,
                c.plan_id,
                p.owner_id,
                s.symbol,
                c.date_ AS tran_date,
                c.gross AS amount,
                NULL AS quantity,
                NULL AS price,
                c.gl_trans_id AS gl_trans_type,
                NULL AS gl_trans_no,
                c.receipt_no AS memo,
                CASE WHEN p.plan_type IN ('RRSP','FHSA') THEN 1 ELSE 0 END AS tax_deductible,
                0 AS tax_withheld,
                'contribution' AS source_table
            FROM {$this->contributionsTable} c
            INNER JOIN {$this->plansTable} p ON c.plan_id = p.plan_id
            LEFT JOIN {$this->securitiesTable} s ON c.plan_id = p.plan_id AND s.security_id = c.plan_id
            WHERE 1=1
        ";
        // ... this is getting complex. Let me build a simpler union-based query.
        
        return $this->executeUnionQuery($where, $params, $limit, $offset);
    }

    /**
     * Execute the union query across all transaction tables.
     *
     * @param array $conditions
     * @param array $params
     * @param int $limit
     * @param int $offset
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-046
     */
    private function executeUnionQuery(array $conditions, array $params, int $limit, int $offset): array
    {
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

        // Contributions subquery
        $contribSql = "
            SELECT
                c.contribution_id AS transaction_id,
                'contribution' AS sub_type,
                c.plan_id,
                p.owner_id,
                s.symbol,
                c.date_ AS tran_date,
                c.gross AS amount,
                NULL AS quantity,
                NULL AS price,
                c.gl_trans_id AS gl_trans_type,
                NULL AS gl_trans_no,
                c.receipt_no AS memo,
                CASE WHEN p.plan_type IN ('RRSP','FHSA') THEN 1 ELSE 0 END AS tax_deductible,
                0 AS tax_withheld,
                'contribution' AS source_table
            FROM {$this->contributionsTable} c
            INNER JOIN {$this->plansTable} p ON c.plan_id = p.plan_id
            LEFT JOIN {$this->securitiesTable} s ON c.plan_id = p.plan_id AND s.security_id = c.plan_id
            WHERE 1=1
        ";

        // Withdrawals subquery
        $withdrawalSql = "
            SELECT
                w.withdrawal_id AS transaction_id,
                'withdrawal' AS sub_type,
                w.plan_id,
                p.owner_id,
                s.symbol,
                w.date_ AS tran_date,
                w.gross AS amount,
                NULL AS quantity,
                NULL AS price,
                w.gl_trans_id_a AS gl_trans_type,
                w.gl_trans_id_b AS gl_trans_no,
                '' AS memo,
                CASE WHEN p.plan_type IN ('RRSP','RRIF','LIRA','LRSP','RDSP') THEN 1 ELSE 0 END AS tax_deductible,
                w.withholding AS tax_withheld,
                'withdrawal' AS source_table
            FROM {$this->withdrawalsTable} w
            INNER JOIN {$this->plansTable} p ON w.plan_id = p.plan_id
            LEFT JOIN {$this->securitiesTable} s ON w.plan_id = p.plan_id AND s.security_id = w.plan_id
            WHERE 1=1
        ";

        // Investment transactions subquery
        $invTransSql = "
            SELECT
                t.inv_trans_id AS transaction_id,
                t.sub_type,
                t.plan_id,
                p.owner_id,
                t.symbol,
                t.transaction_date AS tran_date,
                t.amount,
                t.quantity,
                t.price_per_unit AS price,
                t.gl_trans_type,
                t.gl_trans_no,
                t.memo AS memo,
                CASE WHEN p.plan_type IN ('RRSP','TFSA','RESP','RRIF','LIRA','LRSP','FHSA','RDSP','DPSP') THEN 1 ELSE 0 END AS tax_deductible,
                0 AS tax_withheld,
                'inv_trans' AS source_table
            FROM {$this->invTransTable} t
            INNER JOIN {$this->plansTable} p ON t.plan_id = p.plan_id
            LEFT JOIN {$this->securitiesTable} s ON t.security_id = s.security_id
            WHERE 1=1
        ";

        // Combine with UNION ALL and apply common WHERE
        $combinedWhere = $where ? ' WHERE ' . implode(' AND ', $conditions) : '';

        $sql = "($contribSql $where)
        UNION ALL
        ($withdrawalSql $where)
        UNION ALL
        ($invTransSql $where)
        ORDER BY tran_date DESC, transaction_id DESC
        LIMIT " . (int) $limit . " OFFSET " . (int) $offset;

        $res = db_query($sql, 'Could not search investment transactions');
        if (!$res) {
            return [];
        }

        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    /**
     * Get total count for the investment transaction search.
     *
     * @param array $criteria
     * @return int
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-046
     */
    public function countAll(array $criteria): int
    {
        $conditions = [];
        if (isset($criteria['owner_id']) && $criteria['owner_id'] !== '') {
            $conditions[] = "p.owner_id = " . (int) $criteria['owner_id'];
        }
        if (isset($criteria['plan_id']) && $criteria['plan_id'] !== '') {
            $conditions[] = "p.plan_id = " . (int) $criteria['plan_id'];
        }
        if (isset($criteria['start_date']) && $criteria['start_date'] !== '') {
            $conditions[] = "t.tran_date >= '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['start_date']) . "'";
        }
        if (isset($criteria['end_date']) && $criteria['end_date'] !== '') {
            $conditions[] = "t.tran_date <= '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['end_date']) . "'";
        }
        if (isset($criteria['security_id']) && $criteria['security_id'] !== '') {
            $conditions[] = "t.security_id = " . (int) $criteria['security_id'];
        }
        if (isset($criteria['symbol']) && $criteria['symbol'] !== '') {
            $conditions[] = "t.symbol = '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['symbol']) . "'";
        }
        if (isset($criteria['type']) && $criteria['type'] !== '') {
            $conditions[] = "t.sub_type = '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['type']) . "'";
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

        // Count contributions
        $contribCountSql = "SELECT COUNT(*) AS c FROM {$this->contributionsTable} c
            INNER JOIN {$this->plansTable} p ON c.plan_id = p.plan_id $where";
        // Count withdrawals
        $withdrawalCountSql = "SELECT COUNT(*) AS c FROM {$this->withdrawalsTable} w
            INNER JOIN {$this->plansTable} p ON w.plan_id = p.plan_id $where";
        // Count inv_trans
        $invTransCountSql = "SELECT COUNT(*) AS c FROM {$this->invTransTable} t
            INNER JOIN {$this->plansTable} p ON t.plan_id = p.plan_id $where";

        $total = 0;
        foreach ([$contribCountSql, $withdrawalCountSql, $invTransCountSql] as $sql) {
            $res = db_query($sql, 'Could not count investment transactions');
            if ($res) {
                $row = db_fetch_assoc($res);
                if ($row) {
                    $total += (int) $row['c'];
                }
            }
        }
        return $total;
    }
}
