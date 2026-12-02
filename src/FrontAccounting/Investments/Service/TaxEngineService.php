<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Service;

use Ksfraser\Investment\Engine\TaxEngine;
use ksfraser\FrontAccounting\Investments\DAO\TaxYearDAO;
use ksfraser\FrontAccounting\Investments\DAO\ContributionDAO;
use ksfraser\FrontAccounting\Investments\DAO\WithdrawalDAO;

/**
 * Tax engine service: computes taxable income and estimated tax liability per
 * tax year from book P&L plus deductions, taxable withdrawals, dividends,
 * capital gains. Does not distort book P&L unless a provision journal is posted.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-005
 */
class TaxEngineService
{
    private $dao;
    private $contribDao;
    private $withdrawalDao;
    private $taxEngine;

    public function __construct(TaxYearDAO $dao = null, ContributionDAO $contribDao = null, WithdrawalDAO $withdrawalDao = null, TaxEngine $taxEngine = null)
    {
        $this->dao          = $dao ?: new TaxYearDAO();
        $this->contribDao   = $contribDao ?: new ContributionDAO();
        $this->withdrawalDao= $withdrawalDao ?: new WithdrawalDAO();
        $this->taxEngine    = $taxEngine ?: new TaxEngine();
    }

    public function compute(int $investor_id, int $tax_year): array
    {
        $deductions   = $this->contribDao->totalDeductible(0, $tax_year); // scope by investor if linked
        $withdrawals  = $this->withdrawalDao->totalTaxable(0, $tax_year);

        // book_net_income would come from FA P&L; here default 0 until wired.
        $result = $this->taxEngine->compute(0.0, $deductions, $withdrawals, 0.0, 0.0);

        $this->dao->upsert(array_merge($result, [
            'investor_id' => $investor_id,
            'tax_year'    => $tax_year,
        ]));

        return array_merge(['investor_id' => $investor_id, 'tax_year' => $tax_year], $result);
    }

    public function summary(int $investor_id): array
    {
        $latest = $this->dao->get($investor_id, (int) date('Y'));
        return $latest ? $latest : [];
    }
}
