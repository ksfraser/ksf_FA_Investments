# Functional Requirement — FR-INV-019 Investment Sale

**Related**: BR-INV-001, FR-INV-003, FR-INV-004, FR-INV-006, UC-INV-014

## Description
An investment sale records money moving *out* of a registered account by selling
an asset held within it.
1. Select owner (pre-selected).
2. Select the account the investment is registered under (one of the owner's plans
   that holds the security).
3. Select the security/symbol and quantity to sell.
4. System computes sale proceeds (quantity × price) and realizes capital gain/loss
   against the holding's cost basis (FIFO average).
5. System posts the sale journal: Dr Funding Account (proceeds) / Cr Investment
   Asset (proceeds).
6. For registered taxable plans (RRSP/RRIF/LIRA/LRSP), the full gross proceeds are
   recognized as taxable withdrawal income (Entry B per FR-INV-004).
7. Reduces the holding quantity; if quantity reaches zero, holding is closed.

## Acceptance Criteria
- Sale screen lists the owner's plans that hold the selected security.
- Posts balanced sale journal and records a withdrawal for taxable plans.
- Realized gain/loss computed as proceeds − cost basis of sold units.
- Holding quantity reduced; insufficient quantity rejected.

## Code File(s)
`src/FrontAccounting/Investments/Controller/SaleTabController.php`
`src/FrontAccounting/Investments/Service/SaleService.php`
`src/FrontAccounting/Investments/DTO/SaleDTO.php`

## Test
UT-INV-019-001-001

## @BABOK Related
FR-INV-019
