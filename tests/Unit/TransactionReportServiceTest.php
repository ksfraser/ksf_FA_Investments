<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Tests\Unit;

use ksfraser\FrontAccounting\Investments\Service\InvestmentTransactionReportService;
use ksfraser\FrontAccounting\Investments\DAO\TransactionReportDAO;
use ksfraser\FrontAccounting\Investments\DTO\TransactionReportDTO;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-INV-046-001-001, UT-INV-047-001-001
 * @covers \ksfraser\FrontAccounting\Investments\Service\InvestmentTransactionReportService
 */
class InvestmentTransactionReportServiceTest extends TestCase
{
    public function testSearchReturnsFilteredResults(): void
    {
        $dao = $this->createMock(TransactionReportDAO::class);
        $dao->method('search')->willReturn([
            [
                'transaction_id' => 1,
                'plan_id' => 1,
                'symbol' => 'RY.TO',
                'sub_type' => 'purchase',
                'amount' => 5000.00,
                'transaction_date' => '2026-01-15',
                'gl_trans_type' => 0,
                'gl_trans_no' => 50,
                'memo' => 'Purchase RY.TO',
                'tax_deductible' => 0,
                'tax_withheld' => 0.0,
                'tax_implication' => 'none',
                'tax_slip_type' => '',
                'gl_account_code' => '1234',
                'reconciled' => true,
            ],
        ]);
        $service = new InvestmentTransactionReportService($dao);
        $result = $service->search(['plan_id' => 1], 10, 0);

        $this->assertCount(1, $result);
        $this->assertSame(1, $result[0]['transaction_id']);
        $this->assertSame('RY.TO', $result[0]['symbol']);
        $this->assertSame(5000.00, $result[0]['amount']);
        $this->assertSame('purchase', $result[0]['sub_type']);
    }

    public function testSearchReturnsEmptyWhenNoResults(): void
    {
        $dao = $this->createMock(TransactionReportDAO::class);
        $dao->method('search')->willReturn([]);
        $service = new InvestmentTransactionReportService($dao);
        $result = $service->search(['plan_id' => 999], 10, 0);
        $this->assertCount(0, $result);
    }

    public function testCountAll(): void
    {
        $dao = $this->createMock(TransactionReportDAO::class);
        $dao->method('countAll')->willReturn(42);
        $service = new InvestmentTransactionReportService($dao);
        $this->assertSame(42, $service->countAll([]));
    }

    public function testGetSummary(): void
    {
        $dao = $this->createMock(TransactionReportDAO::class);
        $dao->method('search')->willReturn([
            ['amount' => 1000.00, 'tax_withheld' => 200.00, 'sub_type' => 'purchase'],
            ['amount' => 2000.00, 'tax_withheld' => 0.00, 'sub_type' => 'withdrawal'],
        ]);
        $service = new InvestmentTransactionReportService($dao);
        $summary = $service->getSummary([]);

        $this->assertSame(2, $summary['total_transactions']);
        $this->assertSame(3000.00, $summary['total_amount']);
        $this->assertSame(200.00, $summary['total_tax_withheld']);
        $this->assertSame(1, $summary['count_by_type']['purchase']);
        $this->assertSame(1, $summary['count_by_type']['withdrawal']);
    }

    public function testTransactionReportDTOGetTypeLabel(): void
    {
        $dto = new TransactionReportDTO(['sub_type' => 'contribution']);
        $this->assertSame('Contribution', $dto->getTypeLabel());

        $dto = new TransactionReportDTO(['sub_type' => 'sale']);
        $this->assertSame('Sale', $dto->getTypeLabel());

        $dto = new TransactionReportDTO(['sub_type' => 'unknown']);
        $this->assertSame('Unknown', $dto->getTypeLabel());
    }

    public function testTransactionReportDTOGetTaxBadgeClass(): void
    {
        $dto = new TransactionReportDTO(['tax_implication' => 'deductible']);
        $this->assertSame('badge tax-deductible', $dto->getTaxBadgeClass());

        $dto = new TransactionReportDTO(['tax_implication' => 'taxable']);
        $this->assertSame('badge tax-taxable', $dto->getTaxBadgeClass());

        $dto = new TransactionReportDTO(['tax_implication' => 'none']);
        $this->assertSame('badge tax-none', $dto->getTaxBadgeClass());
    }

    public function testTransactionReportDTOToArray(): void
    {
        $dto = new TransactionReportDTO([
            'transaction_id' => 1,
            'plan_id' => 1,
            'symbol' => 'RY.TO',
            'sub_type' => 'purchase',
            'amount' => 5000.00,
        ]);
        $arr = $dto->toArray();
        $this->assertSame(1, $arr['transaction_id']);
        $this->assertSame(1, $arr['plan_id']);
        $this->assertSame('RY.TO', $arr['symbol']);
        $this->assertSame('purchase', $arr['sub_type']);
        $this->assertSame(5000.00, $arr['amount']);
    }
}
