# Functional Requirement — FR-INV-001 Plan Type Registry

**Related**: BR-INV-001, UC-INV-002

## Description
The module shall maintain a registry of investment plan types with Canadian tax
treatment flags. Seeded types: RRSP, TFSA, RESP, RRIF, LIRA, LRSP, FHSA (alias
FHSP), RDSP (alias DRSP), DPSP. Admins may add future plan types. Each type may
be marked active/inactive (to accommodate potential RRSP+RRIF merger).

## Acceptance Criteria
- Plan type rows stored in `0_ksf_investment_plan_types`.
- Each type carries: code, name, alias, tax_deductible_contributions,
  taxable_withdrawals, tax_free_growth, locked_in, annual_contribution_limit,
  lifetime_limit, minimum_withdrawal_rule, withholding_on_withdrawal,
  pension_credit_eligible, reporting_slip_type, active flag.
- Seeded types include RRSP, TFSA, RESP, RRIF, LIRA, LRSP, FHSA (FHSP alias),
  RDSP (DRSP alias), DPSP.
- Admins can activate/inactivate a plan type; inactivating does not delete plans.

## Code File(s)
`src/FrontAccounting/Investments/DAO/PlanTypeDAO.php`
`src/FrontAccounting/Investments/Service/PlanTypeService.php`
`sql/install.sql`

## Test
UT-INV-001-001-001

## @BABOK Related
FR-INV-001
