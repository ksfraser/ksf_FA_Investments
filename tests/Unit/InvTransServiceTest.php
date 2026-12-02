<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Tests\Unit;

use ksfraser\FrontAccounting\Investments\Service\InvTransService;
use ksfraser\FrontAccounting\Investments\DAO\InvTransDAO;
use ksfraser\FrontAccounting\Investments\DTO\InvTransDTO;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-INV-021-001-001
 * @covers \ksfraser\FrontAccounting\Investments\Service\InvTransService
 */
class InvTransServiceTest extends TestCase
{
    public function testCreateRecordsInvTrans(): void
    {
        $dao = $this->createMock(InvTransDAO::class);
        $dao->expects($this->once())->method('create')->willReturn(42);
        $service = new InvTransService($dao);

        $dto = new InvTransDTO([
            'plan_id'       => 1,
            'security_id'   => 3,
            'symbol'        => 'RY.TO',
            'sub_type'      => 'purchase',
            'quantity'      => 20.0,
            'price'         => 12.0,
            'amount'        => 240.0,
            'gl_trans_type' => 0,
            'gl_trans_no'   => 50,
            'trans_date'    => '2026-01-06',
            'memo'          => 'Purchase RY.TO',
        ]);
        $result = $service->create($dto);
        $this->assertTrue($result['success']);
        $this->assertSame(42, $result['inv_trans_id']);
    }

    public function testSearchAndCount(): void
    {
        $dao = $this->createMock(InvTransDAO::class);
        $dao->method('search')->willReturn([['inv_trans_id' => 1]]);
        $dao->method('countAll')->willReturn(5);
        $service = new InvTransService($dao);

        $rows = $service->search(['plan_id' => 1], 10, 0);
        $this->assertCount(1, $rows);
        $this->assertSame(5, $service->countAll());
    }

    public function testDelete(): void
    {
        $dao = $this->createMock(InvTransDAO::class);
        $dao->expects($this->once())->method('delete')->with(7)->willReturn(true);
        $service = new InvTransService($dao);
        $result = $service->delete(7);
        $this->assertTrue($result['success']);
    }
}
