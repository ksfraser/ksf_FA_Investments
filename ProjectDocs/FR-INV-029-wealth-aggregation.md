# Functional Requirement — FR-INV-029 Wealth Aggregation Per Owner

**Related**: BR-INV-001, FR-INV-013

## Description
The module shall aggregate wealth per beneficial owner (individual or
household) across all plans, holdings, income and fees: total market value,
cost basis, unrealized gain/loss, registered vs non-registered, per-type
breakdown (TFSA/RRSP/RRIF/RESP/FHSA/LIRA/LRSP/RDSP/DPSP), and estimated tax.

## Acceptance Criteria
- Wealth summary computed per owner_id, crm_person_id, debtor_no, or
  household_id.
- Plan market value summed from holdings.
- Registered vs non-registered and per-type breakdowns computed from plan
  types.
- Estimated tax read from the tax-year ledger.
- Owners ranked by total market value.

## Code File(s)
`src/FrontAccounting/Investments/Service/OwnerWealthService.php`
`src/FrontAccounting/Investments/DTO/WealthSummaryVO.php`
`src/FrontAccounting/Investments/Controller/WealthTabController.php`
`src/FrontAccounting/Investments/Controller/OwnersTabController.php`

## Test
UT-INV-029-001-001

## @BABOK Related
FR-INV-029
