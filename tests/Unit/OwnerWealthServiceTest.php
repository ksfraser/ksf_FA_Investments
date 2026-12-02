<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Tests\Unit;

use ksfraser\FrontAccounting\Investments\Service\OwnerWealthService;
use ksfraser\FrontAccounting\Investments\DAO\OwnerDAO;
use ksfraser\FrontAccounting\Investments\DAO\PlanDAO;
use ksfraser\FrontAccounting\Investments\DAO\HoldingDAO;
use ksfraser\FrontAccounting\Investments\DAO\SecurityDAO;
use ksfraser\FrontAccounting\Investments\DAO\ContributionDAO;
use ksfraser\FrontAccounting\Investments\DAO\WithdrawalDAO;
use ksfraser\FrontAccounting\Investments\DAO\IncomeDistributionDAO;
use ksfraser\FrontAccounting\Investments\DAO\FeeDAO;
use ksfraser\FrontAccounting\Investments\DAO\TaxYearDAO;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-INV-029-001-001
 * @covers \ksfraser\FrontAccounting\Investments\Service\OwnerWealthService
 */
class OwnerWealthServiceTest extends TestCase
{
    public function testWealthSummaryAggregatesPlans(): void
    {
        $ownerDao = $this->createMock(OwnerDAO::class);
        $ownerDao->method('get')->willReturn([
            'owner_id' => 1, 'owner_name' => 'Alice Smith', 'crm_person_id' => 7,
            'debtor_no' => null, 'household_id' => '', 'tax_province' => 'ON',
        ]);
        $planDao = $this->createMock(PlanDAO::class);
        $planDao->method('search')->willReturnCallback(function () {
            return [
                ['plan_id' => 1, 'plan_type' => 'TFSA', 'crm_person_id' => 7],
                ['plan_id' => 2, 'plan_type' => 'RRSP', 'crm_person_id' => 7],
            ];
        });
        $holdingDao = $this->createMock(HoldingDAO::class);
        $holdingDao->method('search')->willReturnCallback(function ($criteria) {
            static $callCount = 0;
            $callCount++;
            error_log("holdingDao->search called #$callCount with plan_id=" . var_export($criteria['plan_id'] ?? 'none', true));
            return [
                ['holding_id' => $callCount, 'plan_id' => $criteria['plan_id'], 'security_id' => 3,
                 'quantity' => 100.0, 'cost_basis_per_unit' => 10.0,
                 'cost_basis' => 40000.0, 'market_price' => 12.0,
                 'market_value' => 50000.00],
            ];
        });
        $securityDao = $this->createMock(SecurityDAO::class);
        $contribDao = $this->createMock(ContributionDAO::class);
        $contribDao->method('totalDeductible')->willReturn(0.0);
        $withdrawalDao = $this->createMock(WithdrawalDAO::class);
        $withdrawalDao->method('totalTaxable')->willReturn(0.0);
        $incomeDao = $this->createMock(IncomeDistributionDAO::class);
        $incomeDao->method('totalsByPlanAndYear')->willReturn([
            'gross' => 0.0, 'withholding' => 0.0, 'net' => 0.0, 'foreign_tax' => 0.0,
        ]);
        $feeDao = $this->createMock(FeeDAO::class);
        $feeDao->method('totalsByPlanAndYear')->willReturn([
            'fee_amount' => 0.0, 'tax_amount' => 0.0, 'net_amount' => 0.0,
        ]);
        $taxYearDao = $this->createMock(TaxYearDAO::class);
        $taxYearDao->method('get')->willReturn(null);

        $service = new OwnerWealthService(
            $ownerDao, $planDao, $holdingDao, $securityDao,
            $contribDao, $withdrawalDao, $incomeDao, $feeDao, $taxYearDao
        );
        $vo = $service->wealthSummary(1, 2026);
        $this->assertSame(2, $vo->plan_count);
        $this->assertSame(100000.00, $vo->total_market_value);
        $this->assertSame(80000.00, $vo->total_cost_basis);
        $this->assertSame(20000.00, $vo->total_unrealized_gain_loss);
        $this->assertSame(50000.00, $vo->tfsa_value);
        $this->assertSame(50000.00, $vo->rsp_value);
    }

    public function testListOwnerSummariesSortedByValue(): void
    {
        $ownerDao = $this->createMock(OwnerDAO::class);
        $ownerDao->method('search')->willReturn([
            ['owner_id' => 1, 'owner_name' => 'Alice'],
            ['owner_id' => 2, 'owner_name' => 'Bob'],
        ]);
        $ownerDao->method('get')->willReturnMap([
            [1, ['owner_id' => 1, 'owner_name' => 'Alice', 'crm_person_id' => 7]],
            [2, ['owner_id' => 2, 'owner_name' => 'Bob', 'crm_person_id' => 8]],
        ]);
        $planDao = $this->createMock(PlanDAO::class);
        $planDao->method('search')->willReturnCallback(function () {
            return [];
        });
        $holdingDao = $this->createMock(HoldingDAO::class);
        $holdingDao->method('search')->willReturnCallback(function () {
            return [];
        });
        $securityDao = $this->createMock(SecurityDAO::class);
        $contribDao = $this->createMock(ContributionDAO::class);
        $contribDao->method('totalDeductible')->willReturn(0.0);
        $withdrawalDao = $this->createMock(WithdrawalDAO::class);
        $withdrawalDao->method('totalTaxable')->willReturn(0.0);
        $incomeDao = $this->createMock(IncomeDistributionDAO::class);
        $incomeDao->method('totalsByPlanAndYear')->willReturn([
            'gross' => 0.0, 'withholding' => 0.0, 'net' => 0.0, 'foreign_tax' => 0.0,
        ]);
        $feeDao = $this->createMock(FeeDAO::class);
        $feeDao->method('totalsByPlanAndYear')->willReturn([
            'fee_amount' => 0.0, 'tax_amount' => 0.0, 'net_amount' => 0.0,
        ]);
        $taxYearDao = $this->createMock(TaxYearDAO::class);
        $taxYearDao->method('get')->willReturn(null);

        $service = new OwnerWealthService(
            $ownerDao, $planDao, $holdingDao, $securityDao,
            $contribDao, $withdrawalDao, $incomeDao, $feeDao, $taxYearDao
        );
        $summaries = $service->listOwnerSummaries(2026);
        $this->assertCount(2, $summaries);
        $this->assertSame('Alice', $summaries[0]['owner_name']);
        $this->assertSame('Bob', $summaries[1]['owner_name']);
    }
}
