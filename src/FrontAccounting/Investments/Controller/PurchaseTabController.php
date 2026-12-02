<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;
use ksfraser\FrontAccounting\Investments\Service\PurchaseService;
use ksfraser\FrontAccounting\Investments\DTO\PurchaseDTO;

/**
 * PurchaseTabController — record an investment purchase within a registered
 * account: select owner's account, asset/security, amount, and funding account.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-017, FR-INV-018
 */
class PurchaseTabController extends AbstractTabController
{
    protected $perPage = 10;

    protected function getPkField(): string
    {
        return 'purchase_id';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'entity'      => 'purchase',
            'table'       => TB_PREF . 'ksf_investment_contributions',
            'label'       => _('Investment Purchase'),
            'labelPlural' => _('Investment Purchases'),
            'pk'          => 'contribution_id',
            'fields'      => [
                ['name' => 'plan_id',             'label' => _('Plan / Account'),   'showInTable' => true,  'showInForm' => true],
                ['name' => 'symbol',              'label' => _('Security Symbol'),  'showInTable' => true,  'showInForm' => true],
                ['name' => 'amount',              'label' => _('Amount'),           'showInTable' => true,  'showInForm' => true],
                ['name' => 'funding_account_code','label' => _('Funding Account'),  'showInTable' => true,  'showInForm' => true],
                ['name' => 'purchase_date',       'label' => _('Purchase Date'),    'showInTable' => true,  'showInForm' => true],
                ['name' => 'allow_negative_balance','label'=> _('Allow Negative'),  'showInTable' => false, 'showInForm' => true],
            ],
            'fk_ddls'   => [],
            'ddlHooks'  => [],
            'tableSettings' => [],
        ];
    }

    protected function listRows(int $page, int $perPage): array
    {
        $service = new PurchaseService();
        return $service->search([], $perPage, ($page - 1) * $perPage);
    }

    protected function countRows(): int
    {
        $service = new PurchaseService();
        return $service->countAll();
    }

    protected function findRecord(string $pk): ?array
    {
        return null;
    }

    protected function createRecord(array $data)
    {
        $service = new PurchaseService();
        $dto = new PurchaseDTO($data);
        $result = $service->create($dto);
        return isset($result['purchase_id']) ? (int) $result['purchase_id'] : 0;
    }

    protected function updateRecord(string $pk, array $data): void
    {
        // Purchases are immutable once posted; update not supported.
    }

    protected function deleteRecord(string $pk): void
    {
        // Purchases are immutable once posted; delete not supported.
    }
}
