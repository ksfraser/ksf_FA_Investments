<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DAO;

/**
 * DAO for 0_ksf_investment_tax_years and 0_ksf_investment_tax_adjustments.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-005
 */
class TaxYearDAO
{
    private $yearsTable;
    private $adjTable;

    public function __construct()
    {
        $this->yearsTable = TB_PREF . 'ksf_investment_tax_years';
        $this->adjTable   = TB_PREF . 'ksf_investment_tax_adjustments';
    }

    public function upsert(array $data): bool
    {
        $sql = "INSERT INTO {$this->yearsTable} (
            investor_id, tax_year, book_net_income, deductions,
            taxable_withdrawals, grossed_up_dividends, capital_gains,
            taxable_income, estimated_tax, marginal_rate
        ) VALUES (
            " . (int) $data['investor_id'] . ",
            " . (int) $data['tax_year'] . ",
            " . (float) $data['book_net_income'] . ",
            " . (float) $data['deductions'] . ",
            " . (float) $data['taxable_withdrawals'] . ",
            " . (float) $data['grossed_up_dividends'] . ",
            " . (float) $data['capital_gains'] . ",
            " . (float) $data['taxable_income'] . ",
            " . (float) $data['estimated_tax'] . ",
            " . (float) $data['marginal_rate'] . "
        )
        ON DUPLICATE KEY UPDATE
            book_net_income=VALUES(book_net_income),
            deductions=VALUES(deductions),
            taxable_withdrawals=VALUES(taxable_withdrawals),
            grossed_up_dividends=VALUES(grossed_up_dividends),
            capital_gains=VALUES(capital_gains),
            taxable_income=VALUES(taxable_income),
            estimated_tax=VALUES(estimated_tax),
            marginal_rate=VALUES(marginal_rate)";
        return (bool) db_query($sql, 'Could not upsert tax year');
    }

    public function get(int $investor_id, int $tax_year): ?array
    {
        $sql = "SELECT * FROM {$this->yearsTable}
            WHERE investor_id = " . (int) $investor_id . "
            AND tax_year = " . (int) $tax_year . " LIMIT 1";
        $res = db_query($sql, 'Could not get tax year');
        if (!$res) {
            return null;
        }
        return db_fetch_assoc($res);
    }

    public function addAdjustment(array $data): int
    {
        $sql = "INSERT INTO {$this->adjTable} (
            investor_id, tax_year, adjustment_type, amount, description
        ) VALUES (
            " . (int) $data['investor_id'] . ",
            " . (int) $data['tax_year'] . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $data['adjustment_type']) . "',
            " . (float) $data['amount'] . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $data['description']) . "'
        )";
        if (!db_query($sql, 'Could not add tax adjustment')) {
            return 0;
        }
        return (int) db_insert_id($GLOBALS['db'], $this->adjTable);
    }
}
