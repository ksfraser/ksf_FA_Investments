# Functional Requirement — FR-INV-013 Multiple Accounts per Beneficial Owner

**Related**: BR-INV-001, UC-INV-002

## Description
A beneficial owner may hold multiple accounts of the same plan type (e.g. a TFSA
at several financial institutions). Each account is a separate plan row with its
own plan_type, account_number, beneficiaries, and successor holder. The module
shall not enforce uniqueness of (beneficial_owner, plan_type).

## Acceptance Criteria
- `0_ksf_investment_plans` stores one row per account, not per person per type.
- Multiple plans may share the same `plan_type` and `beneficial_owner_name` /
  `investor_id`.
- Each plan row independently tracks `track_securities`, `death_date`,
  beneficiaries, and successor holder.

## Code File(s)
`sql/install.sql`
`src/FrontAccounting/Investments/DAO/PlanDAO.php`
`src/FrontAccounting/Investments/Service/PlanService.php`

## Test
UT-INV-013-001-001

## @BABOK Related
FR-INV-013
