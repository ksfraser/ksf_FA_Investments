<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Tests\Unit;

use ksfraser\FrontAccounting\Investments\Service\CanadianTaxService;
use ksfraser\FrontAccounting\Investments\DAO\HBPLLPTransactionDAO;
use ksfraser\FrontAccounting\Investments\DAO\DeathEventDAO;
use ksfraser\FrontAccounting\Investments\DTO\HBPLLPTransactionDTO;
use ksfraser\FrontAccounting\Investments\DTO\DeathEventDTO;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-INV-035-001-001, UT-INV-036-001-001
 * @covers \ksfraser\FrontAccounting\Investments\Service\CanadianTaxService
 */
class CanadianTaxServiceTest extends TestCase
{
    public function testRecordHBPWithdrawal(): void
    {
        $dao = $this->createMock(HBPLLPTransactionDAO::class);
        $dao->expects($this->once())->method('create')->willReturn(1);
        $service = new CanadianTaxService($dao, null);

        $dto = new HBPLLPTransactionDTO([
            'plan_id' => 1, 'owner_id' => 1, 'program_type' => 'HBP',
            'withdrawal_date' => '2026-01-15', 'withdrawal_amount' => 20000.00,
        ]);
        $result = $service->recordWithdrawal($dto);

        $this->assertTrue($result['success']);
        $this->assertSame(1, $result['hl_id']);
        $this->assertSame(2028, $result['repayment_start_year']); // 2026 + 2
        $this->assertSame(15, $result['repayment_period_years']); // HBP = 15 years
        $this->assertSame(1333.33, $result['annual_repayment_amount']); // 20000/15
    }

    public function testRecordLLPWithdrawal(): void
    {
        $dao = $this->createMock(HBPLLPTransactionDAO::class);
        $dao->expects($this->once())->method('create')->willReturn(2);
        $service = new CanadianTaxService($dao, null);

        $dto = new HBPLLPTransactionDTO([
            'plan_id' => 1, 'owner_id' => 1, 'program_type' => 'LLP',
            'withdrawal_date' => '2026-01-15', 'withdrawal_amount' => 10000.00,
        ]);
        $result = $service->recordWithdrawal($dto);

        $this->assertTrue($result['success']);
        $this->assertSame(10, $result['repayment_period_years']); // LLP = 10 years
        $this->assertSame(1000.00, $result['annual_repayment_amount']); // 10000/10
    }

    public function testRecordDeathNoSpousalRollover(): void
    {
        $dao = $this->createMock(DeathEventDAO::class);
        $dao->expects($this->once())->method('create')->willReturn(1);
        $service = new CanadianTaxService(null, $dao);

        $dto = new DeathEventDTO([
            'plan_id' => 1, 'owner_id' => 1, 'date_of_death' => '2026-06-01',
            'deemed_disposition_amount' => 500000.00,
            'capital_gain_on_death' => 200000.00,
            'spousal_rollover' => false,
        ]);
        $result = $service->recordDeath($dto);

        $this->assertTrue($result['success']);
        $this->assertSame(1, $result['event_id']);
        $this->assertSame(500000.00, $result['deemed_disposition_amount']);
        $this->assertSame(200000.00, $result['capital_gain_on_death']);
        $this->assertFalse($result['spousal_rollover_applied']);
        $this->assertSame(200000.00, $result['taxable_on_death']); // full gain taxable
        $this->assertSame(500000.00, $result['estate_inclusion_amount']);
    }

    public function testRecordDeathWithSpousalRollover(): void
    {
        $dao = $this->createMock(DeathEventDAO::class);
        $dao->expects($this->once())->method('create')->willReturn(2);
        $service = new CanadianTaxService(null, $dao);

        $dto = new DeathEventDTO([
            'plan_id' => 1, 'owner_id' => 1, 'date_of_death' => '2026-06-01',
            'deemed_disposition_amount' => 500000.00,
            'capital_gain_on_death' => 200000.00,
            'spousal_rollover' => true,
            'spouse_crm_person_id' => 2,
        ]);
        $result = $service->recordDeath($dto);

        $this->assertTrue($result['success']);
        $this->assertTrue($result['spousal_rollover_applied']);
        $this->assertSame(0.00, $result['taxable_on_death']); // no tax on rollover
        $this->assertSame(0.00, $result['estate_inclusion_amount']); // no estate inclusion
    }
}
