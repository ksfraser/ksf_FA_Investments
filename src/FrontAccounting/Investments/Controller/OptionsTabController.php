<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;
use ksfraser\FrontAccounting\Investments\Service\OptionService;

/**
 * OptionsTabController - Options tracking with intrinsic value calculations.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-034
 */
class OptionsTabController extends AbstractTabController
{
    protected $perPage = 10;

    protected function getPkField(): string
    {
        return 'option_id';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'entity'      => 'option',
            'table'       => TB_PREF . 'ksf_investment_options',
            'label'       => _('Option'),
            'labelPlural' => _('Options'),
            'pk'          => 'option_id',
            'fields'      => [
                ['name' => 'plan_id',       'label' => _('Plan'),      'showInTable' => true,  'showInForm' => true],
                ['name' => 'symbol',        'label' => _('Underlying'),'showInTable' => true,  'showInForm' => true],
                ['name' => 'option_type',   'label' => _('Type'),      'showInTable' => true,  'showInForm' => true],
                ['name' => 'position_type', 'label' => _('Position'),  'showInTable' => true,  'showInForm' => true],
                ['name' => 'strike_price',  'label' => _('Strike'),    'showInTable' => true,  'showInForm' => true],
                ['name' => 'expiry_date',   'label' => _('Expiry'),    'showInTable' => true,  'showInForm' => true],
                ['name' => 'contract_size', 'label' => _('Size'),      'showInTable' => true,  'showInForm' => true],
                ['name' => 'number_of_contracts','label'=> _('Contracts'),'showInTable' => true,  'showInForm' => true],
                ['name' => 'premium_paid_per_contract','label'=> _('Premium'),'showInTable' => true,  'showInForm' => true],
                ['name' => 'contract_value','label' => _('Value'),     'showInTable' => true,  'showInForm' => false],
                ['name' => 'unrealized_pnl','label' => _('P&L'),       'showInTable' => true,  'showInForm' => false],
                ['name' => 'status',        'label' => _('Status'),    'showInTable' => true,  'showInForm' => true],
            ],
            'fk_ddls'   => [],
            'ddlHooks'  => [],
            'tableSettings' => [],
        ];
    }

    protected function listRows(int $page, int $perPage): array
    {
        $service = new OptionService();
        $planId = isset($_GET['plan_id']) ? (int) $_GET['plan_id'] : 0;
        return $service->getPlanOptions($planId);
    }

    protected function countRows(): int
    {
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\OptionDAO();
        return $dao->countAll();
    }

    protected function findRecord(string $pk): ?array
    {
        return null;
    }

    protected function createRecord(array $data)
    {
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\OptionDAO();
        $dto = new \ksfraser\FrontAccounting\Investments\DTO\OptionDTO($data);
        return $dao->create($dto);
    }

    protected function updateRecord(string $pk, array $data): void
    {
    }

    protected function deleteRecord(string $pk): void
    {
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\OptionDAO();
        $dao->delete((int) $pk);
    }

    /**
     * Get plan summary for options.
     *
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-034
     */
    public function getPlanSummary(int $planId): array
    {
        $service = new OptionService();
        return $service->getPlanSummary($planId);
    }
}
