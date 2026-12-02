# Functional Requirement — FR-INV-004 Withdrawal Posting

**Related**: BR-INV-001, ARCH-INV-004, UC-INV-004

## Description
A registered plan withdrawal posts two balanced journals.
Entry A (asset movement): Dr Savings (net) + Dr Income Tax Prepaid (asset)
/ Cr Investment Asset (gross).
Entry B (taxable income): Dr Withdrawal Offset (permanent equity) / Cr
Withdrawal Income (gross). Withdrawal Offset is permanent equity, not a clearing
account. Records gross withdrawal as income, keeps asset reduction separate,
avoids counting withdrawal as increased household wealth.

## Acceptance Criteria
- Entry A and Entry B both balanced and posted with same trans_no/date.
- Withdrawal row in `0_ksf_investment_withdrawals` (plan, date, gross,
  withholding, net, tax_year, minimum_required, gl_trans_id_a, gl_trans_id_b).
- `investment_withdrawn` event emitted after commit.
- RRIF minimum withdrawals recognized per plan type rules.

## Code File(s)
`src/FrontAccounting/Investments/Service/WithdrawalService.php`
`src/FrontAccounting/Investments/DAO/WithdrawalDAO.php`
`src/FrontAccounting/Investments/Service/JournalPostingService.php`

## Test
UT-INV-004-001-001, UT-INV-004-001-002

## @BABOK Related
FR-INV-004
