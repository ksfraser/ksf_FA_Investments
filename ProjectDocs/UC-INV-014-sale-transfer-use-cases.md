# Use Case — UC-INV-014 Sell an asset within a registered account

**Trigger**: User sells a security held in an investment plan.
**Primary Actor**: Investor / Advisor.
**Main Flow**:
1. Select owner (pre-selected).
2. Select the account the investment is registered under (must hold the security).
3. Select security/symbol and quantity to sell.
4. System computes proceeds and realized gain/loss vs cost basis.
5. System posts sale journal (Dr Funding / Cr Investment Asset) and, for
   taxable registered plans, records taxable withdrawal income.
6. Holding quantity reduced; proceeds credited to funding account.
**Postconditions**: Sale journal posted; holding reduced; gain/loss realized.
**Related FRs**: FR-INV-019

## UC-INV-015 Transfer an asset between accounts

**Trigger**: User moves a security holding from one account to another.
**Primary Actor**: Investor / Advisor.
**Main Flow**:
1. Select source account (holds the security) and destination account.
2. Select security/symbol and quantity to transfer.
3. System validates source quantity sufficient.
4. For same-type registered transfers, no taxable event posted.
5. System posts source and destination journals; moves holding quantity/cost basis.
**Postconditions**: Source holding reduced; destination holding increased;
journals balanced; no deemed disposition for same-type transfers.
**Related FRs**: FR-INV-020
