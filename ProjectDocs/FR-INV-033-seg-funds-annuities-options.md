# Functional Requirement — FR-INV-033 Segregated Funds, Annuities, Options

**Related**: BR-INV-001, FR-INV-001

## Description
Segregated funds, annuities, and options are tracked with insurance
guarantees, payout schedules, strike prices, and intrinsic values.
Segregated funds track maturity guarantee %, death benefit guarantee %,
reset features. Annuities track payout schedule, life-contingent vs period
certain, commencement date. Options track strike price, expiry, underlying
symbol, intrinsic value.

## Acceptance Criteria
- `0_ksf_investment_segregated_funds` stores maturity guarantee %,
  death benefit guarantee %, reset feature, insurance company.
- `0_ksf_investment_annuities` stores annuity type, payout frequency,
  commencement date, period certain years.
- `0_ksf_investment_options` stores strike price, expiry date, underlying
  symbol, option type, position type.
- Segregated fund guaranteed maturity value is computed.
- Annuity annual payout is computed (monthly × 12).
- Option intrinsic value is computed.
- Hook capabilities `invest_seg_funds`, `invest_annuities`, `invest_options`
  expose search/create.

## Code File(s)
`sql/install.sql`
`src/FrontAccounting/Investments/DAO/SegregatedFundDAO.php`
`src/FrontAccounting/Investments/DAO/AnnuityDAO.php`
`src/FrontAccounting/Investments/DAO/OptionDAO.php`
`src/FrontAccounting/Investments/Service/SegregatedFundService.php`
`src/FrontAccounting/Investments/Service/AnnuityService.php`
`src/FrontAccounting/Investments/Service/OptionService.php`
`src/FrontAccounting/Investments/DTO/SegregatedFundDTO.php`
`src/FrontAccounting/Investments/DTO/AnnuityDTO.php`
`src/FrontAccounting/Investments/DTO/OptionDTO.php`
`src/FrontAccounting/Investments/Controller/SegregatedFundTabController.php`
`src/FrontAccounting/Investments/Controller/AnnuityTabController.php`
`src/FrontAccounting/Investments/Controller/OptionsTabController.php`

## Test
UT-INV-033-001-001

## @BABOK Related
FR-INV-033
