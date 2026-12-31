<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Tests\Unit;

use ksfraser\FrontAccounting\Investments\DAO\SecurityPriceDAO;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-INV-022-001-001
 * @covers \ksfraser\FrontAccounting\Investments\DAO\SecurityPriceDAO
 */
class SecurityPriceTest extends TestCase
{
    public function testUpsertReturnsTrue(): void
    {
        $dao = new SecurityPriceDAO();
        $this->assertTrue($dao->upsert('RY.TO', '2026-01-06', 125.50, 'yfinance'));
    }

    public function testGetLatestPriceBySymbolReturnsFalseWhenEmpty(): void
    {
        $dao = new SecurityPriceDAO();
        $this->assertNull($dao->getLatest('RY.TO'));
    }

    public function testGetPriceHistoryReturnsArray(): void
    {
        $dao = new SecurityPriceDAO();
        $this->assertIsArray($dao->getHistory('RY.TO', 30));
    }
}
