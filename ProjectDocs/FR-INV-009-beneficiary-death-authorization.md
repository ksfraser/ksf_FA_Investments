# Functional Requirement — FR-INV-009 Beneficiary, Death, Authorization

**Related**: BR-INV-001, ARCH-INV-009, UC-INV-007

## Description
Beneficiary records with `last_updated` datestamp. Death date locks/closes a
plan (no new contributions/withdrawals). Third-party plans require an
authorization-form attachment. Applies to client/third-party scenario.

## Acceptance Criteria
- `0_ksf_investment_beneficiaries` (plan, beneficiary, relationship, share,
  last_updated).
- `plans.death_date`; when set, plan status locked/closed.
- `0_ksf_investment_attachments` (plan, document reference, uploaded_at).
- Third-party plan creation requires at least one attachment.

## Code File(s)
`src/FrontAccounting/Investments/DAO/BeneficiaryDAO.php`
`src/FrontAccounting/Investments/DAO/AttachmentDAO.php`
`src/FrontAccounting/Investments/Service/PlanService.php`

## Test
UT-INV-009-001-001

## @BABOK Related
FR-INV-009
