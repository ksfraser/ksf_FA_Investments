<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;
use ksfraser\FrontAccounting\Investments\Service\PlanService;
use ksfraser\FrontAccounting\Investments\DTO\PlanDTO;

/**
 * PlansTabController — CRUD tab for investment plans.
 *
 * Delegates data access to PlanService. Renders summary table above and entry
 * form below per AbstractTabController SRP layout.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-001, FR-INV-008
 */
class PlansTabController extends AbstractTabController
{
    protected $perPage = 10;

    protected function getPkField(): string
    {
        return 'plan_id';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'entity'      => 'plan',
            'table'       => TB_PREF . 'ksf_investment_plans',
            'label'       => _('Investment Plan'),
            'labelPlural' => _('Investment Plans'),
            'pk'          => 'plan_id',
            'fields'      => [
                ['name' => 'plan_type',     'label' => _('Plan Type'),       'showInTable' => true,  'showInForm' => true],
                ['name' => 'account_number','label' => _('Account Number'),  'showInTable' => true,  'showInForm' => true],
                ['name' => 'open_date',     'label' => _('Open Date'),       'showInTable' => true,  'showInForm' => true],
                ['name' => 'status',        'label' => _('Status'),          'showInTable' => true,  'showInForm' => true],
                ['name' => 'track_securities','label'=> _('Track Securities'),'showInTable' => true, 'showInForm' => true],
            ],
            'fk_ddls'   => [],
            'ddlHooks'  => [],
            'tableSettings' => [],
        ];
    }

    protected function listRows(int $page, int $perPage): array
    {
        $service = new PlanService();
        return $service->search([], $perPage, ($page - 1) * $perPage);
    }

    protected function countRows(): int
    {
        $service = new PlanService();
        return $service->countAll();
    }

    protected function findRecord(string $pk): ?array
    {
        $service = new PlanService();
        return $service->get((int) $pk);
    }

    protected function createRecord(array $data)
    {
        $service = new PlanService();
        $dto = new PlanDTO($data);
        $result = $service->create($dto);
        return isset($result['plan_id']) ? (int) $result['plan_id'] : 0;
    }

    protected function updateRecord(string $pk, array $data): void
    {
        $service = new PlanService();
        $dto = new PlanDTO(array_merge($data, ['plan_id' => (int) $pk]));
        $service->update($dto);
    }

    protected function deleteRecord(string $pk): void
    {
        $service = new PlanService();
        $service->delete((int) $pk);
    }
}
