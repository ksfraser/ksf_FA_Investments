# Functional Requirement — FR-INV-042 Plan Rule Enforcement

**Related**: BR-INV-001, FR-INV-027

## Description
Registered plan rules are enforced:
- RRIF minimum withdrawals (CRA age-based factor applied to plan market value).
- RRSP/FHSA contribution room used vs annual and lifetime limits.
- Locked-in account (LIRA/LRSP) withdrawal restrictions.

Violations are returned as warnings/errors; hard blocking is left to the
caller/UI.

## Acceptance Criteria
- RRIF minimum computed as plan market value × CRA age factor.
- Warning when year-to-date withdrawals are below the RRIF minimum.
- Error when annual/lifetime contribution limits are exceeded.
- Warning when a locked-in plan has withdrawals.
- Rule evaluation available per plan and per owner.
- Hook capability `invest_rules` exposes evaluate.

## Code File(s)
`src/FrontAccounting/Investments/Service/PlanRuleEnforcementService.php`
`src/FrontAccounting/Investments/Controller/RulesTabController.php`

## Test
UT-INV-042-001-001

## @BABOK Related
FR-INV-042
