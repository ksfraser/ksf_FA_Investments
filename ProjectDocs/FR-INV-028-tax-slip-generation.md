# Functional Requirement — FR-INV-028 Tax Slip Generation

**Related**: BR-INV-001, FR-INV-001

## Description
The module shall generate tax slip box data from transaction data:
- T4RSP (RRSP withdrawals), T4RIF (RRIF withdrawals), T4FHSA (FHSA
  withdrawals), T4A (RESP/RDSP/DPSP distributions), T5 (dividends/interest
  from non-registered accounts), NR4 (non-resident tax withheld).

Slip printing and CRA filing are out of scope; this requirement covers the box
data calculation from contribution, withdrawal, and income records.

## Acceptance Criteria
- Withdrawals grouped by plan and tax year produce the correct slip type.
- RRSP/FHSA deductible contributions produce a receipt box.
- Dividends/interest produce T5 boxes (sheltered plans produce NONE).
- Slip generation available per plan and per owner.

## Code File(s)
`src/FrontAccounting/Investments/Service/TaxSlipService.php`
`src/FrontAccounting/Investments/Controller/TaxSlipTabController.php`

## Test
UT-INV-028-001-001

## @BABOK Related
FR-INV-028
