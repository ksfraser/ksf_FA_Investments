# Functional Requirement — FR-INV-043 Investment Data Integrity

**Related**: BR-INV-001, FR-INV-023

## Description
Every investment transaction posts a balanced double-entry to native FA
`0_gl_trans` (atomically, inside a FA transaction) and mirrors it in the
module-owned `0_ksf_investment_inv_trans` register. A validation/repair
routine cross-checks the two so they stay in sync even if a post crashes
between the balanced journal write and the inv_trans insert.

## Acceptance Criteria
- `JournalPostingService::postJournal` wraps header + lines in FA
  `begin_transaction()`/`commit_transaction()` (rollback via
  `cancel_transaction()` on failure).
- `InvestmentIntegrityService::validate()` checks every inv_trans row has a
  matching balanced gl_trans journal whose line total equals inv_trans.amount,
  and reports orphaned gl_trans journals.
- `InvestmentIntegrityService::repair()` creates missing inv_trans rows for
  orphaned journals when the caller supplies investment dimensions; unmapped
  orphans are reported, not silently dropped.
- Nothing is ever deleted by validation or repair.
- Hook capability `invest_integrity` exposes validate/repair.
- Integrity tab (MANAGE) runs validate and displays issues.

## Code File(s)
`src/FrontAccounting/Investments/Service/JournalPostingService.php`
`src/FrontAccounting/Investments/Service/InvestmentIntegrityService.php`
`src/FrontAccounting/Investments/Controller/IntegrityTabController.php`
`hooks.php`

## Test
UT-INV-043-001-001

## @BABOK Related
FR-INV-043
