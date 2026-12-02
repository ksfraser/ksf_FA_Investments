<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Tests\Unit;

use ksfraser\FrontAccounting\Investments\Service\TransferService;
use ksfraser\FrontAccounting\Investments\DAO\PlanDAO;
use ksfraser\FrontAccounting\Investments\DAO\GLMappingDAO;
use ksfraser\FrontAccounting\Investments\DAO\HoldingDAO;
use ksfraser\FrontAccounting\Investments\DAO\SecurityDAO;
use ksfraser\FrontAccounting\Investments\DAO\InvTransDAO;
use ksfraser\FrontAccounting\Investments\Service\JournalPostingService;
use ksfraser\FrontAccounting\Investments\DTO\TransferDTO;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-INV-020-001-001
 * @covers \ksfraser\FrontAccounting\Investments\Service\TransferService
 */
class TransferServiceTest extends TestCase
{
    public function testSameTypeTransferMovesHoldingNoTaxableEvent(): void
    {
        $planDao = $this->createMock(PlanDAO::class);
        $planDao->method('get')->willReturnMap([
            [1, ['plan_id' => 1, 'plan_type' => 'TFSA', 'investor_id' => 7, 'death_date' => null]],
            [2, ['plan_id' => 2, 'plan_type' => 'TFSA', 'investor_id' => 7, 'death_date' => null]],
        ]);
        $glMapping = $this->createMock(GLMappingDAO::class);
        $glMapping->method('getCode')->willReturnMap([
            ['TFSA', 'investment_asset', '1234'],
            ['TFSA', 'funding_clearing', '5678'],
        ]);
        $holdingDao = $this->createMock(HoldingDAO::class);
        $holdingDao->method('search')->willReturnCallback(function (array $criteria) {
            if ((int) ($criteria['plan_id'] ?? 0) === 1) {
                return [[
                    'holding_id' => 9, 'plan_id' => 1, 'security_id' => 3,
                    'quantity' => 100.0, 'cost_basis_per_unit' => 10.0,
                    'cost_basis' => 1000.0, 'market_price' => 12.0,
                ]];
            }
            return [];
        });
        $holdingDao->expects($this->once())->method('update')->willReturnCallback(function () {
            return true;
        });
        $holdingDao->expects($this->once())->method('create');
        $poster = $this->createMock(JournalPostingService::class);
        $poster->method('postJournal')->willReturnCallback(function () {
            static $n = 100;
            return ++$n;
        });
        $securityDao = $this->createMock(SecurityDAO::class);
        $invTransDao = $this->createMock(InvTransDAO::class);
        $invTransDao->expects($this->exactly(2))->method('create')->willReturnCallback(function () {
            static $n = 100;
            return ++$n;
        });

        $service = new TransferService($planDao, $glMapping, $poster, $holdingDao, $securityDao, $invTransDao);
        $dto = new TransferDTO([
            'source_plan_id' => 1, 'destination_plan_id' => 2, 'security_id' => 3,
            'symbol' => 'RY.TO', 'quantity' => 20.0, 'price' => 12.0,
            'transfer_value' => 240.0, 'transfer_date' => '2026-01-07',
        ]);
        $result = $service->create($dto);
        $this->assertTrue($result['success']);
        $this->assertFalse($result['taxable_event']); // same type TFSA->TFSA
    }

    public function testCrossTypeTransferIsTaxableEvent(): void
    {
        $planDao = $this->createMock(PlanDAO::class);
        $planDao->method('get')->willReturnMap([
            [1, ['plan_id' => 1, 'plan_type' => 'RRSP', 'investor_id' => 7, 'death_date' => null]],
            [2, ['plan_id' => 2, 'plan_type' => 'TFSA', 'investor_id' => 7, 'death_date' => null]],
        ]);
        $glMapping = $this->createMock(GLMappingDAO::class);
        $glMapping->method('getCode')->willReturn('1234');
        $holdingDao = $this->createMock(HoldingDAO::class);
        $holdingDao->method('search')->willReturn([[
            'holding_id' => 9, 'plan_id' => 1, 'security_id' => 3,
            'quantity' => 100.0, 'cost_basis_per_unit' => 10.0,
            'cost_basis' => 1000.0, 'market_price' => 12.0,
        ]]);
        $holdingDao->expects($this->exactly(2))->method('update')->willReturnCallback(function () {
            return true;
        });
        $poster = $this->createMock(JournalPostingService::class);
        $poster->method('postJournal')->willReturnCallback(function () {
            static $n = 200;
            return ++$n;
        });
        $securityDao = $this->createMock(SecurityDAO::class);
        $invTransDao = $this->createMock(InvTransDAO::class);
        $invTransDao->expects($this->exactly(2))->method('create')->willReturnCallback(function () {
            static $n = 100;
            return ++$n;
        });

        $service = new TransferService($planDao, $glMapping, $poster, $holdingDao, $securityDao, $invTransDao);
        $dto = new TransferDTO([
            'source_plan_id' => 1, 'destination_plan_id' => 2, 'security_id' => 3,
            'symbol' => 'RY.TO', 'quantity' => 20.0, 'price' => 12.0,
            'transfer_value' => 240.0, 'transfer_date' => '2026-01-07',
        ]);
        $result = $service->create($dto);
        $this->assertTrue($result['success']);
        $this->assertTrue($result['taxable_event']); // RRSP->TFSA cross type
    }

    public function testTransferRejectsInsufficientSourceQuantity(): void
    {
        $planDao = $this->createMock(PlanDAO::class);
        $planDao->method('get')->willReturnMap([
            [1, ['plan_id' => 1, 'plan_type' => 'TFSA', 'investor_id' => 7, 'death_date' => null]],
            [2, ['plan_id' => 2, 'plan_type' => 'TFSA', 'investor_id' => 7, 'death_date' => null]],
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
        $securityDao = $this->createMock(SecurityDAO::class);
        $invTransDao = $this->createMock(InvTransDAO::class);
        $invTransDao->expects($this->never())->method('create');

        $service = new TransferService($planDao, $glMapping, $poster, $holdingDao, $securityDao, $invTransDao);
        $dto = new TransferDTO([
            'source_plan_id' => 1, 'destination_plan_id' => 2, 'security_id' => 3,
            'symbol' => 'RY.TO', 'quantity' => 20.0, 'price' => 12.0,
            'transfer_value' => 240.0, 'transfer_date' => '2026-01-07',
        ]);
        $result = $service->create($dto);
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Insufficient source quantity', $result['error']);
    }
}
