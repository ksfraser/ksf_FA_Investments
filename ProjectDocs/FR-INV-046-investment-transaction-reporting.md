# Functional Requirement — FR-INV-046 Investment Transaction Reporting

**Related**: BR-INV-001, FR-INV-025, FR-INV-026, FR-INV-017, FR-INV-019, FR-INV-020

## Description
The module shall provide a transaction reporting screen that lists all investment
transactions (contributions, withdrawals, purchases, sales, transfers, dividends,
interest, splits, reverse-splits, cancels, revaluations) across all accounts for
an investor. Users can filter by owner, date range, transaction type, and specific
account (plan). Each row shows the linked FA GL journal entry number for audit
traceability and a tax implication indicator (taxable, deductible, withholding,
none).

## Acceptance Criteria
- Transaction report table lists all investment transactions across accounts
- Filtering by owner (beneficial owner), date range, transaction type, and
  account/security
- Each row shows GL trans_no linking to native FA gl_trans journal entry
- Tax implication indicator shown per row (taxable, deductible, withholding,
  capital gain, none)
- Summary totals for amount and tax withheld
- Filter dropdowns for owners, plans, securities, and transaction types

## Code File(s)
`src/FrontAccounting/Investments/Controller/TransactionReportTabController.php`
`src/FrontAccounting/Investments/Service/InvestmentTransactionReportService.php`
`src/FrontAccounting/Investments/DAO/TransactionReportDAO.php`
`src/FrontAccounting/Investments/DTO/TransactionReportDTO.php`

## Test
UT-INV-046-001-001

## @BABOK Related
FR-INV-046
