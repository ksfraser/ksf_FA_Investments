<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;
use ksfraser\FrontAccounting\Investments\Service\SegregatedFundService;

/**
 * SegregatedFundTabController - Segregated funds with insurance guarantees,
 * reset features, insurance wrapper.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-033
 */
class SegregatedFundTabController extends AbstractTabController
{
    protected $perPage = 10;

    protected function getPkField(): string
    {
        return 'sf_id';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'entity'      => 'segregated_fund',
            'table'       => TB_PREF . 'ksf_investment_segregated_funds',
            'label'       => _('Segregated Fund'),
            'labelPlural' => _('Segregated Funds'),
            'pk'          => 'sf_id',
            'fields'      => [
                ['name' => 'plan_id',                'label' => _('Plan'),      'showInTable' => true,  'showInForm' => true],
                ['name' => 'fund_name',              'label' => _('Fund Name'), 'showInTable' => true,  'showInForm' => true],
                ['name' => 'insurance_company',      'label' => _('Insurer'),   'showInTable' => true,  'showInForm' => true],
                ['name' => 'maturity_guarantee_pct', 'label' => _('Maturity Guar. %'), 'showInTable' => true,  'showInForm' => true],
                ['name' => 'death_benefit_guarantee_pct','label'=> _('Death Benefit Guar. %'),'showInTable' => true,'showInForm' => true],
                ['name' => 'reset_feature',          'label' => _('Reset Feature'),'showInTable' => true,  'showInForm' => true],
                ['name' => 'maturity_date',          'label' => _('Maturity Date'),'showInTable' => true,  'showInForm' => true],
                ['name' => 'current_value',          'label' => _('Value'),     'showInTable' => true,  'showInForm' => true],
                ['name' => 'guaranteed_value',       'label' => _('Guaranteed'),'showInTable' => true,  'showInForm' => false],
                ['name' => 'status',                 'label' => _('Status'),    'showInTable' => true,  'showInForm' => true],
            ],
            'fk_ddls'   => [],
            'ddlHooks'  => [],
            'tableSettings' => [],
        ];
    }

    protected function listRows(int $page, int $perPage): array
    {
        $service = new SegregatedFundService();
        $planId = isset($_GET['plan_id']) ? (int) $_GET['plan_id'] : 0;
        return $service->getPlanFunds($planId);
    }

    protected function countRows(): int
    {
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\SegregatedFundDAO();
        return $dao->countAll();
    }

    protected function findRecord(string $pk): ?array
    {
        return null;
    }

    protected function createRecord(array $data)
    {
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\SegregatedFundDAO();
        $dto = new \ksfraser\FrontAccounting\Investments\DTO\SegregatedFundDTO($data);
        return $dao->create($dto);
    }

    protected function updateRecord(string $pk, array $data): void
    {
    }

    protected function deleteRecord(string $pk): void
    {
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\SegregatedFundDAO();
        $dao->delete((int) $pk);
    }

    /**
     * Get plan summary for segregated funds.
     *
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-033
     */
    public function getPlanSummary(int $planId): array
    {
        $service = new SegregatedFundService();
        return $service->getPlanSummary($planId);
    }
}
