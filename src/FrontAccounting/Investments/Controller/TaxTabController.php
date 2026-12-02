<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;

/**
 * TaxTabController — tax-year ledger tab.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-005, FR-INV-008
 */
class TaxTabController extends AbstractTabController
{
    protected $perPage = 10;

    protected function getPkField(): string
    {
        return 'tax_year';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'entity'      => 'tax_year',
            'table'       => TB_PREF . 'ksf_investment_tax_years',
            'label'       => _('Tax Year'),
            'labelPlural' => _('Tax Years'),
            'pk'          => 'tax_year',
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
