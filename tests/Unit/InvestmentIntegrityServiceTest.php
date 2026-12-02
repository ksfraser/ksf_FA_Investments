<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Tests\Unit;

use ksfraser\FrontAccounting\Investments\Service\InvestmentIntegrityService;
use ksfraser\FrontAccounting\Investments\DAO\InvTransDAO;
use ksfraser\FrontAccounting\Investments\DTO\InvTransDTO;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-INV-023-001-001
 * @covers \ksfraser\FrontAccounting\Investments\Service\InvestmentIntegrityService
 */
class InvestmentIntegrityServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $GLOBALS['FA_DB_STUB_RESULT'] = true;
        $GLOBALS['FA_DB_STUB_ROWS'] = [];
    }

    public function testValidateNoIssuesWhenEmpty(): void
    {
        $dao = $this->createMock(InvTransDAO::class);
        $dao->method('search')->willReturn([]);
        $service = new InvestmentIntegrityService($dao);

        $issues = [];
        $count = $service->validate($issues);
        $this->assertSame(0, $count);
        $this->assertSame([], $issues);
    }

    public function testValidateDetectsMissingJournal(): void
    {
        $dao = $this->createMock(InvTransDAO::class);
        $dao->method('search')->willReturn([[
            'inv_trans_id' => 7,
            'gl_trans_type' => 0,
            'gl_trans_no' => 99,
            'amount' => 240.00,
        ]]);
        // gl_trans lookup returns no row.
        $GLOBALS['FA_DB_STUB_ROWS'] = [false];
        $service = new InvestmentIntegrityService($dao);

        $issues = [];
        $count = $service->validate($issues);
        $this->assertSame(1, $count);
        $this->assertSame('journal_missing', $issues[0]['type']);
        $this->assertSame(7, $issues[0]['inv_trans_id']);
        $this->assertSame('high', $issues[0]['severity']);
    }

    public function testValidateDetectsOrphanedJournal(): void
    {
        $dao = $this->createMock(InvTransDAO::class);
        $dao->method('search')->willReturn([]);
        // One gl_trans journal written by this module with no inv_trans row.
        $GLOBALS['FA_DB_STUB_ROWS'] = [
            ['type' => 0, 'type_no' => 50, 'memo_' => 'Purchase RY.TO'],
            false,
        ];
        $service = new InvestmentIntegrityService($dao);

        $issues = [];
        $count = $service->validate($issues);
        $this->assertSame(1, $count);
        $this->assertSame('orphaned_journal', $issues[0]['type']);
        $this->assertSame(0, $issues[0]['gl_trans_type']);
        $this->assertSame(50, $issues[0]['gl_trans_no']);
        $this->assertSame('high', $issues[0]['severity']);
    }

    public function testRepairAdoptsOrphanedJournal(): void
    {
        $dao = $this->createMock(InvTransDAO::class);
        $dao->method('search')->willReturn([]);
        $dao->expects($this->once())->method('create')->willReturn(12);
        $GLOBALS['FA_DB_STUB_ROWS'] = [
            ['type' => 0, 'type_no' => 50, 'memo_' => 'Purchase RY.TO'],
            false,
        ];
        $service = new InvestmentIntegrityService($dao);

        $result = $service->repair([
            '0:50' => [
                'plan_id'       => 1,
                'security_id'   => 3,
                'symbol'        => 'RY.TO',
                'sub_type'      => 'purchase',
                'quantity'      => 20.0,
                'price'         => 12.0,
                'amount'        => 240.0,
                'trans_date'    => '2026-01-06',
                'memo'          => 'Purchase RY.TO',
            ],
        ]);
        $this->assertSame(1, $result['created']);
        $this->assertSame(0, $result['skipped']);
    }

    public function testRepairSkipsUnmappedOrphan(): void
    {
        $dao = $this->createMock(InvTransDAO::class);
        $dao->method('search')->willReturn([]);
        $dao->expects($this->never())->method('create');
        $GLOBALS['FA_DB_STUB_ROWS'] = [
            ['type' => 0, 'type_no' => 50, 'memo_' => 'Purchase RY.TO'],
            false,
        ];
        $service = new InvestmentIntegrityService($dao);

        $result = $service->repair([]);
        $this->assertSame(0, $result['created']);
        $this->assertSame(1, $result['skipped']);
    }
}
