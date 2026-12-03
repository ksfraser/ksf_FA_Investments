# Functional Requirement — FR-INV-041 Fee Tracking

**Related**: BR-INV-001, FR-INV-026

## Description
Fees charged on investment accounts (management, trailer, advisory,
transaction, administration, transfer out, dormancy) are tracked with GL
postings. Non-registered account fees may be tax-deductible; registered
account fees are not. Fee tax withholding is tracked separately.

## Acceptance Criteria
- `0_ksf_investment_fees` stores plan_id, security_id, sub_type, fee_amount,
  tax_amount, net_amount, tax_deductible, tax_year, gl_trans_id, fee_date,
  billing_period_start, billing_period_end.
- Fee posts balanced journal: Dr Fee Expense / Cr Fee Payable (plus tax
  prepaid if tax withheld).
- Fees are searchable by plan, sub_type, and tax year.
- Hook capability `invest_fees` exposes search/create/delete.

## Code File(s)
`sql/install.sql`
`src/FrontAccounting/Investments/DAO/FeeDAO.php`
`src/FrontAccounting/Investments/Service/FeeService.php`
`src/FrontAccounting/Investments/DTO/FeeDTO.php`
`src/FrontAccounting/Investments/Controller/FeesTabController.php`

## Test
UT-INV-041-001-001

## @BABOK Related
FR-INV-041
