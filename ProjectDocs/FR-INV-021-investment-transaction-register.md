# Functional Requirement — FR-INV-021 Investment Transaction Register (inv_trans)

**Related**: BR-INV-001, FR-INV-003, FR-INV-004, FR-INV-017, FR-INV-019, FR-INV-020

## Description
Every investment transaction (purchase, sale, transfer, dividend, split,
reverse-split, cancel, revaluation) is recorded in the module-owned
`0_ksf_investment_inv_trans` register, linked to the balanced double-entry
posted to native FA `0_gl_trans` via `gl_trans_type`/`gl_trans_no`. The
balanced accounting entry lives in FA (audit trail, Refs, journal header); the
investment-specific dimensions (symbol, quantity, price, sub_type) live in the
module-owned table so it can be cleanly backed up or deleted on
deactivation/uninstall.

## Acceptance Criteria
- `0_ksf_investment_inv_trans` stores inv_trans_id, plan_id, security_id,
  symbol, sub_type, quantity, price, amount, gl_trans_type, gl_trans_no,
  trans_date, memo.
- Each purchase/sale/transfer creates an inv_trans row linked to its gl_trans
  counter.
- sub_type values: purchase, sale, transfer_out, transfer_in, dividend,
  split, reverse_split, cancel, revaluation.
- Hook capability `invest_inv_trans` exposes search/create.

## Code File(s)
`sql/install.sql`, `sql/uninstall.sql`
`src/FrontAccounting/Investments/DAO/InvTransDAO.php`
`src/FrontAccounting/Investments/Service/InvTransService.php`
`src/FrontAccounting/Investments/DTO/InvTransDTO.php`
`src/FrontAccounting/Investments/Service/PurchaseService.php`
`src/FrontAccounting/Investments/Service/SaleService.php`
`src/FrontAccounting/Investments/Service/TransferService.php`

## Test
UT-INV-021-001-001

## @BABOK Related
FR-INV-021
