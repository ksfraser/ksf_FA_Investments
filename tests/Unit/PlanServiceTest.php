<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Tests\Unit;

use ksfraser\FrontAccounting\Investments\Service\PlanService;
use ksfraser\FrontAccounting\Investments\DAO\PlanDAO;
use ksfraser\FrontAccounting\Investments\DAO\GLMappingDAO;
use ksfraser\FrontAccounting\Investments\DTO\PlanDTO;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-INV-001-001-001
 * @covers \ksfraser\FrontAccounting\Investments\Service\PlanService
 */
class PlanServiceTest extends TestCase
{
    public function testCreateRequiresGlMapping(): void
    {
        $glMapping = $this->createMock(GLMappingDAO::class);
        $glMapping->method('getCode')->willReturn(null);
        $planDao = $this->createMock(PlanDAO::class);
        $service = new PlanService($planDao, $glMapping);

        $dto = new PlanDTO(['plan_type' => 'RRSP', 'account_number' => 'RRSP-001']);
        $result = $service->create($dto);
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('GL mapping', $result['error']);
    }

    public function testCreateSucceedsWithMapping(): void
    {
        $glMapping = $this->createMock(GLMappingDAO::class);
        $glMapping->method('getCode')->willReturn('1234');
        $planDao = $this->createMock(PlanDAO::class);
        $planDao->expects($this->once())->method('create')->willReturn(7);
        $service = new PlanService($planDao, $glMapping);

        $dto = new PlanDTO(['plan_type' => 'RRSP', 'account_number' => 'RRSP-001']);
        $result = $service->create($dto);
        $this->assertTrue($result['success']);
        $this->assertSame(7, $result['plan_id']);
    }

    public function testMultipleAccountsOfSameTypeAllowed(): void
    {
        $glMapping = $this->createMock(GLMappingDAO::class);
        $glMapping->method('getCode')->willReturn('1234');
        $planDao = $this->createMock(PlanDAO::class);
        $planDao->method('create')->willReturnCallback(function () {
            static $n = 100;
            return ++$n;
        });
        $service = new PlanService($planDao, $glMapping);

        $r1 = $service->create(new PlanDTO(['plan_type' => 'TFSA', 'account_number' => 'TFSA-A']));
        $r2 = $service->create(new PlanDTO(['plan_type' => 'TFSA', 'account_number' => 'TFSA-B']));
        $this->assertTrue($r1['success']);
        $this->assertTrue($r2['success']);
        $this->assertNotSame($r1['plan_id'], $r2['plan_id']);
    }

    public function testAllowNegativeBalanceStored(): void
    {
        $glMapping = $this->createMock(GLMappingDAO::class);
        $glMapping->method('getCode')->willReturn('1234');
        $planDao = $this->createMock(PlanDAO::class);
        $planDao->expects($this->once())->method('create')->with($this->callback(function ($dto) {
            return $dto->allow_negative_balance === true;
        }))->willReturn(8);
        $service = new PlanService($planDao, $glMapping);

        $dto = new PlanDTO(['plan_type' => 'TFSA', 'account_number' => 'TFSA-MARGIN', 'allow_negative_balance' => true]);
        $result = $service->create($dto);
        $this->assertTrue($result['success']);
    }
}
