# Use Case — UC-INV-012 Purchase an asset within a registered account

**Trigger**: User buys a security within an investment plan.
**Primary Actor**: Investor / Advisor.
**Main Flow**:
1. Select owner (pre-selected from household/debtor/CRM context).
2. Select the account the investment is registered under (owner's plan).
3. Select asset type and security/symbol.
4. Enter purchase amount.
5. Select funding account to transfer money from.
6. Optionally check "Allow negative balance" (default false).
7. System posts contribution journal and creates/updates holding.
**Postconditions**: Journal posted; holding created/updated; optional negative
balance allowed.
**Related FRs**: FR-INV-017, FR-INV-018

## UC-INV-013 Manage multiple accounts per beneficial owner

**Trigger**: User reviews all investment accounts of a person.
**Primary Actor**: Investor / Advisor.
**Main Flow**:
1. Open Plans tab filtered by beneficial owner.
2. View all accounts (including duplicates of same plan type).
3. For each account view GL codes, status, beneficiaries, successor holder.
**Postconditions**: Complete view of owner's investment accounts.
**Related FRs**: FR-INV-013, FR-INV-016
