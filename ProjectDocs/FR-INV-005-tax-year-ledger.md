# Functional Requirement — FR-INV-005 Tax-Year Ledger

**Related**: BR-INV-001, ARCH-INV-005, UC-INV-006

## Description
Separate tax-year ledger computes taxable income and estimated tax liability
from book P&L plus RRSP/FHSA deductions, taxable withdrawals, grossed-up
dividends, capital gains. Does not distort book P&L unless a year-end provision
journal is explicitly posted.

## Acceptance Criteria
- `0_ksf_investment_tax_years` per investor/tax_year.
- `0_ksf_investment_tax_adjustments` per adjustment.
- Computes taxable income = book net income + taxable withdrawals +
  grossed-up dividends + capital gains - RRSP/FHSA deductions.
- Estimated tax liability using configurable federal/provincial brackets.
- Optional year-end provision journal (Dr income tax expense / Cr tax payable).

## Code File(s)
`src/FrontAccounting/Investments/Service/TaxEngineService.php`
`src/FrontAccounting/Investments/DAO/TaxYearDAO.php`

## Test
UT-INV-005-001-001, UT-INV-005-001-002

## @BABOK Related
FR-INV-005
