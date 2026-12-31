<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;
use ksfraser\FrontAccounting\Investments\Service\FixedIncomeService;

/**
 * BondTabController - Bond tracking with YTM and duration calculations.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-031
 */
class BondTabController extends AbstractTabController
{
    protected $perPage = 10;

    protected function getPkField(): string
    {
        return 'bond_id';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'entity'      => 'bond',
            'table'       => TB_PREF . 'ksf_investment_bonds',
            'label'       => _('Bond'),
            'labelPlural' => _('Bonds'),
            'pk'          => 'bond_id',
            'fields'      => [
                ['name' => 'plan_id',         'label' => _('Plan'),      'showInTable' => true,  'showInForm' => true],
                ['name' => 'issuer',          'label' => _('Issuer'),    'showInTable' => true,  'showInForm' => true],
                ['name' => 'issuer_type',     'label' => _('Type'),      'showInTable' => true,  'showInForm' => true],
                ['name' => 'face_value',      'label' => _('Face Value'),'showInTable' => true,  'showInForm' => true],
                ['name' => 'coupon_rate',     'label' => _('Coupon %'),  'showInTable' => true,  'showInForm' => true],
                ['name' => 'issue_date',      'label' => _('Issue Date'),'showInTable' => true,  'showInForm' => true],
                ['name' => 'maturity_date',   'label' => _('Maturity'),  'showInTable' => true,  'showInForm' => true],
                ['name' => 'credit_rating',   'label' => _('Rating'),    'showInTable' => true,  'showInForm' => true],
                ['name' => 'current_market_value','label'=> _('Value'), 'showInTable' => true,  'showInForm' => false],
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
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\BondDAO();
        $rows = $dao->search([], $perPage, ($page - 1) * $perPage);
        foreach ($rows as &$row) {
            $ytm = $service->calculateYTM($row);
            $row['ytm'] = $ytm['approx_ytm'];
            $row['duration'] = $service->calculateDuration($bond = $row)['duration_years'];
        }
        return $rows;
    }

    protected function countRows(): int
    {
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\BondDAO();
        return $dao->countAll();
    }

    protected function findRecord(string $pk): ?array
    {
        return null;
    }

    protected function createRecord(array $data)
    {
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\BondDAO();
        $dto = new \ksfraser\FrontAccounting\Investments\DTO\BondDTO($data);
        return $dao->create($dto);
    }

    protected function updateRecord(string $pk, array $data): void
    {
    }

    protected function deleteRecord(string $pk): void
    {
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\BondDAO();
        $dao->delete((int) $pk);
    }

    /**
     * Get bond yields for a plan.
     *
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-031
     */
    public function getPlanYields(int $planId): array
    {
        $service = new FixedIncomeService();
        return $service->getBondYields($planId);
    }
}
