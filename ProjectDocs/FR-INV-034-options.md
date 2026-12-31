# Functional Requirement — FR-INV-034 Options Trading

**Related**: BR-INV-001, FR-INV-033

## Description
Options trading is tracked with call/put type, long/short position, strike
price, expiry date, underlying symbol, premium paid, current market price,
implied volatility, delta, and intrinsic value. Realized P&L is tracked on
close/exercise.

## Acceptance Criteria
- `0_ksf_investment_options` stores strike price, expiry date, underlying
  symbol, option type, position type, premium paid, contract size, contracts.
- Intrinsic value per contract is computed (max(0, market - strike) for calls,
  max(0, strike - market) for puts).
- Unrealized P&L is computed (current value - cost basis).
- Hook capability `invest_options` exposes search/create.
- Options tab displays options with P&L.

## Code File(s)
`sql/install.sql`
`src/FrontAccounting/Investments/DAO/OptionDAO.php`
`src/FrontAccounting/Investments/Service/OptionService.php`
`src/FrontAccounting/Investments/DTO/OptionDTO.php`
`src/FrontAccounting/Investments/Controller/OptionsTabController.php`

## Test
UT-INV-034-001-001

## @BABOK Related
FR-INV-034
