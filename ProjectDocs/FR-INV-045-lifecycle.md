# Functional Requirement — FR-INV-045 Module Lifecycle & Schema

**Related**: BR-INV-001, NFR-INV-003

## Description
The module installs its schema via `install.sql` with hardcoded `0_` prefix
(resolved to `TB_PREF` by `db_import()` at runtime). Uninstall drops tables
with DROPs commented out by default (deactivation is temporary; FA preserves
data). New tables added for ACB, GICs, bonds, real estate, precious metals,
segregated funds, annuities, options, HBP/LLP, death events.

## Acceptance Criteria
- `install.sql` creates all tables with hardcoded `0_` prefix.
- `uninstall.sql` has DROP TABLE statements commented out by default.
- `activate_extension()` imports `install.sql` via `update_databases()`.
- `deactivate_extension()` removes security section.
- All new tables (ACB, GICs, bonds, real estate, precious metals, segregated
  funds, annuities, options, HBP/LLP, death events) are created on install.

## Code File(s)
`sql/install.sql`
`sql/uninstall.sql`
`hooks.php`

## Test
UT-INV-045-001-001

## @BABOK Related
FR-INV-045
