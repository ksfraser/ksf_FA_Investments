<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;
use ksfraser\FrontAccounting\Investments\Service\FixedIncomeService;

/**
 * FixedIncomeTabController - GICs / T-Bills / GIAs / Bonds with accrued
 * interest and yield-to-maturity calculations.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-031
 */
class FixedIncomeTabController extends AbstractTabController
{
    protected $perPage = 10;

    protected function getPkField(): string
    {
        return 'gi_id';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'entity'      => 'guaranteed_investment',
            'table'       => TB_PREF . 'ksf_investment_guaranteed_investments',
            'label'       => _('Guaranteed Investment'),
            'labelPlural' => _('Guaranteed Investments'),
            'pk'          => 'gi_id',
            'fields'      => [
                ['name' => 'plan_id',         'label' => _('Plan'),       'showInTable' => true,  'showInForm' => true],
                ['name' => 'institution',     'label' => _('Institution'),'showInTable' => true,  'showInForm' => true],
                ['name' => 'investment_type', 'label' => _('Type'),      'showInTable' => true,  'showInForm' => true],
                ['name' => 'principal_amount','label' => _('Principal'), 'showInTable' => true,  'showInForm' => true],
                ['name' => 'interest_rate',   'label' => _('Rate'),      'showInTable' => true,  'showInForm' => true],
                ['name' => 'issue_date',      'label' => _('Issue Date'),'showInTable' => true,  'showInForm' => true],
                ['name' => 'maturity_date',   'label' => _('Maturity'),  'showInTable' => true,  'showInForm' => true],
                ['name' => 'current_value',   'label' => _('Value'),     'showInTable' => true,  'showInForm' => false],
                ['name' => 'status',          'label' => _('Status'),    'showInTable' => true,  'showInForm' => true],
            ],
            'fk_ddls'   => [],
            'ddlHooks'  => [],
            'tableSettings' => [],
        ];
    }

    protected function listRows(int $page, int $perPage): array
    {
        $service = new FixedIncomeService();
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\GuaranteedInvestmentDAO();
        $rows = $dao->search([], $perPage, ($page - 1) * $perPage);
        $asOfDate = date('Y-m-d');
        foreach ($rows as &$row) {
            $accrual = $service->calculateAccruedInterest($row, $asOfDate);
            $row['accrued_interest'] = $accrual['accrued_interest'];
            $row['current_value'] = $accrual['current_value'];
        }
        return $rows;
    }

    protected function countRows(): int
    {
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\GuaranteedInvestmentDAO();
        return $dao->countAll();
    }

    protected function findRecord(string $pk): ?array
    {
        return null;
    }

    protected function createRecord(array $data)
    {
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\GuaranteedInvestmentDAO();
        $dto = new \ksfraser\FrontAccounting\Investments\DTO\GuaranteedInvestmentDTO($data);
        return $dao->create($dto);
    }

    protected function updateRecord(string $pk, array $data): void
    {
    }

    protected function deleteRecord(string $pk): void
    {
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\GuaranteedInvestmentDAO();
        $dao->delete((int) $pk);
    }

    /**
     * Get accrued interest for all GICs in a plan.
     *
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-031
     */
    public function getPlanAccruals(int $planId, string $asOfDate = null): array
    {
        $service = new FixedIncomeService();
        return $service->getGIAccruals($planId, $asOfDate ?? date('Y-m-d'));
    }
}
