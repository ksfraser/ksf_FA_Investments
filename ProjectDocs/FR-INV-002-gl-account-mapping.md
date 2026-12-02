# Functional Requirement — FR-INV-002 GL Account Creation and Mapping

**Related**: BR-INV-001, ARCH-INV-007, UC-INV-002

## Description
The module shall create/map GL accounts per plan type × role. Roles: investment
asset, unrealized gain, unrealized loss, dividend income, interest income,
contribution clearing, funding clearing, withdrawal clearing, income tax prepaid (asset),
withdrawal offset (equity), withdrawal income, income tax expense, tax payable.
Admin mapping wizard maps roles to existing FA GL accounts; activation may seed
Canada defaults via NativeResponder `CREATE_GL_ACCOUNT`. Other countries stubbed.
Home country default Canada.

## Acceptance Criteria
- `0_ksf_investment_gl_mapping` stores plan_type, role, gl_account_code.
- GL accounts created through NativeResponder `CREATE_GL_ACCOUNT` (never direct
  class instantiation).
- `home_country` setting default `CA`; other countries stubbed.
- Mapping required before a plan can post journals.

## Code File(s)
`src/FrontAccounting/Investments/DAO/GLMappingDAO.php`
`src/FrontAccounting/Investments/Service/GLMappingService.php`
`pages/setup.php`

## Test
UT-INV-002-001-001

## @BABOK Related
FR-INV-002
