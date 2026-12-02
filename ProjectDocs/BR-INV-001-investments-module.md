# Business Requirement — ksf_FA_Investments

**Module Code**: INV (Investments)
**Version**: 2.4.3-1
**FA Version**: 2.4.x
**PHP**: >=7.3
**Numbering Scheme**: BR-* (Business Requirement), FR-* (Functional Requirement),
ARCH-* (Architecture), UC-* (Use Case), UT-* (Unit Test), UAT-* (User Acceptance Test).
All IDs module-prefixed with `INV-`.

---

## 1. Business Context

### 1.1 Problem Statement

FrontAccounting has no native capability to track household or client investment
accounts (RRSP, TFSA, RESP, RRIF, LIRA, LRSP, FHSA/FHSP, RDSP/DRSP, DPSP) or to
model how contributions and withdrawals from registered accounts adjust taxable
net income and tax liability. A wealth module is needed that can:

- Create and map GL accounts per registered plan type.
- Track contributions as asset transfers (not expenses) and compute tax deductions separately.
- Track withdrawals as balanced journals with taxable-income recognition.
- Optionally track securities within accounts (stocks, mutual funds, ETFs,
  segregated funds, precious metals, real estate, gems, art, minerals) using a
  daily price / revaluation model.
- Serve three scenarios: household/internal (full GL), third-party client
  (no GL, via ksf_FA_CRM household, optional debtor link), and brokerage
  (client tracking, fees/AR only).

### 1.2 Business Objectives

| ID | Objective | Priority | Status |
|----|-----------|----------|--------|
| BO-INV-001 | Support Canadian registered plan types with per-type tax rules | Must | Planned |
| BO-INV-002 | Create/map GL accounts per plan type and role | Must | Planned |
| BO-INV-003 | Post balanced contribution/withdrawal journals per stated double-entry model | Must | Planned |
| BO-INV-004 | Maintain tax-year ledger for deduction room, taxable income, estimated tax | Must | Planned |
| BO-INV-005 | Optional security tracking with daily revaluation and unrealized gain/loss | Should | Planned |
| BO-INV-006 | Degradable client scenario when ksf_FA_CRM is inactive | Must | Planned |
| BO-INV-007 | track_securities flag, once enabled cannot be disabled | Must | Planned |

### 1.3 Stakeholders

| Role | Interest | Engagement |
|------|----------|------------|
| Household investor | Track own registered/non-registered investments and tax impact | Active |
| Financial advisor | Track client accounts, beneficiaries, authorizations, deaths | Consulted |
| Brokerage / insurer | Track client money, fees, AR, household groupings | Consulted |
| FA Administrator | Configure GL mapping, country defaults, plan types | Active |
| Developer (ksf) | Implement and maintain module | Responsible |

---

## 2. Scope

### 2.1 In Scope

- Plan type registry (RRSP, TFSA, RESP, RRIF, LIRA, LRSP, FHSA/FHSP,
  RDSP/DRSP, DPSP) with tax flags and active/inactive.
- GL account mapping per plan type × role (asset, unrealized gain/loss,
  dividend/interest income, contribution/withdrawal clearing, tax prepaid,
  withdrawal offset equity, withdrawal income, tax expense/payable).
- Contribution posting (Dr Investment Asset / Cr Savings).
- Withdrawal posting (Entry A asset movement + Entry B taxable-income recognition).
- Tax-year ledger: deduction room, taxable withdrawals, grossed-up dividends,
  capital gains, estimated tax liability.
- Security/asset registry with asset class, identifier type, valuation method,
  daily price table, holdings, revaluation journals.
- Three scenarios: household/internal, third-party client (CRM-dependent,
  graceful degradation), brokerage.
- Beneficiary records with last-updated datestamp; death date locks/closes plan.
- Authorization-form attachment required for third-party plans.
- Hook responders (4-method discovery contract) + index.php front controller.

### 2.2 Out of Scope

- Full Canadian income tax return preparation (estimates only).
- Seg fund insurance guarantees (maturity/death benefit) — phase 2.
- Automated brokerage execution / trade routing.
- FA currency subsystem pollution (securities use own price table, not 0_currencies).

---

## 3. Functional Requirements Summary

FR-INV-001: Plan type registry
FR-INV-002: GL account creation/mapping
FR-INV-003: Contribution posting
FR-INV-004: Withdrawal posting
FR-INV-005: Tax-year ledger
FR-INV-006: Security/asset tracking and revaluation
FR-INV-007: Hook responders (discovery + capability dispatch)
FR-INV-008: index.php front controller + controller-backed tabs
FR-INV-009: Beneficiary/death/authorization handling
FR-INV-010: Scenario gating (CRM optional, graceful degradation)
FR-INV-011: track_securities one-way flag
FR-INV-012: Country default (Canada) + stub for other countries

---

## 4. Non-Functional Requirements Summary

NFR-INV-001: PHP 7.3 compatible
NFR-INV-002: FA 2.4.x integration
NFR-INV-003: TB_PREF convention, hardcoded 0_ in SQL
NFR-INV-004: Native FA db_* calls at runtime; PDO only in core/tests
NFR-INV-005: Hook boundary via NativeResponder, no direct class instantiation
NFR-INV-006: Core/wrapper split (ksf_investment + ksf_FA_Investments)
NFR-INV-007: @BABOK traceability on all code/tests
NFR-INV-008: 100% unit test coverage target
