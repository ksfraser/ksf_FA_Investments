# Functional Requirement — FR-INV-030 Adjusted Cost Base Tracking

**Related**: BR-INV-001, FR-INV-001

## Description
Every investment transaction (buy/sell/transfer/reinvest/return of capital/deemed
disposition) is recorded in `0_ksf_investment_acb_transactions` with the adjusted
cost base per unit and total ACB after each transaction. Capital gains/losses are
computed on sale using the ACB per unit method. Superficial loss rules are
flagged when identical securities are repurchased within 30 days before or after
a loss sale.

## Acceptance Criteria
- `0_ksf_investment_acb_transactions` stores acb_per_unit_after,
  total_acb_after, capital_gain_loss, superficial_loss per transaction.
- ACB is recalculated correctly on buy/sell/reinvest/transfer transactions.
- Superficial loss is flagged when a loss sale is followed by a repurchase
  within 30 days.
- Hook capability `invest_acb` exposes search/create.
- ACB tab displays per-security ACB state.

## Code File(s)
`sql/install.sql`
`src/FrontAccounting/Investments/DAO/ACBTransactionDAO.php`
`src/FrontAccounting/Investments/Service/ACBService.php`
`src/FrontAccounting/Investments/DTO/ACBTransactionDTO.php`
`src/FrontAccounting/Investments/Controller/ACBTabController.php`

## Test
UT-INV-030-001-001

## @BABOK Related
FR-INV-030
