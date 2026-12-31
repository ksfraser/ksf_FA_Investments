# Functional Requirement — FR-INV-017 Investment Purchase Screen

**Related**: BR-INV-001, FR-INV-003, FR-INV-006, UC-INV-003, UC-INV-005

## Description
An investment purchase screen records money moving into a registered account
and buying an asset within it. Flow:
1. Owner is pre-selected (household debtor / CRM contact / investor).
2. Select the account the investment is registered under (one of the owner's
   plans).
3. Select the asset type (stock, mutual_fund, etf, seg_fund, precious_metal,
   real_estate, cash) and the specific security / symbol.
4. Enter the purchase amount.
5. Select which account to transfer funds from (funding account GL).
6. System posts the contribution journal (Dr Investment Asset / Cr Funding
   Account) and creates/updates the holding.

## Acceptance Criteria
- Purchase screen shows owner, account registered under, asset type/security,
  amount, and funding account selector.
- Posts balanced contribution journal for the purchase amount.
- Creates or updates the plan holding (quantity, cost basis, market value).
- Funding account must have a GL mapping for the plan type role
  `funding_clearing` (or savings clearing).

## Code File(s)
`src/FrontAccounting/Investments/Controller/PurchaseTabController.php`
`src/FrontAccounting/Investments/Service/ContributionService.php`
`src/FrontAccounting/Investments/Service/SecurityService.php`
`src/FrontAccounting/Investments/DAO/GLMappingDAO.php`

## Test
UT-INV-017-001-001

## @BABOK Related
FR-INV-017
