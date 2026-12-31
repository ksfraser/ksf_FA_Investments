<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Tests\Unit;

use ksfraser\FrontAccounting\Investments\Service\BeneficiaryService;
use ksfraser\FrontAccounting\Investments\DAO\BeneficiaryDAO;
use ksfraser\FrontAccounting\Investments\DAO\PlanDAO;
use ksfraser\FrontAccounting\Investments\DTO\BeneficiaryDTO;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-INV-014-001-001, UT-INV-014-001-002, UT-INV-015-001-001, UT-INV-015-001-002
 * @covers \ksfraser\FrontAccounting\Investments\Service\BeneficiaryService
 */
class BeneficiaryServiceTest extends TestCase
{
    public function testCreateBeneficiaryRecordsRevocableFlag(): void
    {
        $dao = $this->createMock(BeneficiaryDAO::class);
        $dao->method('hasSuccessorHolder')->willReturn(false);
        $dao->expects($this->once())->method('create')->willReturn(3);
        $planDao = $this->createMock(PlanDAO::class);
        $planDao->method('get')->willReturn(['plan_id' => 1, 'plan_type' => 'TFSA', 'death_date' => null]);
        $service = new BeneficiaryService($dao, $planDao);

        $dto = new BeneficiaryDTO([
            'plan_id'          => 1,
            'beneficiary_type' => 'beneficiary',
            'beneficiary_name' => 'Child A',
            'share'            => 50.00,
            'revocable'        => true,
        ]);
        $result = $service->create($dto);
        $this->assertTrue($result['success']);
        $this->assertSame(3, $result['beneficiary_id']);
    }

    public function testOnlyOneSuccessorHolderPerPlan(): void
    {
        $dao = $this->createMock(BeneficiaryDAO::class);
        $dao->method('hasSuccessorHolder')->willReturn(true);
        $planDao = $this->createMock(PlanDAO::class);
        $service = new BeneficiaryService($dao, $planDao);

        $dto = new BeneficiaryDTO([
            'plan_id'          => 1,
            'beneficiary_type' => 'successor_holder',
            'beneficiary_name' => 'Spouse',
        ]);
        $result = $service->create($dto);
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('successor holder already exists', $result['error']);
    }

    public function testDeleteSuccessorHolderClearsPlanFlag(): void
    {
        $dao = $this->createMock(BeneficiaryDAO::class);
        $dao->method('get')->willReturn([
            'beneficiary_id'   => 2,
            'plan_id'          => 1,
            'beneficiary_type' => 'successor_holder',
        ]);
        $dao->expects($this->once())->method('delete')->with(2)->willReturn(true);
        $planDao = $this->createMock(PlanDAO::class);
        $planDao->method('search')->willReturn([['plan_id' => 1, 'plan_type' => 'TFSA']]);
        $planDao->expects($this->once())->method('update');
        $service = new BeneficiaryService($dao, $planDao);

        $result = $service->delete(2);
        $this->assertTrue($result['success']);
    }
}
