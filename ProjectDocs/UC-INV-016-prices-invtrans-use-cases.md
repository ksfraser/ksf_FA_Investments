# Use Case — UC-INV-016 Review and manage security prices

**Trigger**: User wants to see current or historical prices for investments.
**Primary Actor**: Investor / Advisor.
**Main Flow**:
1. Open Prices tab.
2. Select radio: "Latest price per symbol" or "Last N prices".
3. Optionally filter by symbol/asset class via DDL.
4. System displays the matching price rows.
5. User adds/edits a price in the entry form below (symbol, date, price,
   source) or clicks Refresh to pull from an external source.
**Postconditions**: Prices reviewed and/or updated.
**Related FRs**: FR-INV-022

# Use Case — UC-INV-017 Review investment transaction register

**Trigger**: User wants an audit trail of all investment transactions.
**Primary Actor**: Investor / Advisor.
**Main Flow**:
1. Open Inv Trans tab (via hook/invest_inv_trans or Prices-related view).
2. Filter by plan, security, symbol, or sub_type (purchase/sale/transfer/
   dividend/split/reverse-split/cancel/revaluation).
3. System displays transaction rows linked to their FA GL journal entries.
**Postconditions**: Transaction register reviewed.
**Related FRs**: FR-INV-021
