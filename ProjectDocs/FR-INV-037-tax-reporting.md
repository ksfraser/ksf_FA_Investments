# Functional Requirement — FR-INV-037 Canadian Tax Reporting

**Related**: BR-INV-001, FR-INV-028

## Description
Canadian tax reporting generates slip box data from transaction data:
T4RSP (RRSP withdrawals), T4RIF (RRIF withdrawals), T4FHSA (FHSA withdrawals),
T4A (RESP/RDSP/DPSP distributions), T5 (dividends/interest from non-registered
accounts), NR4 (non-resident tax withheld).

## Acceptance Criteria
- Withdrawals grouped by plan and tax year produce the correct slip type.
- RRSP/FHSA deductible contributions produce a receipt box.
- Dividends/interest produce T5 boxes (sheltered plans produce NONE).
- Slip generation available per plan and per owner.
- Hook capability `invest_taxslip` exposes generate.

## Code File(s)
`src/FrontAccounting/Investments/Service/TaxSlipService.php`
`src/FrontAccounting/Investments/Controller/TaxSlipTabController.php`

## Test
UT-INV-037-001-001

## @BABOK Related
FR-INV-037
