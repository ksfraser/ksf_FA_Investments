<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;

/**
 * DashboardTabController — read-only dashboard tab.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-008
 */
class DashboardTabController extends AbstractTabController
{
    protected $perPage = 10;

    protected function getPkField(): string
    {
        return 'plan_id';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'entity'      => 'dashboard',
            'table'       => TB_PREF . 'ksf_investment_plans',
            'label'       => _('Dashboard'),
            'labelPlural' => _('Dashboard'),
            'pk'          => 'plan_id',
            'fields'      => [],
            'fk_ddls'   => [],
            'ddlHooks'  => [],
            'tableSettings' => [],
        ];
    }

    protected function listRows(int $page, int $perPage): array
    {
        return [];
    }

    protected function countRows(): int
    {
        return 0;
    }

    protected function findRecord(string $pk): ?array
    {
        return null;
    }

    protected function createRecord(array $data)
    {
        return 0;
    }

    protected function updateRecord(string $pk, array $data): void
    {
    }

    protected function deleteRecord(string $pk): void
    {
    }
}
