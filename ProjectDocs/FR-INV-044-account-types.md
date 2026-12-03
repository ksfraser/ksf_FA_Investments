# Functional Requirement — FR-INV-044 Account Types Classification

**Related**: BR-INV-001, FR-INV-001

## Description
Account types (RRSP, TFSA, RESP, RRIF, LIRA, LRSP, FHSA/FHSP, RDSP/DRSP,
DPSP) are maintained in a data-driven registry with Canadian tax treatment
flags. Each type carries tax_deductible_contributions, taxable_withdrawals,
tax_free_growth, locked_in, annual_contribution_limit, lifetime_limit,
minimum_withdrawal_rule, withholding_on_withdrawal,
pension_credit_eligible, reporting_slip_type, active flag.

## Acceptance Criteria
- `0_ksf_investment_plan_types` stores plan type metadata.
- Seeded types include RRSP, TFSA, RESP, RRIF, LIRA, LRSP, FHSA (alias FHSP),
  RDSP (alias DRSP), DPSP.
- Admins can activate/inactivate plan types; inactivating does not delete plans.
- Hook capability `invest_plans` exposes search/create/update/delete.

## Code File(s)
`sql/install.sql`
`src/FrontAccounting/Investments/DAO/PlanTypeDAO.php` (core)
`src/FrontAccounting/Investments/Service/PlanTypeService.php` (core)

## Test
UT-INV-044-001-001

## @BABOK Related
FR-INV-044
