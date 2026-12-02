# Functional Requirement — FR-INV-010 Scenario Gating (CRM Optional)

**Related**: BR-INV-001, ARCH-INV-008, UC-INV-008

## Description
Client/third-party scenario requires `ksf_FA_CRM`; checked at runtime via
`isset($Hooks['ksf_FA_CRM'])` / `get_company_extensions()`. Degrades to
household/internal-only when CRM inactive. No hard dependency on CRM classes;
`class_exists()` guards used.

## Acceptance Criteria
- Runtime probe detects CRM active/inactive.
- Client scenario tabs hidden/disabled when CRM inactive.
- Household/internal scenario fully functional with optional debtor_no link.
- No fatal error when CRM classes absent.

## Code File(s)
`src/FrontAccounting/Investments/Service/ScenarioService.php`
`hooks.php`

## Test
UT-INV-010-001-001

## @BABOK Related
FR-INV-010
