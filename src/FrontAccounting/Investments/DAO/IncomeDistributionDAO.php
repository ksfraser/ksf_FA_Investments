<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DAO;

use ksfraser\FrontAccounting\Investments\DTO\IncomeDistributionDTO;

/**
 * DAO for 0_ksf_investment_income_distributions (dividends, interest,
 * capital gains distributions, return of capital).
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-025
 */
class IncomeDistributionDAO
{
    private $table;

    public function __construct()
    {
        $this->table = TB_PREF . 'ksf_investment_income_distributions';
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
            ORDER BY distribution_date DESC, distribution_id DESC
            LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        $res = db_query($sql, 'Could not search income distributions');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function countAll(): int
    {
        $res = db_query("SELECT COUNT(*) AS c FROM {$this->table}", 'Could not count income distributions');
        $row = db_fetch_assoc($res);
        return (int) $row['c'];
    }

    public function create(IncomeDistributionDTO $dto): int
    {
        $sql = "INSERT INTO {$this->table} (
            plan_id, security_id, symbol, sub_type, gross_amount,
            withholding_tax, net_amount, eligible_dividend, foreign_tax_paid,
            tax_year, reporting_slip, gl_trans_id, distribution_date,
            reinvested
        ) VALUES (
            " . (int) $dto->plan_id . ",
            " . ($dto->security_id === null ? 'NULL' : (int) $dto->security_id) . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->symbol) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->sub_type) . "',
            " . (float) $dto->gross_amount . ",
            " . (float) $dto->withholding_tax . ",
            " . (float) $dto->net_amount . ",
            " . ($dto->eligible_dividend ? 1 : 0) . ",
            " . (float) $dto->foreign_tax_paid . ",
            " . (int) $dto->tax_year . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->reporting_slip ?? '') . "',
            " . ($dto->gl_trans_id === null ? 'NULL' : (int) $dto->gl_trans_id) . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->distribution_date) . "',
            " . ($dto->reinvested ? 1 : 0) . "
        )";
        if (!db_query($sql, 'Could not create income distribution')) {
            return 0;
        }
        return (int) db_insert_id($GLOBALS['db'], $this->table);
    }

    public function totalsByPlanAndYear(int $plan_id, int $tax_year): array
    {
        $sql = "SELECT
            COALESCE(SUM(gross_amount),0) AS gross,
            COALESCE(SUM(withholding_tax),0) AS withholding,
            COALESCE(SUM(net_amount),0) AS net,
            COALESCE(SUM(foreign_tax_paid),0) AS foreign_tax
        FROM {$this->table}
        WHERE plan_id = " . (int) $plan_id . " AND tax_year = " . (int) $tax_year;
        $res = db_query($sql, 'Could not total income distributions');
        $row = db_fetch_assoc($res);
        return [
            'gross' => (float) $row['gross'],
            'withholding' => (float) $row['withholding'],
            'net' => (float) $row['net'],
            'foreign_tax' => (float) $row['foreign_tax'],
        ];
    }

    public function delete(int $distribution_id): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE distribution_id = " . (int) $distribution_id;
        return (bool) db_query($sql, 'Could not delete income distribution');
    }
}
