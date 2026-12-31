# Functional Requirement — FR-INV-012 Country Default and Tax Rules

**Related**: BR-INV-001, ARCH-INV-007, UC-INV-002

## Description
Home country setting default Canada; other countries stubbed. Table maps
country + account type (registered / non-registered) to tax treatment rules.
Relevant for planning: RRSP vs RRIF pension income allowance at 65, LIRA/LRSP
partial cash-out rules by province, etc.

## Acceptance Criteria
- `0_ksf_investment_settings.home_country` default `CA`.
- `0_ksf_investment_country_rules` (country, account_type, tax_treatment_notes).
- Canada seeded; other countries stubbed with placeholder notes.

## Code File(s)
`src/FrontAccounting/Investments/Service/CountryService.php`
`sql/install.sql`

## Test
UT-INV-012-001-001

## @BABOK Related
FR-INV-012
