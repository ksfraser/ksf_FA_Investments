# Functional Requirement — FR-INV-020 Asset Transfer Between Accounts

**Related**: BR-INV-001, FR-INV-003, FR-INV-006, UC-INV-015

## Description
An in-kind asset transfer moves a security holding from one investment account to
another (e.g. transferring shares from one TFSA to another TFSA at a different
institution, or RRSP to RRIF).
1. Select source account and destination account (both belonging to the same
   beneficial owner, or a spouse for registered transfers).
2. Select the security/symbol and quantity to transfer.
3. System validates the source holding has sufficient quantity.
4. For same-type registered account transfers (e.g. TFSA→TFSA, RRSP→RRSP),
   no taxable event and no deemed disposition.
5. System posts source journal: Dr Funding/Transfer Clearing / Cr Investment Asset.
6. System posts destination journal: Dr Investment Asset / Cr Funding/Transfer
   Clearing.
7. Moves holding quantity and cost basis from source to destination.

## Acceptance Criteria
- Transfer screen lists source and destination accounts owned by the beneficial
  owner.
- Validates sufficient quantity in source holding before transferring.
- Same-type registered transfers produce no taxable event.
- Moves holding quantity and average cost basis from source to destination.
- Cross-type transfers flagged as potentially taxable (deemed disposition).

## Code File(s)
`src/FrontAccounting/Investments/Controller/TransferTabController.php`
`src/FrontAccounting/Investments/Service/TransferService.php`
`src/FrontAccounting/Investments/DTO/TransferDTO.php`

## Test
UT-INV-020-001-001

## @BABOK Related
FR-INV-020
