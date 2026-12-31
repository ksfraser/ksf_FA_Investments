# Functional Requirement — FR-INV-025 Income / Distribution Tracking

**Related**: BR-INV-001, FR-INV-006

## Description
Income and distributions generated within an account (dividends, interest,
capital gains distributions, return of capital, foreign dividends) shall be
tracked as separate transactions with GL income postings. Registered accounts
(RRSP/TFSA/RESP/RRIF/LIRA/LRSP/FHSA/RDSP/DPSP) shelter the income;
non-registered accounts make it taxable. Reinvested (DRIP) distributions
increase holding quantity and cost basis.

## Acceptance Criteria
- `0_ksf_investment_income_distributions` stores plan_id, security_id, symbol,
  sub_type, gross_amount, withholding_tax, net_amount, eligible_dividend,
  foreign_tax_paid, tax_year, reporting_slip, gl_trans_id, distribution_date,
  reinvested.
- Distribution posts a balanced journal: Dr Investment Asset / Cr Dividend or
  Interest Income.
- Reinvested distributions update holding quantity and cost basis.
- Income is taxable for non-registered accounts; sheltered for registered
  accounts.

## Code File(s)
`sql/install.sql`
`src/FrontAccounting/Investments/DAO/IncomeDistributionDAO.php`
`src/FrontAccounting/Investments/Service/IncomeDistributionService.php`
`src/FrontAccounting/Investments/DTO/IncomeDistributionDTO.php`
`src/FrontAccounting/Investments/Controller/IncomeTabController.php`

## Test
UT-INV-025-001-001

## @BABOK Related
FR-INV-025
