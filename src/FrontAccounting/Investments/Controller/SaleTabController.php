<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;
use ksfraser\FrontAccounting\Investments\Service\SaleService;
use ksfraser\FrontAccounting\Investments\DTO\SaleDTO;

/**
 * SaleTabController — sell an asset held within a registered account.
 *
 * Selects the owner's account holding the security, quantity and price,
 * posts the balanced sale journal, realizes gain/loss and reduces the holding.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-019
 */
class SaleTabController extends AbstractTabController
{
    protected $perPage = 10;

    protected function getPkField(): string
    {
        return 'sale_id';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'entity'      => 'sale',
            'table'       => TB_PREF . 'ksf_investment_withdrawals',
            'label'       => _('Investment Sale'),
            'labelPlural' => _('Investment Sales'),
            'pk'          => 'withdrawal_id',
            'fields'      => [
                ['name' => 'plan_id',            'label' => _('Account'),      'showInTable' => true,  'showInForm' => true],
                ['name' => 'symbol',             'label' => _('Security'),     'showInTable' => true,  'showInForm' => true],
                ['name' => 'quantity',           'label' => _('Quantity'),     'showInTable' => true,  'showInForm' => true],
                ['name' => 'price',              'label' => _('Price'),        'showInTable' => true,  'showInForm' => true],
                ['name' => 'proceeds',           'label' => _('Proceeds'),     'showInTable' => true,  'showInForm' => true],
                ['name' => 'realized_gain_loss', 'label' => _('Gain/Loss'),    'showInTable' => true,  'showInForm' => false],
                ['name' => 'sale_date',          'label' => _('Sale Date'),    'showInTable' => true,  'showInForm' => true],
            ],
            'fk_ddls'   => [],
            'ddlHooks'  => [],
            'tableSettings' => [],
        ];
    }

    protected function listRows(int $page, int $perPage): array
    {
        $service = new SaleService();
        return $service->search([], $perPage, ($page - 1) * $perPage);
    }

    protected function countRows(): int
    {
        $service = new SaleService();
        return $service->countAll();
    }

    protected function findRecord(string $pk): ?array
    {
        return null;
    }

    protected function createRecord(array $data)
    {
        $service = new SaleService();
        $dto = new SaleDTO($data);
        $result = $service->create($dto);
        return isset($result['sale_id']) ? (int) $result['sale_id'] : 0;
    }

    protected function updateRecord(string $pk, array $data): void
    {
        // Sales are immutable once posted.
    }

    protected function deleteRecord(string $pk): void
    {
        // Sales are immutable once posted.
    }
}
