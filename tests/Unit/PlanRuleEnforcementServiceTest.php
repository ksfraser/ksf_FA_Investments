<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Tests\Unit;

use ksfraser\FrontAccounting\Investments\Service\PlanRuleEnforcementService;
use ksfraser\FrontAccounting\Investments\DAO\PlanDAO;
use ksfraser\FrontAccounting\Investments\DAO\ContributionDAO;
use ksfraser\FrontAccounting\Investments\DAO\WithdrawalDAO;
use ksfraser\FrontAccounting\Investments\DAO\HoldingDAO;
use Ksfraser\Investment\Engine\PlanTypeEngine;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-INV-027-001-001
 * @covers \ksfraser\FrontAccounting\Investments\Service\PlanRuleEnforcementService
 */
class PlanRuleEnforcementServiceTest extends TestCase
{
    public function testRRIFMinimumWarning(): void
    {
        $planDao = $this->createMock(PlanDAO::class);
        $planDao->method('get')->willReturn([
            'plan_id' => 1, 'plan_type' => 'RRIF',
        ]);
        $contribDao = $this->createMock(ContributionDAO::class);
        $contribDao->method('totalDeductible')->willReturn(0.0);
        $withdrawalDao = $this->createMock(WithdrawalDAO::class);
        $withdrawalDao->method('totalTaxable')->willReturn(0.0);
        $holdingDao = $this->createMock(HoldingDAO::class);
        $holdingDao->method('search')->willReturn([
            ['market_value' => 100000.00, 'cost_basis' => 80000.00],
        ]);
        $engine = new PlanTypeEngine();

        $service = new PlanRuleEnforcementService($planDao, $contribDao, $withdrawalDao, $holdingDao, $engine);
        $result = $service->evaluate(1, 2026, 75);

        $this->assertCount(1, $result['warnings']);
        $this->assertStringContainsString('RRIF minimum', $result['warnings'][0]);
        $this->assertCount(0, $result['errors']);
    }

    public function testRRSPOverContributionError(): void
    {
        $planDao = $this->createMock(PlanDAO::class);
        $planDao->method('get')->willReturn([
            'plan_id' => 1, 'plan_type' => 'RRSP',
        ]);
        $contribDao = $this->createMock(ContributionDAO::class);
        $contribDao->method('totalDeductible')->willReturn(20000.0); // over 15000 limit
        $withdrawalDao = $this->createMock(WithdrawalDAO::class);
        $withdrawalDao->method('totalTaxable')->willReturn(0.0);
        $holdingDao = $this->createMock(HoldingDAO::class);
        $engine = $this->createMock(PlanTypeEngine::class);
        $engine->method('get')->willReturn(new \Ksfraser\Investment\VO\PlanType([
            'code' => 'RRSP',
            'name' => 'RRSP',
            'tax_deductible_contributions' => true,
            'annual_contribution_limit' => 15000.0,
            'lifetime_limit' => 0.0,
        ]));

        $service = new PlanRuleEnforcementService($planDao, $contribDao, $withdrawalDao, $holdingDao, $engine);
        $result = $service->evaluate(1, 2026, 60);

        $this->assertCount(0, $result['warnings']);
        $this->assertCount(1, $result['errors']);
        $this->assertStringContainsString('annual contribution limit', $result['errors'][0]);
    }

    public function testLockedInWithdrawalWarning(): void
    {
        $planDao = $this->createMock(PlanDAO::class);
        $planDao->method('get')->willReturn([
            'plan_id' => 1, 'plan_type' => 'LIRA',
        ]);
        $contribDao = $this->createMock(ContributionDAO::class);
        $contribDao->method('totalDeductible')->willReturn(0.0);
        $withdrawalDao = $this->createMock(WithdrawalDAO::class);
        $withdrawalDao->method('totalTaxable')->willReturn(5000.0);
        $holdingDao = $this->createMock(HoldingDAO::class);
        $engine = new PlanTypeEngine();

        $service = new PlanRuleEnforcementService($planDao, $contribDao, $withdrawalDao, $holdingDao, $engine);
        $result = $service->evaluate(1, 2026, 50);

        $this->assertCount(1, $result['warnings']);
        $this->assertStringContainsString('Locked-in plan', $result['warnings'][0]);
    }
}
