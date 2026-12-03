# Functional Requirement — FR-INV-039 Owner Wealth Aggregation

**Related**: BR-INV-001, FR-INV-029

## Description
Wealth is aggregated per beneficial owner (individual or household) across
all plans, holdings, income and fees. Total market value, cost basis,
unrealized gain/loss, registered vs non-registered, per-type breakdown
(TFSA/RRSP/RRIF/RESP/FHSA/LIRA/LRSP/RDSP/DPSP), and estimated tax are
computed.

## Acceptance Criteria
- Wealth summary computed per owner_id, crm_person_id, debtor_no, or
  household_id.
- Plan market value summed from holdings.
- Registered vs non-registered and per-type breakdowns computed from plan
  types.
- Estimated tax read from the tax-year ledger.
- Owners ranked by total market value.
- Hook capability `invest_wealth` exposes summary/list.

## Code File(s)
`src/FrontAccounting/Investments/Service/OwnerWealthService.php`
`src/FrontAccounting/Investments/DTO/WealthSummaryVO.php`
`src/FrontAccounting/Investments/Controller/WealthTabController.php`
`src/FrontAccounting/Investments/Controller/OwnersTabController.php`

## Test
UT-INV-039-001-001

## @BABOK Related
FR-INV-039
