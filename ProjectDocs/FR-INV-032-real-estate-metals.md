# Functional Requirement — FR-INV-032 Real Estate & Precious Metals

**Related**: BR-INV-001, FR-INV-001

## Description
Real estate (personal residence, vacation property, land) and precious metals
(gold, silver, platinum, palladium) are tracked with valuation, cost basis,
and unrealized gain/loss. Real estate tracks property tax, insurance, mortgage
balance. Precious metals track weight, purity, spot price, storage location.

## Acceptance Criteria
- `0_ksf_investment_real_estate` stores address, purchase price, appraised
  value, mortgage balance, property tax, insurance.
- `0_ksf_investment_precious_metals` stores weight, purity, purchase price,
  spot price, storage location.
- Equity (value minus mortgage) is computed for real estate.
- Market value is computed for precious metals (weight × purity × spot price).
- Hook capabilities `invest_real_estate` and `invest_precious_metals`
  expose search/create.

## Code File(s)
`sql/install.sql`
`src/FrontAccounting/Investments/DAO/RealEstateDAO.php`
`src/FrontAccounting/Investments/DAO/PreciousMetalDAO.php`
`src/FrontAccounting/Investments/Service/RealEstateService.php`
`src/FrontAccounting/Investments/Service/PreciousMetalsService.php`
`src/FrontAccounting/Investments/DTO/RealEstateDTO.php`
`src/FrontAccounting/Investments/DTO/PreciousMetalDTO.php`
`src/FrontAccounting/Investments/Controller/RealEstateTabController.php`
`src/FrontAccounting/Investments/Controller/PreciousMetalsTabController.php`

## Test
UT-INV-032-001-001

## @BABOK Related
FR-INV-032
