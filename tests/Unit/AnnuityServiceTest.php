<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Tests\Unit;

use ksfraser\FrontAccounting\Investments\Service\AnnuityService;
use ksfraser\FrontAccounting\Investments\DAO\AnnuityDAO;
use PHPUnit\Framework\TestCase;

class AnnuityServiceTest extends TestCase
{
    public function testGetPlanAnnuities(): void
    {
        $dao = $this->createMock(AnnuityDAO::class);
        $dao->method('getByPlan')->willReturn([
            ['annuity_id' => 1, 'purchase_price' => 100000.00,
             'monthly_payout' => 500.00, 'payout_frequency' => 'monthly',
             'guarantee_period_years' => 10],
        ]);
        $service = new AnnuityService($dao);
        $result = $service->getPlanAnnuities(1);

        $this->assertCount(1, $result);
        $this->assertSame(6000.00, $result[0]['annual_payout']);
        $this->assertSame(6.00, $result[0]['payout_rate']);
    }

    public function testGetPlanSummary(): void
    {
        $dao = $this->createMock(AnnuityDAO::class);
        $dao->method('getByPlan')->willReturn([
            ['annuity_id' => 1, 'purchase_price' => 100000.00,
             'monthly_payout' => 500.00, 'current_value' => 95000.00,
             'guarantee_period_years' => 10],
        ]);
        $service = new AnnuityService($dao);
        $result = $service->getPlanSummary(1);

        $this->assertSame(1, $result['annuity_count']);
        $this->assertSame(100000.00, $result['total_purchase_price']);
        $this->assertSame(95000.00, $result['total_current_value']);
        $this->assertSame(6000.00, $result['total_annual_payout']);
        $this->assertSame(6.00, $result['overall_payout_rate']);
    }
}
