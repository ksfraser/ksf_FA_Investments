<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Tests\Unit;

use ksfraser\FrontAccounting\Investments\Service\OwnerService;
use ksfraser\FrontAccounting\Investments\DAO\OwnerDAO;
use ksfraser\FrontAccounting\Investments\DTO\OwnerDTO;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-INV-024-001-001
 * @covers \ksfraser\FrontAccounting\Investments\Service\OwnerService
 */
class OwnerServiceTest extends TestCase
{
    public function testCreateOwner(): void
    {
        $dao = $this->createMock(OwnerDAO::class);
        $dao->expects($this->once())->method('create')->willReturn(7);
        $service = new OwnerService($dao);

        $dto = new OwnerDTO([
            'owner_name' => 'Alice Smith',
            'crm_person_id' => 42,
            'tax_province' => 'ON',
        ]);
        $result = $service->create($dto);
        $this->assertTrue($result['success']);
        $this->assertSame(7, $result['owner_id']);
    }

    public function testUpdateOwner(): void
    {
        $dao = $this->createMock(OwnerDAO::class);
        $dao->expects($this->once())->method('update')->willReturn(true);
        $service = new OwnerService($dao);

        $dto = new OwnerDTO([
            'owner_id' => 3,
            'owner_name' => 'Alice Smith',
            'household_id' => 'HH-001',
        ]);
        $result = $service->update($dto);
        $this->assertTrue($result['success']);
    }

    public function testDeleteOwner(): void
    {
        $dao = $this->createMock(OwnerDAO::class);
        $dao->expects($this->once())->method('delete')->with(5)->willReturn(true);
        $service = new OwnerService($dao);
        $result = $service->delete(5);
        $this->assertTrue($result['success']);
    }

    public function testSearchOwners(): void
    {
        $dao = $this->createMock(OwnerDAO::class);
        $dao->method('search')->willReturn([['owner_id' => 1, 'owner_name' => 'Alice']]);
        $service = new OwnerService($dao);
        $rows = $service->search([], 10, 0);
        $this->assertCount(1, $rows);
    }
}
