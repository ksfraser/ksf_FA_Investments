# Functional Requirement — FR-INV-024 Beneficial Owner / Household Records

**Related**: BR-INV-001, FR-INV-013, FR-INV-013

## Description
A beneficial owner may hold multiple investment accounts (plans) of the same or
different types at different institutions. The module shall maintain owner /
household records that link plans to a CRM contact person (ksf_FA_CRM) when the
owner is a client, and to an FA debtor when the owner is an in-house account.

## Acceptance Criteria
- `0_ksf_investment_plan_owners` stores owner_id, crm_person_id, debtor_no,
  owner_name, email, phone, address, tax_province, date_of_birth,
  spouse_crm_person_id, household_id.
- `plans` and `beneficiaries` carry crm_person_id / contact_id links to CRM.
- Owners can be searched by CRM person id, debtor no, or household id.
- One owner may have multiple plans across plan types and institutions.

## Code File(s)
`sql/install.sql`
`src/FrontAccounting/Investments/DAO/OwnerDAO.php`
`src/FrontAccounting/Investments/Service/OwnerService.php`
`src/FrontAccounting/Investments/DTO/OwnerDTO.php`
`src/FrontAccounting/Investments/Controller/OwnersTabController.php`

## Test
UT-INV-024-001-001

## @BABOK Related
FR-INV-024
