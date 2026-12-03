<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Tests\Unit;

use ksfraser\FrontAccounting\Investments\Service\RealEstateService;
use ksfraser\FrontAccounting\Investments\DAO\RealEstateDAO;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-INV-032-001-001
 * @covers \ksfraser\FrontAccounting\Investments\Service\RealEstateService
 */
class RealEstateServiceTest extends TestCase
{
    public function testGetOwnerProperties(): void
    {
        $dao = $this->createMock(RealEstateDAO::class);
        $dao->method('getByOwner')->willReturn([
            ['re_id' => 1, 'owner_id' => 1, 'property_type' => 'principal_residence',
             'current_appraised_value' => 500000.00, 'mortgage_balance' => 300000.00,
             'annual_property_tax' => 4000.00, 'annual_insurance' => 1500.00],
        ]);
        $service = new RealEstateService($dao);
        $result = $service->getOwnerProperties(1);

        $this->assertCount(1, $result);
        $this->assertSame(200000.00, $result[0]['equity']); // 500k - 300k
        $this->assertSame(60.00, $result[0]['loan_to_value']); // 300k/500k * 100
        $this->assertSame(5500.00, $result[0]['annual_carrying_cost']); // 4000 + 1500
    }

    public function testGetOwnerSummary(): void
    {
        $dao = $this->createMock(RealEstateDAO::class);
        $dao->method('getByOwner')->willReturn([
            ['re_id' => 1, 'owner_id' => 1, 'current_appraised_value' => 500000.00,
             'mortgage_balance' => 300000.00, 'annual_property_tax' => 4000.00,
             'annual_insurance' => 1500.00],
        ]);
        $service = new RealEstateService($dao);
        $result = $service->getOwnerSummary(1);

        $this->assertSame(1, $result['property_count']);
        $this->assertSame(500000.00, $result['total_market_value']);
        $this->assertSame(300000.00, $result['total_mortgage_balance']);
        $this->assertSame(200000.00, $result['total_equity']);
        $this->assertSame(5500.00, $result['annual_carrying_cost']);
    }
}
