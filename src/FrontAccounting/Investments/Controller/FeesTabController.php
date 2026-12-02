<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;
use ksfraser\FrontAccounting\Investments\Service\FeeService;
use ksfraser\FrontAccounting\Investments\DTO\FeeDTO;

/**
 * FeesTabController — fees on accounts (management, trailer, advisory,
 * transaction, administration).
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-026
 */
class FeesTabController extends AbstractTabController
{
    protected $perPage = 10;

    protected function getPkField(): string
    {
        return 'fee_id';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'entity'      => 'fee',
            'table'       => TB_PREF . 'ksf_investment_fees',
            'label'       => _('Fee'),
            'labelPlural' => _('Fees'),
            'pk'          => 'fee_id',
            'fields'      => [
                ['name' => 'plan_id',      'label' => _('Plan'),        'showInTable' => true,  'showInForm' => true],
                ['name' => 'sub_type',     'label' => _('Fee Type'),    'showInTable' => true,  'showInForm' => true],
                ['name' => 'fee_amount',   'label' => _('Fee Amount'),  'showInTable' => true,  'showInForm' => true],
                ['name' => 'tax_amount',   'label' => _('Tax'),         'showInTable' => true,  'showInForm' => true],
                ['name' => 'net_amount',   'label' => _('Net'),         'showInTable' => true,  'showInForm' => true],
                ['name' => 'tax_deductible','label'=> _('Tax Deductible'),'showInTable' => false, 'showInForm' => true],
                ['name' => 'tax_year',     'label' => _('Tax Year'),    'showInTable' => true,  'showInForm' => true],
                ['name' => 'fee_date',     'label' => _('Date'),        'showInTable' => true,  'showInForm' => true],
            ],
            'fk_ddls'   => [],
            'ddlHooks'  => [],
            'tableSettings' => [],
        ];
    }

    protected function listRows(int $page, int $perPage): array
    {
        $service = new FeeService();
        return $service->search([], $perPage, ($page - 1) * $perPage);
    }

    protected function countRows(): int
    {
        $service = new FeeService();
        return $service->countAll();
    }

    protected function findRecord(string $pk): ?array
    {
        return null;
    }

    protected function createRecord(array $data)
    {
        $service = new FeeService();
        $dto = new FeeDTO($data);
        $result = $service->create($dto);
        return isset($result['fee_id']) ? (int) $result['fee_id'] : 0;
    }

    protected function updateRecord(string $pk, array $data): void
    {
        // Fees are immutable once posted.
    }

    protected function deleteRecord(string $pk): void
    {
        $service = new FeeService();
        $service->delete((int) $pk);
    }
}
