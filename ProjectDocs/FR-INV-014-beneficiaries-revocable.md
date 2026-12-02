# Functional Requirement — FR-INV-014 Beneficiaries per Account (Revocable/Irrevocable)

**Related**: BR-INV-001, ARCH-INV-009, UC-INV-007

## Description
Each plan account may have multiple beneficiaries. Each beneficiary carries a
`beneficiary_type` (`beneficiary` | `successor_holder`), a `share`, a
`relationship`, and a `revocable` flag (revocable = designation can be changed;
irrevocable/non-revocable = cannot be changed without consent). Beneficiaries
receive a payout on death (deemed disposition applies unless successor holder).

## Acceptance Criteria
- `0_ksf_investment_beneficiaries` linked to `plan_id`.
- `beneficiary_type`, `share`, `relationship`, `revocable` stored per row.
- UI/service allows adding/editing/deleting beneficiaries per account.
- Revocable flag enforced; irrevocable designations flagged as non-changeable.

## Code File(s)
`sql/install.sql`
`src/FrontAccounting/Investments/DAO/BeneficiaryDAO.php`
`src/FrontAccounting/Investments/Service/BeneficiaryService.php`
`src/FrontAccounting/Investments/DTO/BeneficiaryDTO.php`

## Test
UT-INV-014-001-001, UT-INV-014-001-002

## @BABOK Related
FR-INV-014
