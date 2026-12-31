<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Tests\Unit;

use ksfraser\FrontAccounting\Investments\Service\TaxEngineService;
use ksfraser\FrontAccounting\Investments\DAO\TaxYearDAO;
use ksfraser\FrontAccounting\Investments\DAO\ContributionDAO;
use ksfraser\FrontAccounting\Investments\DAO\WithdrawalDAO;
use Ksfraser\Investment\Engine\TaxEngine;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-INV-005-001-001
 * @covers \ksfraser\FrontAccounting\Investments\Service\TaxEngineService
 */
class TaxEngineServiceTest extends TestCase
{
    public function testComputeStoresTaxYear(): void
    {
        $dao = $this->createMock(TaxYearDAO::class);
        $dao->expects($this->once())->method('upsert')->with($this->arrayHasKey('taxable_income'));

        $contribDao = $this->createMock(ContributionDAO::class);
        $contribDao->method('totalDeductible')->willReturn(0.0);

        $withdrawalDao = $this->createMock(WithdrawalDAO::class);
        $withdrawalDao->method('totalTaxable')->willReturn(0.0);

        $service = new TaxEngineService($dao, $contribDao, $withdrawalDao, new TaxEngine());
        $result = $service->compute(1, 2026);
        $this->assertSame(1, $result['investor_id']);
        $this->assertSame(2026, $result['tax_year']);
    }
}
