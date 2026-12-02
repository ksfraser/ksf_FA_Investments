<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;

/**
 * SetupTabController — GL mapping and settings tab.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-002, FR-INV-012, FR-INV-008
 */
class SetupTabController extends AbstractTabController
{
    protected $perPage = 10;

    protected function getPkField(): string
    {
        return 'mapping_id';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'entity'      => 'gl_mapping',
            'table'       => TB_PREF . 'ksf_investment_gl_mapping',
            'label'       => _('GL Mapping'),
            'labelPlural' => _('GL Mappings'),
            'pk'          => 'mapping_id',
            'fields'      => [
                ['name' => 'plan_type',       'label' => _('Plan Type'),   'showInTable' => true,  'showInForm' => true],
                ['name' => 'role',            'label' => _('Role'),        'showInTable' => true,  'showInForm' => true],
                ['name' => 'gl_account_code', 'label' => _('GL Account'),  'showInTable' => true,  'showInForm' => true],
            ],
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
