# Functional Requirement — FR-INV-036 Death Events / Estate Processing

**Related**: BR-INV-001, FR-INV-001

## Description
Death events are tracked with deemed disposition at death, spousal rollover,
beneficiary payout processing, and estate inclusion. On death, all capital
property is deemed disposed at FMV. If rolling to a spouse, the ACB carries
over with no immediate tax. Otherwise, the full capital gain is included in
the deceased's final tax return.

## Acceptance Criteria
- `0_ksf_investment_death_events` stores date of death, deemed disposition
  amount, capital gain on death, spousal rollover flag, spouse CRM person id,
  beneficiary payout amount, estate inclusion amount, taxes withheld.
- Spousal rollover defers tax - ACB carries over to spouse.
- Without spousal rollover, full deemed disposition gain is taxable.
- Hook capability `invest_death_events` exposes search/create.
- Death event tab displays death events with tax impact.

## Code File(s)
`sql/install.sql`
`src/FrontAccounting/Investments/DAO/DeathEventDAO.php`
`src/FrontAccounting/Investments/Service/CanadianTaxService.php`
`src/FrontAccounting/Investments/DTO/DeathEventDTO.php`
`src/FrontAccounting/Investments/Controller/DeathEventTabController.php`

## Test
UT-INV-036-001-001

## @BABOK Related
FR-INV-036
