<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;
use ksfraser\FrontAccounting\Investments\Service\SecurityService;
use ksfraser\FrontAccounting\Investments\DTO\SecurityDTO;

/**
 * SecuritiesTabController — CRUD tab for securities/assets.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-006, FR-INV-008
 */
class SecuritiesTabController extends AbstractTabController
{
    protected $perPage = 10;

    protected function getPkField(): string
    {
        return 'security_id';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'entity'      => 'security',
            'table'       => TB_PREF . 'ksf_investment_securities',
            'label'       => _('Security'),
            'labelPlural' => _('Securities'),
            'pk'          => 'security_id',
            'fields'      => [
                ['name' => 'symbol',         'label' => _('Symbol'),       'showInTable' => true,  'showInForm' => true],
                ['name' => 'fund_code',      'label' => _('Fund Code'),    'showInTable' => true,  'showInForm' => true],
                ['name' => 'name',           'label' => _('Name'),         'showInTable' => true,  'showInForm' => true],
                ['name' => 'asset_class',    'label' => _('Asset Class'),  'showInTable' => true,  'showInForm' => true],
                ['name' => 'valuation_method','label'=> _('Valuation'),    'showInTable' => false, 'showInForm' => true],
                ['name' => 'active',         'label' => _('Active'),       'showInTable' => true,  'showInForm' => true],
            ],
            'fk_ddls'   => [],
            'ddlHooks'  => [],
            'tableSettings' => [],
        ];
    }

    protected function listRows(int $page, int $perPage): array
    {
        $service = new SecurityService();
        return $service->search([], $perPage, ($page - 1) * $perPage);
    }

    protected function countRows(): int
    {
        $service = new SecurityService();
        return $service->countAll();
    }

    protected function findRecord(string $pk): ?array
    {
        return null;
    }

    protected function createRecord(array $data)
    {
        $service = new SecurityService();
        $dto = new SecurityDTO($data);
        $result = $service->create($dto);
        return isset($result['security_id']) ? (int) $result['security_id'] : 0;
    }

    protected function updateRecord(string $pk, array $data): void
    {
        $service = new SecurityService();
        $dto = new SecurityDTO(array_merge($data, ['security_id' => (int) $pk]));
        $service->update($dto);
    }

    protected function deleteRecord(string $pk): void
    {
        $service = new SecurityService();
        $service->delete((int) $pk);
    }
}
