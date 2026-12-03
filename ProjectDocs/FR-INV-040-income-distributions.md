# Functional Requirement — FR-INV-040 Income Distribution Tracking

**Related**: BR-INV-001, FR-INV-025

## Description
Income and distributions (dividends, interest, capital gains distributions,
return of capital, foreign dividends) generated within an account are tracked
as separate transactions with GL income postings. Registered accounts shelter
the income; non-registered accounts make it taxable. Reinvested (DRIP)
distributions increase holding quantity and cost basis.

## Acceptance Criteria
- `0_ksf_investment_income_distributions` stores plan_id, security_id, symbol,
  sub_type, gross_amount, withholding_tax, net_amount, eligible_dividend,
  foreign_tax_paid, tax_year, reporting_slip, gl_trans_id,
  distribution_date, reinvested.
- Distribution posts balanced journal: Dr Investment Asset / Cr Dividend or
  Interest Income.
- Reinvested distributions update holding quantity and cost basis.
- Hook capability `invest_income` exposes search/create/delete.

## Code File(s)
`sql/install.sql`
`src/FrontAccounting/Investments/DAO/IncomeDistributionDAO.php`
`src/FrontAccounting/Investments/Service/IncomeDistributionService.php`
`src/FrontAccounting/Investments/DTO/IncomeDistributionDTO.php`
`src/FrontAccounting/Investments/Controller/IncomeTabController.php`

## Test
UT-INV-040-001-001

## @BABOK Related
FR-INV-040
