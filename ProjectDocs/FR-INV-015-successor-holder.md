# Functional Requirement — FR-INV-015 Successor Holder (Spouse Inheritance, No Deemed Disposition)

**Related**: BR-INV-001, FR-INV-014, UC-INV-007

## Description
A successor holder (spouse/common-law partner for TFSA/RRSP/RRIF) steps into the
account on the holder's death. There is no deemed disposition, and the
successor's own contribution limits are unaffected. A plan may have at most one
successor holder. The `has_successor_holder` flag and successor holder name /
investor id are stored on the plan.

## Acceptance Criteria
- `0_ksf_investment_plans.has_successor_holder`, `successor_holder_name`,
  `successor_holder_investor_id` stored per plan.
- At most one `successor_holder` beneficiary per plan (enforced in service).
- On plan holder death, successor holder path does not post a deemed-disposition
  withdrawal; account continues under the successor.
- Removing the successor holder clears the plan's successor flag.

## Code File(s)
`sql/install.sql`
`src/FrontAccounting/Investments/Service/BeneficiaryService.php`
`src/FrontAccounting/Investments/DAO/PlanDAO.php`

## Test
UT-INV-015-001-001, UT-INV-015-001-002

## @BABOK Related
FR-INV-015
