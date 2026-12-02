# Use Case — ksf_FA_Investments

**Module Code**: INV
**Related**: BR-INV-001, ARCH-INV-001..009

---

## UC-INV-001: Discover module capabilities

**Trigger**: External module or admin queries `getModuleConstants` /
`getModuleCapabilities` / `hasCapability` / `respondToCapabilityRequest`.
**Primary Actor**: Source module / Administrator.
**Main Flow**:
1. Caller invokes hook `invest:capabilities` on `ksf_FA_Investments`.
2. Hook returns registered capabilities and methods.
3. Caller dispatches `invest:<action>` requests.
**Postconditions**: Capabilities discovered; downstream calls routed correctly.
**Related FRs**: FR-INV-007

## UC-INV-002: Create / register a plan

**Trigger**: User opens Plans tab and creates a new investment plan.
**Primary Actor**: Investor / Advisor.
**Main Flow**:
1. Select plan type (RRSP, TFSA, RESP, RRIF, LIRA, LRSP, FHSA, RDSP, DPSP).
2. Link investor (internal debtor / CRM contact / optional debtor_no).
3. Set `track_securities` flag (one-way once enabled).
4. Map GL accounts per plan type × role (or accept seeded Canada defaults).
5. Save plan; record open date, status active.
**Postconditions**: Plan row + GL mapping rows created.
**Related FRs**: FR-INV-001, FR-INV-002, FR-INV-011

## UC-INV-003: Make a registered plan contribution

**Trigger**: User records an RRSP/FHSA/RDSP contribution.
**Primary Actor**: Investor / Advisor.
**Main Flow**:
1. Select plan, date, gross amount.
2. System posts Entry: Dr Investment Asset / Cr Savings (asset transfer, not expense).
3. System records contribution in tax-year ledger (deductible amount, room used,
   receipt number, tax year).
4. System emits `investment_contributed` event.
**Postconditions**: GL journal balanced; tax-year deduction room updated;
taxable income impact computed.
**Related FRs**: FR-INV-003, FR-INV-005

## UC-INV-004: Make a registered plan withdrawal

**Trigger**: User records an RRSP/RRIF/LIRA/LRSP withdrawal.
**Primary Actor**: Investor / Advisor.
**Main Flow**:
1. Select plan, date, gross amount, withholding amount.
2. System posts Entry A: Dr Savings (net) + Dr Income Tax Prepaid / Cr Investment Asset (gross).
3. System posts Entry B: Dr Withdrawal Offset (equity) / Cr Withdrawal Income (gross).
4. System records taxable withdrawal for the tax year.
5. System emits `investment_withdrawn` event.
**Postconditions**: Two balanced journals; taxable income increased; tax prepaid asset
   recognized.
**Related FRs**: FR-INV-004, FR-INV-005

## UC-INV-005: Track a security within a plan

**Trigger**: User enables `track_securities` and adds a holding.
**Primary Actor**: Investor / Advisor.
**Main Flow**:
1. Register security (symbol/fund code, asset class, valuation method).
2. Record nightly/refreshed price into `security_prices`.
3. Create holding (plan, security, quantity, cost basis).
4. System posts revaluation journal (Dr/Cr Investment Asset vs Unrealized Gain/Loss)
   when price changes.
**Postconditions**: Holding valued at market; unrealized gain/loss in equity.
**Related FRs**: FR-INV-006, FR-INV-011

## UC-INV-006: Compute tax impact for a tax year

**Trigger**: Advisor reviews tax position for a client/plan.
**Primary Actor**: Advisor.
**Main Flow**:
1. Load tax-year ledger: book net income, RRSP/FHSA deductions, taxable
   withdrawals, grossed-up dividends, capital gains.
2. System computes taxable income and estimated tax liability using configurable
   brackets.
3. System displays before/after contribution delta and estimated refund/payable.
**Postconditions**: Tax position displayed; optional year-end provision journal
   may be posted.
**Related FRs**: FR-INV-005

## UC-INV-007: Manage beneficiaries and death

**Trigger**: Life event changes plan beneficiaries or plan holder dies.
**Primary Actor**: Advisor / Estate.
**Main Flow**:
1. Add/edit beneficiary with `last_updated` datestamp.
2. On death date: lock plan, close to new contributions/withdrawals.
3. For third-party plans: require authorization-form attachment.
**Postconditions**: Beneficiary current; plan locked on death.
**Related FRs**: FR-INV-009

## UC-INV-008: Degrade when ksf_FA_CRM inactive

**Trigger**: Module activated in an instance without `ksf_FA_CRM`.
**Primary Actor**: System.
**Main Flow**:
1. Runtime probe finds CRM inactive.
2. Client/third-party scenario hidden/disabled.
3. Household/internal scenario remains fully functional with optional debtor_no.
**Postconditions**: No fatal; module serves internal use only.
**Related FRs**: FR-INV-010

## UC-INV-009: Manage beneficiaries per account (revocable/irrevocable)

**Trigger**: Account holder designates or changes beneficiaries for a plan.
**Primary Actor**: Investor / Advisor.
**Main Flow**:
1. Open plan and navigate to beneficiaries.
2. Add beneficiary with name, relationship, share %, and revocable flag.
3. Optionally designate a successor holder (spouse) — at most one per plan.
4. System enforces one successor holder per plan and stores `revocable`.
**Postconditions**: Beneficiary rows recorded; successor holder flag set on plan.
**Related FRs**: FR-INV-014, FR-INV-015

## UC-INV-010: Successor holder inheritance without deemed disposition

**Trigger**: Plan holder dies and a successor holder (spouse) is designated.
**Primary Actor**: Estate / Advisor.
**Main Flow**:
1. Record death date on the plan (locks the plan to new contributions/withdrawals).
2. System recognizes successor holder steps into the account.
3. No deemed-disposition withdrawal is posted; account continues under successor.
4. Successor's own contribution limits are unaffected.
**Postconditions**: Plan locked; successor holder path applied; no deemed disposition.
**Related FRs**: FR-INV-015

## UC-INV-011: Multiple accounts of the same type per beneficial owner

**Trigger**: Investor opens a second TFSA at a different institution.
**Primary Actor**: Investor.
**Main Flow**:
1. Create a new plan row with same `plan_type` (e.g. TFSA) and same beneficial owner.
2. Each account tracks its own beneficiaries, successor holder, and securities.
**Postconditions**: Two independent plan rows of the same type for one owner.
**Related FRs**: FR-INV-013
