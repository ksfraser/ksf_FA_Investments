# Functional Requirement — FR-INV-047 Investment Transaction Export

**Related**: BR-INV-001, FR-INV-046

## Description
The transaction report shall support export to CSV and PDF formats so users can
download transaction data for external analysis or client delivery. CSV export is
suitable for spreadsheet analysis; PDF export provides a printable report with
professional formatting.

Two output modes are supported:
- **Internal use**: Household/business accounting view with KSF branding
- **Client/third-party**: Client-facing report with client-friendly layout and
  branding (no internal-only fields)

## Acceptance Criteria
- CSV export: downloads as CSV file with all transaction columns
- PDF export: downloads as PDF document using TCPDF with header formatting
- Two output modes: internal (business) and client (third-party)
- Internal view shows full GL linkage and accounting details
- Client view shows client-friendly presentation without internal accounting
  codes
- Export respects all active filters (owner, date range, type, account)
- Download filename includes timestamp

## Code File(s)
`src/FrontAccounting/Investments/Controller/TransactionReportTabController.php`

## Test
UT-INV-047-001-001

## @BABOK Related
FR-INV-047
