<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Tests\Unit;

use ksfraser\FrontAccounting\Investments\Service\PurchaseService;
use ksfraser\FrontAccounting\Investments\DAO\PlanDAO;
use ksfraser\FrontAccounting\Investments\DAO\GLMappingDAO;
use ksfraser\FrontAccounting\Investments\Service\JournalPostingService;
use ksfraser\FrontAccounting\Investments\DAO\ContributionDAO;
use ksfraser\FrontAccounting\Investments\DAO\HoldingDAO;
use ksfraser\FrontAccounting\Investments\DAO\SecurityDAO;
use ksfraser\FrontAccounting\Investments\DAO\InvTransDAO;
use ksfraser\FrontAccounting\Investments\DTO\PurchaseDTO;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-INV-017-001-001, UT-INV-018-001-001
 * @covers \ksfraser\FrontAccounting\Investments\Service\PurchaseService
 */
class PurchaseServiceTest extends TestCase
{
    public function testRejectsWhenFundingInsufficientAndNoNegativeBalance(): void
    {
        $planDao = $this->createMock(PlanDAO::class);
        $planDao->method('get')->willReturn([
            'plan_id' => 1, 'plan_type' => 'TFSA', 'death_date' => null,
            'allow_negative_balance' => 0,
        ]);
        $glMapping = $this->createMock(GLMappingDAO::class);
        $glMapping->method('getCode')->willReturnMap([
            ['TFSA', 'investment_asset', '1234'],
            ['TFSA', 'funding_clearing', '5678'],
        ]);
        $poster = $this->createMock(JournalPostingService::class);
        $poster->expects($this->never())->method('postContribution');
        $contribDao = $this->createMock(ContributionDAO::class);
        $holdingDao = $this->createMock(HoldingDAO::class);
        $securityDao = $this->createMock(SecurityDAO::class);
        $invTransDao = $this->createMock(InvTransDAO::class);
        $invTransDao->expects($this->never())->method('create');

        $service = new PurchaseService($planDao, $glMapping, $poster, $contribDao, $holdingDao, $securityDao, $invTransDao);
        $dto = new PurchaseDTO([
            'plan_id'                  => 1,
            'symbol'                   => 'RY.TO',
            'amount'                   => 1000.00,
            'funding_account_code'     => '5678',
            'allow_negative_balance'   => false,
        ]);
        $result = $service->create($dto);
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Insufficient funding balance', $result['error']);
    }

    public function testAllowsPurchaseWhenNegativeBalanceEnabled(): void
    {
        $planDao = $this->createMock(PlanDAO::class);
        $planDao->method('get')->willReturn([
            'plan_id' => 1, 'plan_type' => 'TFSA', 'death_date' => null,
            'allow_negative_balance' => 1,
        ]);
        $glMapping = $this->createMock(GLMappingDAO::class);
        $glMapping->method('getCode')->willReturnMap([
            ['TFSA', 'investment_asset', '1234'],
            ['TFSA', 'funding_clearing', '5678'],
        ]);
        $poster = $this->createMock(JournalPostingService::class);
        $poster->method('postContribution')->willReturn(42);
        $contribDao = $this->createMock(ContributionDAO::class);
        $contribDao->method('create')->willReturn(7);
        $holdingDao = $this->createMock(HoldingDAO::class);
        $holdingDao->method('create')->willReturn(9);
        $securityDao = $this->createMock(SecurityDAO::class);
        $securityDao->method('getBySymbol')->willReturn(['security_id' => 3]);
        $invTransDao = $this->createMock(InvTransDAO::class);
        $invTransDao->expects($this->once())->method('create')->willReturn(11);

        $service = new PurchaseService($planDao, $glMapping, $poster, $contribDao, $holdingDao, $securityDao, $invTransDao);
        $dto = new PurchaseDTO([
            'plan_id'                  => 1,
            'security_id'              => 3,
            'symbol'                   => 'RY.TO',
            'quantity'                 => 10.0,
            'price'                    => 100.00,
            'amount'                   => 1000.00,
            'funding_account_code'     => '5678',
            'purchase_date'            => '2026-01-05',
            'allow_negative_balance'   => true,
        ]);
        $result = $service->create($dto);
        $this->assertTrue($result['success']);
        $this->assertSame(7, $result['purchase_id']);
        $this->assertSame(9, $result['holding_id']);
    }

    public function testRejectsLockedPlan(): void
    {
        $planDao = $this->createMock(PlanDAO::class);
        $planDao->method('get')->willReturn([
            'plan_id' => 1, 'plan_type' => 'TFSA', 'death_date' => '2026-01-01',
            'allow_negative_balance' => 0,
        ]);
        $glMapping = $this->createMock(GLMappingDAO::class);
        $poster = $this->createMock(JournalPostingService::class);
        $poster->expects($this->never())->method('postContribution');
        $contribDao = $this->createMock(ContributionDAO::class);
        $holdingDao = $this->createMock(HoldingDAO::class);
        $securityDao = $this->createMock(SecurityDAO::class);

        $service = new PurchaseService($planDao, $glMapping, $poster, $contribDao, $holdingDao, $securityDao);
        $dto = new PurchaseDTO([
            'plan_id' => 1, 'amount' => 100.00, 'funding_account_code' => '5678',
        ]);
        $result = $service->create($dto);
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('locked', $result['error']);
    }
}
