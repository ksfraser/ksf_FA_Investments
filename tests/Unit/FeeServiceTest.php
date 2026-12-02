<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Tests\Unit;

use ksfraser\FrontAccounting\Investments\Service\FeeService;
use ksfraser\FrontAccounting\Investments\DAO\PlanDAO;
use ksfraser\FrontAccounting\Investments\DAO\GLMappingDAO;
use ksfraser\FrontAccounting\Investments\DAO\FeeDAO;
use ksfraser\FrontAccounting\Investments\Service\JournalPostingService;
use ksfraser\FrontAccounting\Investments\DTO\FeeDTO;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-INV-026-001-001
 * @covers \ksfraser\FrontAccounting\Investments\Service\FeeService
 */
class FeeServiceTest extends TestCase
{
    public function testCreateFeePostsJournal(): void
    {
        $planDao = $this->createMock(PlanDAO::class);
        $planDao->method('get')->willReturn([
            'plan_id' => 1, 'plan_type' => 'TFSA',
        ]);
        $glMapping = $this->createMock(GLMappingDAO::class);
        $glMapping->method('getCode')->willReturnMap([
            ['TFSA', 'investment_fee_expense', '1234'],
            ['TFSA', 'fee_payable', '5678'],
        ]);
        $poster = $this->createMock(JournalPostingService::class);
        $poster->method('postJournal')->willReturn(50);
        $dao = $this->createMock(FeeDAO::class);
        $dao->expects($this->once())->method('create')->willReturn(9);

        $service = new FeeService($dao, $planDao, $glMapping, $poster);
        $dto = new FeeDTO([
            'plan_id' => 1, 'sub_type' => 'management',
            'fee_amount' => 100.00, 'net_amount' => 100.00,
            'tax_year' => 2026, 'fee_date' => '2026-03-15',
        ]);
        $result = $service->create($dto);
        $this->assertTrue($result['success']);
        $this->assertSame(9, $result['fee_id']);
    }

    public function testCreateFeeRejectsMissingPlan(): void
    {
        $planDao = $this->createMock(PlanDAO::class);
        $planDao->method('get')->willReturn(null);
        $glMapping = $this->createMock(GLMappingDAO::class);
        $dao = $this->createMock(FeeDAO::class);
        $dao->expects($this->never())->method('create');
        $poster = $this->createMock(JournalPostingService::class);
        $poster->expects($this->never())->method('postJournal');

        $service = new FeeService($dao, $planDao, $glMapping, $poster);
        $dto = new FeeDTO([
            'plan_id' => 999, 'sub_type' => 'management',
            'fee_amount' => 100.00, 'net_amount' => 100.00,
            'tax_year' => 2026, 'fee_date' => '2026-03-15',
        ]);
        $result = $service->create($dto);
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('not found', $result['error']);
    }
}
