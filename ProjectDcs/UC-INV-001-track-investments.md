# UC-INV-001 — Track investments (stocks, bonds) in FA
@BABOK Related: UC-INV-001, BR-INV-001
Status: Draft — design only
Module: ksf_FA_Investments
## Summary
Investment instruments (stocks, bonds, etc.) are tracked in FA with price
downloads and position valuations.

## Actors
- Investment administrator

## Preconditions
- FA company and chart of accounts exist.

## Main flow
1. Admin defines investment instruments and their symbols.
2. Stock prices are downloaded (batch or on demand).
3. Positions are valued at current prices.

## Alternate flows
- **2a. Price download fails:** last known price is retained; admin alerted.

## Postconditions
- Investment positions are valued and visible in FA.

## Acceptance
- Investment tracking per UAT-INV-001.

## Relationships
**Parent:** `ksf_FA_Investments/ProjectDcs/BR-INV-001-incorporate-investment-tracking-into-fa.md`
**Children:** _none_
**Requirements covered:** BR-INV-001
**Tests:** UAT-INV-001
