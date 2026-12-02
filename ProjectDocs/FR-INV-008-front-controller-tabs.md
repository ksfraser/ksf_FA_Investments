# Functional Requirement — FR-INV-008 Front Controller and Tabs

**Related**: BR-INV-001, ARCH-INV-002, UC-INV-002

## Description
`index.php` is a thin front controller using `AbstractFrontController` +
`InvestmentAppShell`. Phase A (global scope): resolve `$page_security`,
include session.inc, add_access_extensions, include ui.inc. Phase B:
`$fc->run()`. Tabs: Dashboard, Plans, Securities, Contributions, Withdrawals,
Valuation, Tax, Setup. Controller-backed SRP tabs delegate to DAOs/services.

## Acceptance Criteria
- `index.php?view=<tab>` canonical; `?tab=<tab>` alias; `normalise_get=false`.
- `$page_security` set before session.inc; `add_access_extensions()` called.
- Each tab has `page_security` area; access enforced fail-closed.

## Code File(s)
`index.php`
`src/FrontAccounting/Investments/App/InvestmentFrontController.php`
`src/FrontAccounting/Investments/App/InvestmentAppShell.php`
`src/FrontAccounting/Investments/Controller/*TabController.php`

## Test
UT-INV-008-001-001

## @BABOK Related
FR-INV-008
