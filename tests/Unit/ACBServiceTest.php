<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Tests\Unit;

use ksfraser\FrontAccounting\Investments\Service\ACBService;
use ksfraser\FrontAccounting\Investments\DAO\ACBTransactionDAO;
use ksfraser\FrontAccounting\Investments\DTO\ACBTransactionDTO;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-INV-030-001-001
 * @covers \ksfraser\FrontAccounting\Investments\Service\ACBService
 */
class ACBServiceTest extends TestCase
{
    public function testBuyCreatesACB(): void
    {
        $dao = $this->createMock(ACBTransactionDAO::class);
        $dao->method('getBySecurityAndPlan')->willReturn([]);
        $dao->expects($this->once())->method('create')->willReturn(1);
        $service = new ACBService($dao);

        $dto = new ACBTransactionDTO([
            'plan_id' => 1, 'security_id' => 3, 'symbol' => 'RY.TO',
            'sub_type' => 'buy', 'quantity' => 100.0, 'price_per_unit' => 50.0,
            'total_cost' => 5000.00, 'transaction_date' => '2026-01-05',
        ]);
        $result = $service->recordTransaction($dto);

        $this->assertTrue($result['success']);
        $this->assertSame(1, $result['acb_transaction_id']);
        $this->assertSame(50.0, $result['acb_per_unit_after']);
        $this->assertSame(5000.00, $result['total_acb_after']);
        $this->assertSame(0.0, $result['capital_gain_loss']);
    }

    public function testSellComputesCapitalGain(): void
    {
        $dao = $this->createMock(ACBTransactionDAO::class);
        $dao->method('getBySecurityAndPlan')->willReturn([
            ['quantity' => 100.0, 'cost_basis' => 5000.0, 'market_price' => 0.0,
             'total_acb_after' => 5000.0, 'acb_per_unit_after' => 50.0],
        ]);
        $service = new ACBService($dao);

        $dto = new ACBTransactionDTO([
            'plan_id' => 1, 'security_id' => 3, 'symbol' => 'RY.TO',
            'sub_type' => 'sell', 'quantity' => 50.0, 'price_per_unit' => 60.0,
            'total_cost' => 3000.00, 'transaction_date' => '2026-06-01',
        ]);
        $result = $service->recordTransaction($dto);

        $this->assertTrue($result['success']);
        $this->assertSame(500.00, $result['capital_gain_loss']); // 50 * (60 - 50) = 500
    }
}
