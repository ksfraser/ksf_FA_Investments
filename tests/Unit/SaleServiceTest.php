<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Tests\Unit;

use ksfraser\FrontAccounting\Investments\Service\SaleService;
use ksfraser\FrontAccounting\Investments\DAO\PlanDAO;
use ksfraser\FrontAccounting\Investments\DAO\GLMappingDAO;
use ksfraser\FrontAccounting\Investments\DAO\HoldingDAO;
use ksfraser\FrontAccounting\Investments\DAO\WithdrawalDAO;
use ksfraser\FrontAccounting\Investments\DAO\SecurityDAO;
use ksfraser\FrontAccounting\Investments\DAO\InvTransDAO;
use ksfraser\FrontAccounting\Investments\Service\JournalPostingService;
use ksfraser\FrontAccounting\Investments\DTO\SaleDTO;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-INV-019-001-001
 * @covers \ksfraser\FrontAccounting\Investments\Service\SaleService
 */
class SaleServiceTest extends TestCase
{
    public function testSaleReducesHoldingAndPostsJournal(): void
    {
        $planDao = $this->createMock(PlanDAO::class);
        $planDao->method('get')->willReturn([
            'plan_id' => 1, 'plan_type' => 'TFSA', 'death_date' => null,
        ]);
        $glMapping = $this->createMock(GLMappingDAO::class);
        $glMapping->method('getCode')->willReturnMap([
            ['TFSA', 'investment_asset', '1234'],
            ['TFSA', 'funding_clearing', '5678'],
        ]);
        $holdingDao = $this->createMock(HoldingDAO::class);
        $holdingDao->method('search')->willReturn([[
            'holding_id' => 9, 'plan_id' => 1, 'security_id' => 3,
            'quantity' => 100.0, 'cost_basis_per_unit' => 10.0,
            'cost_basis' => 1000.0, 'market_price' => 12.0,
        ]]);
        $holdingDao->expects($this->once())->method('update');
        $poster = $this->createMock(JournalPostingService::class);
        $poster->method('postJournal')->willReturn(50);
        $withdrawalDao = $this->createMock(WithdrawalDAO::class);
        $withdrawalDao->method('create')->willReturn(7);
        $securityDao = $this->createMock(SecurityDAO::class);
        $invTransDao = $this->createMock(InvTransDAO::class);
        $invTransDao->expects($this->once())->method('create')->willReturn(11);

        $service = new SaleService($planDao, $glMapping, $poster, $holdingDao, $withdrawalDao, $securityDao, $invTransDao);
        $dto = new SaleDTO([
            'plan_id' => 1, 'security_id' => 3, 'symbol' => 'RY.TO',
            'quantity' => 20.0, 'price' => 12.0, 'proceeds' => 240.0,
            'funding_account_code' => '5678', 'sale_date' => '2026-01-06',
        ]);
        $result = $service->create($dto);
        $this->assertTrue($result['success']);
        $this->assertSame(240.0, $result['proceeds']);
        $this->assertSame(40.0, $result['realized_gain_loss']); // 240 - 20*10
    }

    public function testSaleRejectsInsufficientQuantity(): void
    {
        $planDao = $this->createMock(PlanDAO::class);
        $planDao->method('get')->willReturn([
            'plan_id' => 1, 'plan_type' => 'TFSA', 'death_date' => null,
        ]);
        $glMapping = $this->createMock(GLMappingDAO::class);
        $glMapping->method('getCode')->willReturn('1234');
        $holdingDao = $this->createMock(HoldingDAO::class);
        $holdingDao->method('search')->willReturn([[
            'holding_id' => 9, 'plan_id' => 1, 'security_id' => 3,
            'quantity' => 5.0, 'cost_basis_per_unit' => 10.0,
            'cost_basis' => 50.0, 'market_price' => 12.0,
        ]]);
        $poster = $this->createMock(JournalPostingService::class);
        $poster->expects($this->never())->method('postJournal');
        $withdrawalDao = $this->createMock(WithdrawalDAO::class);
        $securityDao = $this->createMock(SecurityDAO::class);
        $invTransDao = $this->createMock(InvTransDAO::class);
        $invTransDao->expects($this->never())->method('create');

        $service = new SaleService($planDao, $glMapping, $poster, $holdingDao, $withdrawalDao, $securityDao, $invTransDao);
        $dto = new SaleDTO([
            'plan_id' => 1, 'security_id' => 3, 'symbol' => 'RY.TO',
            'quantity' => 20.0, 'price' => 12.0, 'proceeds' => 240.0,
            'funding_account_code' => '5678', 'sale_date' => '2026-01-06',
        ]);
        $result = $service->create($dto);
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Insufficient quantity', $result['error']);
    }

    public function testSaleRejectsLockedPlan(): void
    {
        $planDao = $this->createMock(PlanDAO::class);
        $planDao->method('get')->willReturn([
            'plan_id' => 1, 'plan_type' => 'TFSA', 'death_date' => '2026-01-01',
        ]);
        $glMapping = $this->createMock(GLMappingDAO::class);
        $holdingDao = $this->createMock(HoldingDAO::class);
        $poster = $this->createMock(JournalPostingService::class);
        $poster->expects($this->never())->method('postJournal');
        $withdrawalDao = $this->createMock(WithdrawalDAO::class);
        $securityDao = $this->createMock(SecurityDAO::class);
        $invTransDao = $this->createMock(InvTransDAO::class);
        $invTransDao->expects($this->never())->method('create');

        $service = new SaleService($planDao, $glMapping, $poster, $holdingDao, $withdrawalDao, $securityDao, $invTransDao);
        $dto = new SaleDTO([
            'plan_id' => 1, 'security_id' => 3, 'symbol' => 'RY.TO',
            'quantity' => 5.0, 'price' => 12.0, 'proceeds' => 60.0,
            'funding_account_code' => '5678', 'sale_date' => '2026-01-06',
        ]);
        $result = $service->create($dto);
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('locked', $result['error']);
    }
}
