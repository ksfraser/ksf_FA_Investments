<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Tests\Unit;

use ksfraser\FrontAccounting\Investments\Service\IncomeDistributionService;
use ksfraser\FrontAccounting\Investments\DAO\PlanDAO;
use ksfraser\FrontAccounting\Investments\DAO\GLMappingDAO;
use ksfraser\FrontAccounting\Investments\DAO\IncomeDistributionDAO;
use ksfraser\FrontAccounting\Investments\Service\JournalPostingService;
use ksfraser\FrontAccounting\Investments\DTO\IncomeDistributionDTO;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-INV-040-001-001
 * @covers \ksfraser\FrontAccounting\Investments\Service\IncomeDistributionService
 */
class IncomeDistributionServiceTest extends TestCase
{
    public function testCreateIncomeDistributionPostsJournal(): void
    {
        $planDao = $this->createMock(PlanDAO::class);
        $planDao->method('get')->willReturn([
            'plan_id' => 1, 'plan_type' => 'TFSA',
        ]);
        $glMapping = $this->createMock(GLMappingDAO::class);
        $glMapping->method('getCode')->willReturnMap([
            ['TFSA', 'investment_asset', '1234'],
            ['TFSA', 'dividend_income', '5678'],
        ]);
        $poster = $this->createMock(JournalPostingService::class);
        $poster->method('postJournal')->willReturn(50);
        $dao = $this->createMock(IncomeDistributionDAO::class);
        $dao->expects($this->once())->method('create')->willReturn(9);

        $service = new IncomeDistributionService($dao, $planDao, $glMapping, $poster);
        $dto = new IncomeDistributionDTO([
            'plan_id' => 1, 'symbol' => 'RY.TO', 'sub_type' => 'dividend',
            'gross_amount' => 100.00, 'net_amount' => 100.00,
            'tax_year' => 2026, 'distribution_date' => '2026-03-15',
        ]);
        $result = $service->create($dto);
        $this->assertTrue($result['success']);
        $this->assertSame(9, $result['distribution_id']);
        $this->assertSame(50, $result['gl_trans_id']);
    }

    public function testCreateRejectsMissingPlan(): void
    {
        $planDao = $this->createMock(PlanDAO::class);
        $planDao->method('get')->willReturn(null);
        $glMapping = $this->createMock(GLMappingDAO::class);
        $dao = $this->createMock(IncomeDistributionDAO::class);
        $dao->expects($this->never())->method('create');
        $poster = $this->createMock(JournalPostingService::class);
        $poster->expects($this->never())->method('postJournal');

        $service = new IncomeDistributionService($dao, $planDao, $glMapping, $poster);
        $dto = new IncomeDistributionDTO([
            'plan_id' => 999, 'symbol' => 'RY.TO', 'sub_type' => 'dividend',
            'gross_amount' => 100.00, 'net_amount' => 100.00,
            'tax_year' => 2026, 'distribution_date' => '2026-03-15',
        ]);
        $result = $service->create($dto);
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('not found', $result['error']);
    }
}
