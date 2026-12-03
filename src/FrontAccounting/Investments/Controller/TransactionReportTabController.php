<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;
use ksfraser\FrontAccounting\Investments\Service\InvestmentTransactionReportService;
use ksfraser\FrontAccounting\Investments\DTO\TransactionReportDTO;
use ksfraser\FrontAccounting\Investments\DAO\OwnerDAO;
use ksfraser\FrontAccounting\Investments\DAO\PlanDAO;
use ksfraser\FrontAccounting\Investments\DAO\SecurityDAO;

/**
 * TransactionReportTabController - Transaction history and reporting tab.
 *
 * Provides filtering by owner, date range, transaction type, and account.
 * Displays investment transactions with GL linking information and tax
 * implication indicators (asterisk for taxable items, dagger for deductions,
 * etc.).
 *
 * Export options: CSV (all formats) and PDF (TCPDF) with header formatting
 * appropriate for internal business use vs third-party client reports.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-046
 */
class TransactionReportTabController extends AbstractTabController
{
    protected $perPage = 20;

    protected function getPkField(): string
    {
        return 'transaction_id';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'entity'      => 'investment_transaction',
            'table'       => TB_PREF . 'ksf_investment_inv_trans',
            'label'       => _('Investment Transaction'),
            'labelPlural' => _('Investment Transactions'),
            'pk'          => 'transaction_id',
            'fields'      => [
                ['name' => 'transaction_date', 'label' => _('Date'),      'showInTable' => true,  'showInForm' => false],
                ['name' => 'sub_type',         'label' => _('Type'),      'showInTable' => true,  'showInForm' => false],
                ['name' => 'symbol',           'label' => _('Symbol'),    'showInTable' => true,  'showInForm' => false],
                ['name' => 'plan_id',          'label' => _('Plan'),      'showInTable' => true,  'showInForm' => false],
                ['name' => 'quantity',         'label' => _('Qty'),       'showInTable' => true,  'showInForm' => false],
                ['name' => 'price',            'label' => _('Price'),     'showInTable' => true,  'showInForm' => false],
                ['name' => 'amount',           'label' => _('Amount'),    'showInTable' => true,  'showInForm' => false],
                ['name' => 'tax_withheld',     'label' => _('Tax W/H'),   'showInTable' => true,  'showInForm' => false],
                ['name' => 'tax_implication',  'label' => _('Tax'),       'showInTable' => true,  'showInForm' => false],
                ['name' => 'gl_trans_no',      'label' => _('GL Trans'),  'showInTable' => true,  'showInForm' => false],
                ['name' => 'gl_account_code',  'label' => _('GL Acct'),   'showInTable' => true,  'showInForm' => false],
                ['name' => 'reconciled',       'label' => _('Reconciled'),'showInTable' => true,  'showInForm' => false],
            ],
            'fk_ddls'   => [],
            'ddlHooks'  => [],
            'tableSettings' => [],
        ];
    }

    /**
     * Get filter criteria from request.
     *
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-046
     */
    private function getFilterCriteria(): array
    {
        $criteria = [];
        if (isset($_GET['owner_id']) && $_GET['owner_id'] !== '') {
            $criteria['owner_id'] = (int) $_GET['owner_id'];
        }
        if (isset($_GET['plan_id']) && $_GET['plan_id'] !== '') {
            $criteria['plan_id'] = (int) $_GET['plan_id'];
        }
        if (isset($_GET['sub_type']) && $_GET['sub_type'] !== '') {
            $criteria['sub_type'] = $_GET['sub_type'];
        }
        if (isset($_GET['start_date']) && $_GET['start_date'] !== '') {
            $criteria['start_date'] = $_GET['start_date'];
        }
        if (isset($_GET['end_date']) && $_GET['end_date'] !== '') {
            $criteria['end_date'] = $_GET['end_date'];
        }
        if (isset($_GET['security_id']) && $_GET['security_id'] !== '') {
            $criteria['security_id'] = (int) $_GET['security_id'];
        }
        if (isset($_GET['symbol']) && $_GET['symbol'] !== '') {
            $criteria['symbol'] = $_GET['symbol'];
        }
        return $criteria;
    }

    protected function listRows(int $page, int $perPage): array
    {
        $service = new InvestmentTransactionReportService();
        $criteria = $this->getFilterCriteria();
        return $service->search($criteria, $perPage, ($page - 1) * $perPage);
    }

    protected function countRows(): int
    {
        $service = new InvestmentTransactionReportService();
        $criteria = $this->getFilterCriteria();
        return $service->countAll($criteria);
    }

    protected function findRecord(string $pk): ?array
    {
        return null;
    }

    protected function createRecord(array $data)
    {
        return 0;
    }

    protected function updateRecord(string $pk, array $data): void
    {
    }

    protected function deleteRecord(string $pk): void
    {
    }

    /**
     * Get summary statistics for the current filter criteria.
     *
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-046
     */
    public function getSummary(): array
    {
        $service = new InvestmentTransactionReportService();
        $criteria = $this->getFilterCriteria();
        return $service->getSummary($criteria);
    }

    /**
     * Get filter options for dropdowns (owners, plans, securities, types).
     *
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-046
     */
    public function getFilterOptions(): array
    {
        $owners = [];
        $plans = [];
        $securities = [];
        $types = [
            'contribution'       => _('Contribution'),
            'withdrawal'         => _('Withdrawal'),
            'purchase'           => _('Purchase'),
            'sale'               => _('Sale'),
            'transfer_in'        => _('Transfer In'),
            'transfer_out'       => _('Transfer Out'),
            'dividend'           => _('Dividend'),
            'interest'           => _('Interest'),
            'capital_gain_distribution' => _('Capital Gain Dist.'),
            'return_of_capital'  => _('Return of Capital'),
            'foreign_dividend'   => _('Foreign Dividend'),
            'split'              => _('Stock Split'),
            'reverse_split'      => _('Reverse Split'),
            'cancel'             => _('Cancel'),
            'revaluation'        => _('Revaluation'),
        ];

        $ownerDAO = new \ksfraser\FrontAccounting\Investments\DAO\OwnerDAO();
        $owners = $ownerDAO->search([], 1000, 0);

        $planDAO = new \ksfraser\FrontAccounting\Investments\DAO\PlanDAO();
        $plans = $planDAO->search([], 1000, 0);

        $securityDAO = new \ksfraser\FrontAccounting\Investments\DAO\SecurityDAO();
        $securities = $securityDAO->search([], 1000, 0);

        return [
            'owners'     => array_map(function ($o) {
                return ['id' => $o['owner_id'], 'name' => $o['owner_name']];
            }, $owners),
            'plans'      => array_map(function ($p) {
                return ['id' => $p['plan_id'], 'name' => $p['account_number'] . ' (' . $p['plan_type'] . ')'];
            }, $plans),
            'securities' => array_map(function ($s) {
                return ['id' => $s['security_id'], 'name' => $s['symbol'] . ' - ' . $s['name']];
            }, $securities),
            'types'      => $types,
        ];
    }

    /**
     * Export transaction report as CSV.
     *
     * @param array $criteria
     * @return void
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-047
     */
    public function exportCSV(array $criteria): void
    {
        $service = new InvestmentTransactionReportService();
        $rows = $service->search($criteria, 10000, 0);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="investment_transactions_' . date('Ymd_His') . '.csv"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'w');

        // Write CSV header row
        fputcsv($output, [
            _('Date'),
            _('Plan'),
            _('Symbol'),
            _('Type'),
            _('Quantity'),
            _('Price'),
            _('Amount'),
            _('Tax Withheld'),
            _('Tax Type'),
            _('GL Trans No'),
            _('GL Account'),
            _('Status'),
        ]);

        foreach ($rows as $row) {
            fputcsv($output, [
                $row['transaction_date'],
                $row['plan_id'],
                $row['symbol'],
                $dtoLabel = $this->getTypeLabel($row['sub_type']),
                number_format($row['quantity'], 6),
                number_format($row['price'], 2),
                number_format($row['amount'], 2),
                number_format($row['tax_withheld'], 2),
                $row['tax_implication'],
                $row['gl_trans_no'] ?? '',
                $row['gl_account_code'] ?? '',
                $row['reconciled'] ? _('Yes') : _('No'),
            ]);
        }

        fclose($output);
        exit;
    }

    /**
     * Export transaction report as PDF using TCPDF (FA standard).
     *
     * @param array $criteria
     * @param string $outputType 'internal' or 'client'
     * @return void
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-047
     */
    public function exportPDF(array $criteria, string $outputType = 'internal'): void
    {
        $service = new InvestmentTransactionReportService();
        $rows = $service->search($criteria, 10000, 0);

        $pdf = $this->createPDFDocument($outputType);
        $pdf->AddPage();

        // Build table header
        $headers = [
            _('Date')         => 25,
            _('Plan')         => 35,
            _('Symbol')       => 20,
            _('Type')         => 25,
            _('Qty')          => 20,
            _('Price')        => 20,
            _('Amount')       => 25,
            _('Tax W/H')      => 20,
            _('Tax Type')     => 20,
            _('GL Trans'),    // GL trans no - auto width
        ];
        $colWidths = [25, 35, 20, 25, 20, 20, 25, 20, 20, 30];

        // Render header row
        $pdf->SetFont('helvetica', 'B', 8);
        $pdf->SetFillColor(200, 200, 200);
        foreach ($headers as $i => $header) {
            $pdf->Cell($colWidths[$i] ?? 20, 7, $header, 1, 0, 'C', true);
        }
        $pdf->Ln();

        // Render data rows
        $pdf->SetFont('helvetica', '', 7);
        $fill = false;
        foreach ($rows as $row) {
            $fill = !$fill;
            $pdf->SetFillColor($fill ? 245 : 255, $fill ? 245 : 255, $fill ? 245 : 255);
            $pdf->Cell(25, 6, $row['transaction_date'], 1, 0, 'C', $fill);
            $pdf->Cell(35, 6, substr($row['plan_id'] . ' - ' . substr($row['symbol'] ?? '', 0, 10), 0, 35), 1, 0, 'L', $fill);
            $pdf->Cell(20, 6, $row['symbol'] ?? '', 1, 0, 'L', $fill);
            $pdf->Cell(25, 6, $this->getTypeLabel($row['sub_type']), 1, 0, 'L', $fill);
            $pdf->Cell(20, 6, number_format($row['quantity'], 4), 1, 0, 'R', $fill);
            $pdf->Cell(20, 6, number_format($row['price'], 2), 1, 0, 'R', $fill);
            $pdf->Cell(25, 6, number_format($row['amount'], 2), 1, 0, 'R', $fill);
            $pdf->Cell(20, 6, number_format($row['tax_withheld'], 2), 1, 0, 'R', $fill);
            $pdf->Cell(20, 6, $row['tax_implication'], 1, 0, 'L', $fill);
            $pdf->Cell(30, 6, $row['gl_trans_no'] ?? '', 1, 0, 'L', $fill);
            $pdf->Ln();
        }

        $pdf->Output('investment_transactions_' . date('Ymd_His') . '.pdf', 'D');
        exit;
    }

    /**
     * Get type label for display.
     *
     * @param string $subType
     * @return string
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-046
     */
    private function getTypeLabel(string $subType): string
    {
        $labels = [
            'contribution'       => _('Contribution'),
            'withdrawal'         => _('Withdrawal'),
            'purchase'           => _('Purchase'),
            'sale'               => _('Sale'),
            'transfer_in'        => _('Transfer In'),
            'transfer_out'       => _('Transfer Out'),
            'dividend'           => _('Dividend'),
            'interest'           => _('Interest'),
            'capital_gain_distribution' => _('Capital Gain Dist.'),
            'return_of_capital'  => _('Return of Capital'),
            'foreign_dividend'   => _('Foreign Dividend'),
            'split'              => _('Stock Split'),
            'reverse_split'      => _('Reverse Split'),
            'cancel'             => _('Cancel'),
            'revaluation'        => _('Revaluation'),
        ];
        return $labels[$subType] ?? ucfirst($subType);
    }

    /**
     * Create PDF document with appropriate header based on output type.
     *
     * @param string $outputType 'internal' or 'client'
     * @return \TCPDF
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-047
     */
    private function createPDFDocument(string $outputType): \TCPDF
    {
        require_once __DIR__ . '/../../../../../ksf_Infrastructure/FA/2.4.3/reporting/includes/tcpdf.php';

        $pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('ksf_FA_Investments');
        $pdf->SetAuthor('ksf_FR_Investments Module');
        $pdf->SetTitle(_('Investment Transaction Report'));

        // Set margins
        $pdf->SetMargins(15, 20, 15);
        $pdf->SetHeaderMargin(15);
        $pdf->SetFooterMargin(15);

        // Set auto page breaks
        $pdf->SetAutoPageBreak(TRUE, 20);

        // Set font
        $pdf->SetFont('helvetica', '', 9);

        // Add header with company/investor info
        $this->renderPDFHeader($pdf, $outputType);

        return $pdf;
    }

    /**
     * Render PDF header based on output type.
     *
     * @param \TCPDF $pdf
     * @param string $outputType
     * @return void
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-047
     */
    private function renderPDFHeader(\TCPDF $pdf, string $outputType): void
    {
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->SetTextColor(0, 51, 102); // Dark blue for header

        if ($outputType === 'client') {
            // Client-facing header - client-focused branding
            $pdf->Cell(0, 10, _('Investment Portfolio Statement'), 0, 1, 'C');
            $pdf->SetFont('helvetica', '', 10);
            $pdf->SetTextColor(0, 0, 0);
            $pdf->Cell(0, 6, _('Prepared for Client'), 0, 1, 'C');
            $pdf->Ln(5);
        } else {
            // Internal use - KSF branding
            $pdf->Cell(0, 10, _('KSF Investments Module'), 0, 1, 'C');
            $pdf->SetFont('helvetica', '', 10);
            $pdf->SetTextColor(0, 0, 0);
            $pdf->Cell(0, 6, _('Investment Transaction Report - Internal Use'), 0, 1, 'C');
            $pdf->Ln(5);
        }

        // Date range line
        $dateFrom = isset($_GET['start_date']) ? $_GET['start_date'] : '';
        $dateTo = isset($_GET['end_date']) ? $_GET['end_date'] : '';
        $pdf->SetFont('helvetica', '', 8);
        $pdf->SetTextColor(80, 80, 80);
        $pdf->Cell(0, 5, sprintf(_('Period: %s to %s'), $dateFrom, $dateTo), 0, 1, 'L');
        $pdf->Ln(3);
    }
}
