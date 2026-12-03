# Functional Requirement — FR-INV-031 Fixed Income (GICs/T-Bills/GIAs/Bonds)

**Related**: BR-INV-001, FR-INV-001

## Description
Fixed income investments (GICs, T-Bills, GIAs, bonds) are tracked with
accrued interest, maturity dates, coupon rates, credit ratings, and
yield-to-maturity calculations. GICs support compounding frequency and early
withdrawal penalties. Bonds track coupon rate, face value, yield-to-maturity,
credit rating, and Macaulay duration.

## Acceptance Criteria
- `0_ksf_investment_guaranteed_investments` stores principal, interest rate,
  compounding frequency, term, maturity date, early withdrawal penalty.
- `0_ksf_investment_bonds` stores issuer, coupon rate, maturity date,
  yield-to-maturity, credit rating, face value.
- Accrued interest is calculated for GICs based on compounding frequency.
- Yield-to-maturity is calculated for bonds.
- Hook capabilities `invest_gi` and `invest_bonds` expose search/create.
- Fixed Income tab displays GIC accruals and bond yields.

## Code File(s)
`sql/install.sql`
`src/FrontAccounting/Investments/DAO/GuaranteedInvestmentDAO.php`
`src/FrontAccounting/Investments/DAO/BondDAO.php`
`src/FrontAccounting/Investments/Service/FixedIncomeService.php`
`src/FrontAccounting/Investments/DTO/GuaranteedInvestmentDTO.php`
`src/FrontAccounting/Investments/DTO/BondDTO.php`
`src/FrontAccounting/Investments/Controller/FixedIncomeTabController.php`
`src/FrontAccounting/Investments/Controller/BondTabController.php`

## Test
UT-INV-031-001-001

## @BABOK Related
FR-INV-031
