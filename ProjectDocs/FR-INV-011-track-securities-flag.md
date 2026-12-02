# Functional Requirement — FR-INV-011 track_securities One-Way Flag

**Related**: BR-INV-001, ARCH-INV-009, UC-INV-005

## Description
Per-plan `track_securities` flag. Once enabled it cannot be disabled (enforced
in service and UI). Applies to any asset class (stocks, funds, real estate,
precious metals, etc.).

## Acceptance Criteria
- `plans.track_securities` boolean.
- Service rejects attempts to set `track_securities = 0` when already `1`.
- UI disables clearing the flag once set.

## Code File(s)
`src/FrontAccounting/Investments/Service/PlanService.php`
`0_ksf_investment_plans`

## Test
UT-INV-011-001-001

## @BABOK Related
FR-INV-011
