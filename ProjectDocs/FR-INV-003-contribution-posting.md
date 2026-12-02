# Functional Requirement — FR-INV-003 Contribution Posting

**Related**: BR-INV-001, ARCH-INV-004, UC-INV-003

## Description
A registered plan contribution is an asset transfer, not an expense. Post:
Dr Investment Asset / Cr Savings. Record the contribution separately in the
tax-year ledger (deductible amount, contribution room used, receipt number, tax
year). The tax deduction is handled when calculating income tax, not as a P&L
expense.

## Acceptance Criteria
- Balanced journal posted for contribution amount.
- Contribution row in `0_ksf_investment_contributions` (plan, date, gross,
  deductible, room_used, receipt_no, tax_year, gl_trans_id).
- `investment_contributed` event emitted after commit.
- Contribution does not reduce book gross income; reduces taxable income only in
  tax ledger.

## Code File(s)
`src/FrontAccounting/Investments/Service/ContributionService.php`
`src/FrontAccounting/Investments/DAO/ContributionDAO.php`
`src/FrontAccounting/Investments/Service/JournalPostingService.php`

## Test
UT-INV-003-001-001, UT-INV-003-001-002

## @BABOK Related
FR-INV-003
