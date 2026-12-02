# Architecture Requirement — ksf_FA_Investments

**Module Code**: INV
**Related**: BR-INV-001

---

## ARCH-INV-001: Core / FA wrapper split

Business logic (plan types, tax rules, valuation, revaluation math) lives in
`ksf_investment` (`ksfraser\Investment\`). The FA adapter
`ksf_FA_Investments` (`ksfraser\FrontAccounting\Investments\`) owns hooks,
controllers, DAOs, GL/journal posting, pages. The wrapper never instantiates
core classes directly where a hook boundary exists; core classes are consumed
through the adapter's service layer.

**Code**: `src/FrontAccounting/Investments/Service/*`, `ksf_investment/src/Investment/Engine/*`
**Test**: UT-INV-001-001-001

## ARCH-INV-002: Controller / router pattern

`index.php` is a thin front controller using
`ksfraser\FrontAccounting\Common\App\AbstractFrontController` +
`InvestmentAppShell`. Phase A (global scope): resolve `$page_security`,
`include session.inc`, `add_access_extensions()`, `include ui.inc`. Phase B:
`$fc->run()`. URL `?view=<tab>` canonical, `?tab=<tab>` alias, `normalise_get =
false`.

**Code**: `index.php`, `src/.../App/InvestmentFrontController.php`,
`src/.../App/InvestmentAppShell.php`
**Test**: UT-INV-008-001-001

## ARCH-INV-003: Hook responders

`hooks_ksf_FA_Investments` implements the 4-method discovery contract and
dispatches `invest:<action>` to services. Cross-module native access uses
`hook_invoke_first('ksf_FA_NativeResponder', 'FETCH_GL_ACCOUNT'|
'CREATE_GL_ACCOUNT'|'CREATE_GL_TRANS'|...)`, never direct instantiation.

**Code**: `hooks.php`, `src/.../Service/*`
**Test**: UT-INV-007-001-001

## ARCH-INV-004: Double-entry posting model

- Contribution: Dr Investment Asset / Cr Savings.
- Withdrawal Entry A: Dr Savings (net) + Dr Income Tax Prepaid (asset) / Cr Investment Asset (gross).
- Withdrawal Entry B: Dr RRSP Withdrawal Offset (permanent equity) / Cr Withdrawal Income (gross).
- Tax refund/benefit recorded separately against income tax expense / tax payable.

**Code**: `src/.../Service/JournalPostingService.php`
**Test**: UT-INV-003-001-001, UT-INV-004-001-001

## ARCH-INV-005: Tax-year ledger

Separate `0_ksf_investment_tax_years` and `0_ksf_investment_tax_adjustments`
compute taxable income and estimated liability from book P&L plus
deductions/withdrawals/dividends. Does not distort book P&L unless a year-end
provision journal is explicitly posted.

**Code**: `src/.../Service/TaxEngineService.php`, DAOs
**Test**: UT-INV-005-001-001

## ARCH-INV-006: Security / asset tracking

`0_ksf_investment_securities` (asset class, identifier type, valuation method,
symbol/fund code), `0_ksf_investment_security_prices` (date, price, source),
`0_ksf_investment_holdings` (quantity, cost, market value), revaluation
journals against unrealized gain/loss GL sub-accounts. Precious metals priced
like daily spot rates; real estate uses appraisal/cost valuation.

**Code**: `src/.../Service/SecurityService.php`, `RevaluationService.php`
**Test**: UT-INV-006-001-001

## ARCH-INV-007: GL account setup

Admin mapping wizard maps plan type × role to existing FA GL accounts; activation
optionally seeds Canada defaults via NativeResponder `CREATE_GL_ACCOUNT`. Other
countries stubbed. Home country default Canada.

**Code**: `sql/install.sql`, `activate_extension()`, pages/setup
**Test**: UT-INV-002-001-001

## ARCH-INV-008: Scenario gating

Client/third-party scenario requires `ksf_FA_CRM`; checked at runtime via
`isset($Hooks['ksf_FA_CRM'])` / `get_company_extensions()`. Degrades to
household/internal-only when CRM inactive. No hard dependency on CRM classes.

**Code**: `hooks.php`, `src/.../Service/ScenarioService.php`
**Test**: UT-INV-010-001-001

## ARCH-INV-009: track_securities one-way flag

Per-plan `track_securities` flag. Once enabled it cannot be disabled (enforced
in service + UI). Applies to any asset class.

**Code**: `0_ksf_investment_plans.track_securities`, service guard
**Test**: UT-INV-011-001-001

## ARCH-INV-009: Beneficiary / death / authorization

Beneficiary records with `last_updated` datestamp. Death date locks/closes plan.
Third-party plans require authorization-form attachment.

**Code**: `0_ksf_investment_beneficiaries`, `0_ksf_investment_attachments`
**Test**: UT-INV-009-001-001
