# Functional Requirement — FR-INV-038 ACB Capital Gains Reporting

**Related**: BR-INV-001, FR-INV-030

## Description
Capital gains/losses are computed on security disposition using the adjusted
cost base (ACB) per unit method. Superficial loss rules are applied when
identical securities are repurchased within 30 days before or after a loss
sale. Capital gains/losses are reported on Schedule 3 of the Canadian tax
return.

## Acceptance Criteria
- Capital gain/loss = proceeds - cost base of sold units (qty × ACB per unit).
- Superficial loss is flagged when identical security repurchased within
  30 days before/after loss sale.
- ACB per unit is tracked after every buy/sell/reinvest/ROC transaction.
- Hook capability `invest_acb` exposes search/create.
- ACB tab displays ACB state per security per plan.

## Code File(s)
`src/FrontAccounting/Investments/Service/ACBService.php`
`src/FrontAccounting/Investments/Controller/ACBTabController.php`

## Test
UT-INV-038-001-001

## @BABOK Related
FR-INV-038
