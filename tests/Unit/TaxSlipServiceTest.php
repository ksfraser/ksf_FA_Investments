<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Tests\Unit;

use ksfraser\FrontAccounting\Investments\Service\TaxSlipService;
use ksfraser\FrontAccounting\Investments\DAO\PlanDAO;
use ksfraser\FrontAccounting\Investments\DAO\ContributionDAO;
use ksfraser\FrontAccounting\Investments\DAO\WithdrawalDAO;
use ksfraser\FrontAccounting\Investments\DAO\IncomeDistributionDAO;
use Ksfraser\Investment\Engine\PlanTypeEngine;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-INV-037-001-001, UT-INV-038-001-001
 * @covers \ksfraser\FrontAccounting\Investments\Service\TaxSlipService
 */
class TaxSlipServiceTest extends TestCase
{
    public function testRRSPWithdrawalGeneratesT4RSP(): void
    {
        $planDao = $this->createMock(PlanDAO::class);
        $planDao->method('get')->willReturn([
            'plan_id' => 1, 'plan_type' => 'RRSP',
        ]);
        $engine = new PlanTypeEngine();
        $contribDao = $this->createMock(ContributionDAO::class);
        $contribDao->method('search')->willReturn([]);
        $withdrawalDao = $this->createMock(WithdrawalDAO::class);
        $withdrawalDao->method('search')->willReturn([
            ['gross' => 10000.00, 'withholding' => 2000.00],
        ]);
        $incomeDao = $this->createMock(IncomeDistributionDAO::class);
        $incomeDao->method('search')->willReturn([]);

        $service = new TaxSlipService($planDao, $contribDao, $withdrawalDao, $incomeDao, $engine);
        $result = $service->generateForPlan(1, 2026);
        $this->assertCount(1, $result['slips']);
        $this->assertSame('T4RSP', $result['slips'][0]['slip_type']);
        $this->assertSame(10000.00, $result['slips'][0]['boxes']['gross_withdrawal']);
        $this->assertSame(2000.00, $result['slips'][0]['boxes']['tax_withheld']);
    }

    public function testTFSANoSlip(): void
    {
        $planDao = $this->createMock(PlanDAO::class);
        $planDao->method('get')->willReturn([
            'plan_id' => 2, 'plan_type' => 'TFSA',
        ]);
        $engine = new PlanTypeEngine();
        $contribDao = $this->createMock(ContributionDAO::class);
        $contribDao->method('search')->willReturn([]);
        $withdrawalDao = $this->createMock(WithdrawalDAO::class);
        $withdrawalDao->method('search')->willReturn([]);
        $incomeDao = $this->createMock(IncomeDistributionDAO::class);
        $incomeDao->method('search')->willReturn([]);

        $service = new TaxSlipService($planDao, $contribDao, $withdrawalDao, $incomeDao, $engine);
        $result = $service->generateForPlan(2, 2026);
        $this->assertCount(0, $result['slips']);
    }

    public function testRRSPContributionReceipt(): void
    {
        $planDao = $this->createMock(PlanDAO::class);
        $planDao->method('get')->willReturn([
            'plan_id' => 1, 'plan_type' => 'RRSP',
        ]);
        $engine = new PlanTypeEngine();
        $contribDao = $this->createMock(ContributionDAO::class);
        $contribDao->method('search')->willReturn([
            ['deductible' => 5000.00],
            ['deductible' => 3000.00],
        ]);
        $withdrawalDao = $this->createMock(WithdrawalDAO::class);
        $withdrawalDao->method('search')->willReturn([]);
        $incomeDao = $this->createMock(IncomeDistributionDAO::class);
        $incomeDao->method('search')->willReturn([]);

        $service = new TaxSlipService($planDao, $contribDao, $withdrawalDao, $incomeDao, $engine);
        $result = $service->generateForPlan(1, 2026);
        $receipt = $result['slips'][0];
        $this->assertSame('RRSP_RECEIPT', $receipt['slip_type']);
        $this->assertSame(8000.00, $receipt['boxes']['deductible_contribution']);
        $this->assertSame(2, $receipt['boxes']['receipt_count']);
    }
}
