# Functional Requirement — FR-INV-018 Allow Negative Balance Flag

**Related**: BR-INV-001, FR-INV-003

## Description
Plans carry an `allow_negative_balance` flag (default false). When false, the
module rejects postings that would drive the plan's cash/funding balance below
zero. When true, transaction ordering can be ignored because the plan is
permitted to go negative (e.g. margin or pending-settlement accounts).

## Acceptance Criteria
- `plans.allow_negative_balance` boolean, default false.
- Contribution/purchase posting checks funding balance when flag is false and
  rejects insufficient funds.
- UI checkbox defaults to unchecked (false).

## Code File(s)
`src/FrontAccounting/Investments/DAO/PlanDAO.php`
`src/FrontAccounting/Investments/Service/PlanService.php`
`src/FrontAccounting/Investments/Service/ContributionService.php`

## Test
UT-INV-018-001-001

## @BABOK Related
FR-INV-018
