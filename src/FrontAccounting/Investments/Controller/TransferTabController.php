<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;
use ksfraser\FrontAccounting\Investments\Service\TransferService;
use ksfraser\FrontAccounting\Investments\DTO\TransferDTO;

/**
 * TransferTabController — move a security holding in-kind from one account to
 * another (e.g. TFSA to TFSA, RRSP to RRIF).
 *
 * Same-type registered transfers produce no taxable event; cross-type transfers
 * are flagged as a potential deemed disposition.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-020
 */
class TransferTabController extends AbstractTabController
{
    protected $perPage = 10;

    protected function getPkField(): string
    {
        return 'transfer_id';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'entity'      => 'transfer',
            'table'       => TB_PREF . 'ksf_investment_plans',
            'label'       => _('Asset Transfer'),
            'labelPlural' => _('Asset Transfers'),
            'pk'          => 'plan_id',
            'fields'      => [
                ['name' => 'source_plan_id',      'label' => _('Source Account'),   'showInTable' => true,  'showInForm' => true],
                ['name' => 'destination_plan_id', 'label' => _('Destination Acct'), 'showInTable' => true,  'showInForm' => true],
                ['name' => 'symbol',              'label' => _('Security'),         'showInTable' => true,  'showInForm' => true],
                ['name' => 'quantity',            'label' => _('Quantity'),         'showInTable' => true,  'showInForm' => true],
                ['name' => 'transfer_value',      'label' => _('Transfer Value'),   'showInTable' => true,  'showInForm' => true],
                ['name' => 'taxable_event',       'label' => _('Taxable Event'),    'showInTable' => true,  'showInForm' => false],
                ['name' => 'transfer_date',       'label' => _('Transfer Date'),    'showInTable' => true,  'showInForm' => true],
            ],
            'fk_ddls'   => [],
            'ddlHooks'  => [],
            'tableSettings' => [],
        ];
    }

    protected function listRows(int $page, int $perPage): array
    {
        $service = new TransferService();
        return $service->search([], $perPage);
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
        $service = new TransferService();
        $dto = new TransferDTO($data);
        $result = $service->create($dto);
        return isset($result['transfer_id']) ? (int) $result['transfer_id'] : 0;
    }

    protected function updateRecord(string $pk, array $data): void
    {
        // Transfers are immutable once posted.
    }

    protected function deleteRecord(string $pk): void
    {
        // Transfers are immutable once posted.
    }
}
