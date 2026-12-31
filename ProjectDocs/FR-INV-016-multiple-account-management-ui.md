# Functional Requirement — FR-INV-016 Multiple Account Management per Beneficial Owner

**Related**: BR-INV-001, FR-INV-013, UC-INV-011

## Description
The module shall provide a UI to view and manage all investment accounts of a
beneficial owner, including multiple accounts of the same plan type (e.g. two
TFSAs at different institutions). For each account the user can view its GL
account code(s), plan type, open date, status, track_securities flag,
beneficiaries, successor holder, and linked GL mappings.

## Acceptance Criteria
- Plans tab lists all accounts for the selected beneficial owner / investor.
- Each plan row shows its registered GL account code(s) from GL mapping.
- User can drill into a plan to manage its beneficiaries and successor holder.
- No uniqueness constraint prevents multiple accounts of the same plan type per
  owner.

## Code File(s)
`src/FrontAccounting/Investments/Controller/PlansTabController.php`
`src/FrontAccounting/Investments/DAO/PlanDAO.php`
`src/FrontAccounting/Investments/DAO/GLMappingDAO.php`

## Test
UT-INV-016-001-001

## @BABOK Related
FR-INV-016
