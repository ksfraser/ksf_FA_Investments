<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Tests\Unit;

use ksfraser\FrontAccounting\Investments\Service\SegregatedFundService;
use ksfraser\FrontAccounting\Investments\DAO\SegregatedFundDAO;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-INV-033-001-001
 * @covers \ksfraser\FrontAccounting\Investments\Service\SegregatedFundService
 */
class SegregatedFundServiceTest extends TestCase
{
    public function testGetPlanFunds(): void
    {
        $dao = $this->createMock(SegregatedFundDAO::class);
        $dao->method('getByPlan')->willReturn([
            ['sf_id' => 1, 'current_value' => 50000.00,
             'maturity_guarantee_pct' => 0.75, 'death_benefit_guarantee_pct' => 0.75],
        ]);
        $service = new SegregatedFundService($dao);
        $result = $service->getPlanFunds(1);

        $this->assertCount(1, $result);
        $this->assertSame(37500.00, $result[0]['guaranteed_maturity_value']); // 50000 * 0.75
        $this->assertSame(37500.00, $result[0]['guaranteed_death_value']);
        $this->assertSame(0.00, $result[0]['guarantee_shortfall']); // no shortfall when value > guaranteed
    }

    public function testGetPlanSummary(): void
    {
        $dao = $this->createMock(SegregatedFundDAO::class);
        $dao->method('getByPlan')->willReturn([
            ['sf_id' => 1, 'current_value' => 50000.00,
             'maturity_guarantee_pct' => 0.75, 'death_benefit_guarantee_pct' => 0.75],
        ]);
        $service = new SegregatedFundService($dao);
        $result = $service->getPlanSummary(1);

        $this->assertSame(1, $result['fund_count']);
        $this->assertSame(50000.00, $result['total_market_value']);
        $this->assertSame(37500.00, $result['total_guaranteed_maturity_value']);
        $this->assertSame(0.00, $result['guarantee_shortfall']);
    }
}
