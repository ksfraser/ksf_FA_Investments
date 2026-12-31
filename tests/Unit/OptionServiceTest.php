<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Tests\Unit;

use ksfraser\FrontAccounting\Investments\Service\OptionService;
use ksfraser\FrontAccounting\Investments\DAO\OptionDAO;
use PHPUnit\Framework\TestCase;

class OptionServiceTest extends TestCase
{
    public function testGetPlanOptions(): void
    {
        $dao = $this->createMock(OptionDAO::class);
        $dao->method('getByPlan')->willReturn([
            ['option_id' => 1, 'contract_size' => 100, 'number_of_contracts' => 5,
             'strike_price' => 100.00, 'premium_paid_per_contract' => 5.00,
             'current_market_price_per_contract' => 7.00],
        ]);
        $service = new OptionService($dao);
        $result = $service->getPlanOptions(1);

        $this->assertCount(1, $result);
        $this->assertSame(3500.00, $result[0]['contract_value']);
        $this->assertSame(2500.00, $result[0]['cost_basis']);
        $this->assertSame(1000.00, $result[0]['unrealized_pnl']);
    }

    public function testGetPlanSummary(): void
    {
        $dao = $this->createMock(OptionDAO::class);
        $dao->method('getByPlan')->willReturn([
            ['option_id' => 1, 'contract_size' => 100, 'number_of_contracts' => 5,
             'strike_price' => 100.00, 'premium_paid_per_contract' => 5.00,
             'current_market_price_per_contract' => 7.00],
        ]);
        $service = new OptionService($dao);
        $result = $service->getPlanSummary(1);

        $this->assertSame(1, $result['option_count']);
        $this->assertSame(3500.00, $result['total_market_value']);
        $this->assertSame(2500.00, $result['total_cost_basis']);
        $this->assertSame(1000.00, $result['total_unrealized_pnl']);
    }
}
