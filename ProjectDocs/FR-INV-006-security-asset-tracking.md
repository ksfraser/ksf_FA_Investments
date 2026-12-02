# Functional Requirement — FR-INV-006 Security and Asset Tracking

**Related**: BR-INV-001, ARCH-INV-006, UC-INV-005

## Description
Optional tracking of investments within accounts. Asset classes: stock,
mutual_fund, etf, seg_fund, real_estate, precious_metal, gem, art, mineral,
cash. Identifier types: symbol, fund_code, serial, address. Valuation methods:
daily market, appraisal, cost, NAV. Precious metals priced like daily spot
rates; real estate uses appraisal/cost. Daily price table; holdings; revaluation
journals against unrealized gain/loss GL sub-accounts.

## Acceptance Criteria
- `0_ksf_investment_securities` (symbol/fund code, asset class, identifier
  type, valuation method).
- `0_ksf_investment_security_prices` (date, price, source).
- `0_ksf_investment_holdings` (quantity, cost basis, market value).
- Revaluation journal posted when price changes.
- `track_securities` flag gates holding creation.

## Code File(s)
`src/FrontAccounting/Investments/Service/SecurityService.php`
`src/FrontAccounting/Investments/Service/RevaluationService.php`
`src/FrontAccounting/Investments/DAO/SecurityDAO.php`
`src/FrontAccounting/Investments/DAO/HoldingDAO.php`

## Test
UT-INV-006-001-001, UT-INV-006-001-002

## @BABOK Related
FR-INV-006
