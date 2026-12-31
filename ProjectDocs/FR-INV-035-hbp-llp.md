# Functional Requirement — FR-INV-035 HBP/LLP Tracking

**Related**: BR-INV-001, FR-INV-001

## Description
Home Buyers' Plan (HBP) and Lifelong Learning Plan (LLP) withdrawals from RRSPs
are tracked with repayment schedules. HBP allows up to $35,000 withdrawal over
15 years; LLP allows up to $20,000 over 10 years. Missed repayments are
included in income for the tax year.

## Acceptance Criteria
- `0_ksf_investment_hbp_llp` stores program type, withdrawal amount, total
  eligible amount, repayment start year, repayment period years, annual
  repayment amount, amount repaid, amount outstanding, next repayment due.
- Repayment schedule is computed (HBP: 15 years, LLP: 10 years).
- Outstanding balance is tracked per plan/owner.
- Hook capability `invest_hbp_llp` exposes search/create.
- HBP/LLP tab displays outstanding balances and next repayment due dates.

## Code File(s)
`sql/install.sql`
`src/FrontAccounting/Investments/DAO/HBPLLPTransactionDAO.php`
`src/FrontAccounting/Investments/Service/CanadianTaxService.php`
`src/FrontAccounting/Investments/DTO/HBPLLPTransactionDTO.php`
`src/FrontAccounting/Investments/Controller/HBPLLPTabController.php`

## Test
UT-INV-035-001-001

## @BABOK Related
FR-INV-035
