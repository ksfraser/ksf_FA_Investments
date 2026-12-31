<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Tests\Unit;

use ksfraser\FrontAccounting\Investments\Service\PreciousMetalsService;
use ksfraser\FrontAccounting\Investments\DAO\PreciousMetalDAO;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-INV-032-001-002
 * @covers \ksfraser\FrontAccounting\Investments\Service\PreciousMetalsService
 */
class PreciousMetalsServiceTest extends TestCase
{
    public function testGetPlanMetals(): void
    {
        $dao = $this->createMock(PreciousMetalDAO::class);
        $dao->method('getByPlan')->willReturn([
            ['pm_id' => 1, 'metal_type' => 'gold', 'weight_oz' => 10.0,
             'purity' => 0.9999, 'purchase_price_per_oz' => 1500.00,
             'current_spot_price_per_oz' => 2000.00],
        ]);
        $service = new PreciousMetalsService($dao);
        $result = $service->getPlanMetals(1);

        $this->assertCount(1, $result);
        $this->assertSame(9.999, $result[0]['pure_weight_oz']); // 10 * 0.9999
        $this->assertSame(19998.00, $result[0]['market_value']); // 9.999 * 2000
        $this->assertSame(15000.00, $result[0]['cost_basis']); // 10 * 1500
        $this->assertSame(4998.00, $result[0]['unrealized_gain_loss']); // 19998 - 15000
    }

    public function testGetPlanSummary(): void
    {
        $dao = $this->createMock(PreciousMetalDAO::class);
        $dao->method('getByPlan')->willReturn([
            ['pm_id' => 1, 'weight_oz' => 10.0, 'purity' => 0.9999,
             'purchase_price_per_oz' => 1500.00, 'current_spot_price_per_oz' => 2000.00],
        ]);
        $service = new PreciousMetalsService($dao);
        $result = $service->getPlanSummary(1);

        $this->assertSame(1, $result['metal_count']);
        $this->assertSame(19998.00, $result['total_market_value']);
        $this->assertSame(15000.00, $result['total_cost_basis']);
        $this->assertSame(4998.00, $result['total_unrealized_gain_loss']);
    }
}
