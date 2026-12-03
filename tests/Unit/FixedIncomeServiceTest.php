<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Tests\Unit;

use ksfraser\FrontAccounting\Investments\Service\FixedIncomeService;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-INV-031-001-001
 * @covers \ksfraser\FrontAccounting\Investments\Service\FixedIncomeService
 */
class FixedIncomeServiceTest extends TestCase
{
    public function testAccruedInterest(): void
    {
        $service = new FixedIncomeService();
        $gi = [
            'gi_id' => 1, 'principal_amount' => 10000.00,
            'interest_rate' => 0.05, 'compounding_frequency' => 'annual',
            'issue_date' => '2026-01-01',
        ];
        $result = $service->calculateAccruedInterest($gi, '2026-07-01');
        $this->assertSame(1, $result['gi_id']);
        $this->assertSame(10000.00, $result['principal']);
        $this->assertSame(244.90, $result['accrued_interest']); // 181 days * 5% compound / 365 * 10000
        $this->assertSame(10244.90, $result['current_value']);
    }

    public function testYTM(): void
    {
        $service = new FixedIncomeService();
        $bond = [
            'bond_id' => 1, 'face_value' => 1000.00,
            'coupon_rate' => 0.05, 'issue_date' => '2020-01-01',
            'maturity_date' => '2026-01-01', 'current_market_value' => 1000.00,
        ];
        $result = $service->calculateYTM($bond);
        $this->assertSame(1, $result['bond_id']);
        $this->assertSame(1000.00, $result['face_value']);
        $this->assertSame(50.00, $result['annual_coupon']);
        $this->assertSame(6.01, $result['years_to_maturity']);
    }

    public function testDuration(): void
    {
        $service = new FixedIncomeService();
        $bond = [
            'bond_id' => 1, 'face_value' => 1000.00,
            'coupon_rate' => 0.05, 'issue_date' => '2020-01-01',
            'maturity_date' => '2026-01-01', 'current_market_value' => 1000.00,
        ];
        $result = $service->calculateDuration($bond);
        $this->assertSame(1, $result['bond_id']);
        $this->assertSame(6.01, $result['years_to_maturity']);
        $this->assertSame(5.0, $result['ytm']); // 5% when price = face
    }
}
