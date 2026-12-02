# Functional Requirement — FR-INV-023 Investment Data Integrity

**Related**: BR-INV-001, FR-INV-003, FR-INV-004, FR-INV-017, FR-INV-019, FR-INV-020, FR-INV-021

## Description
Every investment transaction posts a balanced double-entry to native FA `0_gl_trans`
(atomically, inside a FA transaction) and mirrors it in the module-owned
`0_ksf_investment_inv_trans` register. Because the two writes are separate
statements, a crash between them could leave them out of sync. This requirement
adds a validation/repair routine so the register can be reconciled against the
GL journal at any time.

## Acceptance Criteria
- `JournalPostingService::postJournal` wraps header + lines in a FA
  `begin_transaction()`/`commit_transaction()` (rollback via
  `cancel_transaction()` on failure), joining an existing transaction when one
  is already open.
- `InvestmentIntegrityService::validate()` checks every inv_trans row has a
  matching balanced gl_trans journal whose line total equals inv_trans.amount,
  and reports orphaned gl_trans journals (module memo prefix with no inv_trans
  row).
- `InvestmentIntegrityService::repair($repairMap)` creates missing inv_trans
  rows for orphaned journals when the caller supplies investment dimensions;
  unmapped orphans are reported, not silently dropped.
- Integrity tab (MANAGE security) runs validate and displays issues; repair
  form accepts a JSON repair map.
- Hook capability `invest_integrity` exposes validate/repair.
- No data is ever deleted by validation or repair; mismatches are reported with
  severity and suggested action.

## Code File(s)
`src/FrontAccounting/Investments/Service/JournalPostingService.php`
`src/FrontAccounting/Investments/Service/InvestmentIntegrityService.php`
`src/FrontAccounting/Investments/Controller/IntegrityTabController.php`
`src/FrontAccounting/Investments/App/InvestmentAppShell.php`
`hooks.php`

## Test
UT-INV-023-001-001

## @BABOK Related
FR-INV-023
