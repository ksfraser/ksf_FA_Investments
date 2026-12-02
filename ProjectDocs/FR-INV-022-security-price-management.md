# Functional Requirement — FR-INV-022 Security Price Management

**Related**: BR-INV-001, FR-INV-006

## Description
A Prices tab lets users review and manage security prices. For each symbol the
user can view either (a) the most recent price, or (b) the last N prices
recorded, selectable by radio button. A filter DDL selects which symbol/asset
class to display. A data form below adds or edits a price row (symbol, date,
price, source). A Refresh button (manual or cron) can pull prices from
yfinance/a stock-market API or CSV import. Precious metals are priced like
daily spot rates.

## Acceptance Criteria
- `0_ksf_investment_security_prices` stores price_id, symbol, date_, price,
  source.
- Prices tab radio: 'latest' (latest price per symbol) vs 'history' (last N
  prices per symbol).
- Filter DDL lists symbols with asset class.
- Add/edit price form below the summary table.
- Hook capability `invest_prices` exposes search/create/update.

## Code File(s)
`sql/install.sql`
`src/FrontAccounting/Investments/DAO/SecurityPriceDAO.php`
`src/FrontAccounting/Investments/DAO/SecurityDAO.php`
`src/FrontAccounting/Investments/Controller/PricesTabController.php`

## Test
UT-INV-022-001-001

## @BABOK Related
FR-INV-022
