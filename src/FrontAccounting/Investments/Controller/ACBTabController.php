<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;
use ksfraser\FrontAccounting\Investments\Service\ACBService;
use ksfraser\FrontAccounting\Investments\DTO\ACBTransactionDTO;

/**
 * ACBTabController - Adjusted Cost Base tracking per security per plan.
 *
 * Computes ACB per unit, capital gains/losses, and superficial loss flags.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-030
 */
class ACBTabController extends AbstractTabController
{
    protected $perPage = 10;

    protected function getPkField(): string
    {
        return 'acb_transaction_id';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'entity'      => 'acb_transaction',
            'table'       => TB_PREF . 'ksf_investment_acb_transactions',
            'label'       => _('ACB Transaction'),
            'labelPlural' => _('ACB Transactions'),
            'pk'          => 'acb_transaction_id',
            'fields'      => [
                ['name' => 'plan_id',       'label' => _('Plan'),      'showInTable' => true,  'showInForm' => true],
                ['name' => 'symbol',        'label' => _('Symbol'),    'showInTable' => true,  'showInForm' => true],
                ['name' => 'sub_type',      'label' => _('Type'),      'showInTable' => true,  'showInForm' => true],
                ['name' => 'quantity',      'label' => _('Quantity'),  'showInTable' => true,  'showInForm' => true],
                ['name' => 'price_per_unit','label' => _('Price/Unit'),'showInTable' => true,  'showInForm' => true],
                ['name' => 'total_cost',    'label' => _('Total Cost'),'showInTable' => true,  'showInForm' => true],
                ['name' => 'acb_per_unit_after','label' => _('ACB/Unit'),'showInTable' => true,'showInForm' => false],
                ['name' => 'total_acb_after','label' => _('Total ACB'),'showInTable' => true, 'showInForm' => false],
                ['name' => 'capital_gain_loss','label' => _('Gain/Loss'),'showInTable' => true,'showInForm' => false],
                ['name' => 'superficial_loss','label' => _('Superficial Loss'),'showInTable' => true,'showInForm' => false],
                ['name' => 'transaction_date','label' => _('Date'),    'showInTable' => true,  'showInForm' => true],
            ],
            'fk_ddls'   => [],
            'ddlHooks'  => [],
            'tableSettings' => [],
        ];
    }

    protected function listRows(int $page, int $perPage): array
    {
        $service = new ACBService();
        // Use DAO directly for paged search
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\ACBTransactionDAO();
        return $dao->search([], $perPage, ($page - 1) * $perPage);
    }

    protected function countRows(): int
    {
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\ACBTransactionDAO();
        return $dao->countAll();
    }

    protected function findRecord(string $pk): ?array
    {
        return null;
    }

    protected function createRecord(array $data)
    {
        $service = new ACBService();
        $dto = new \ksfraser\FrontAccounting\Investments\DTO\ACBTransactionDTO($data);
        $result = $service->recordTransaction($dto);
        return isset($result['acb_transaction_id']) ? (int) $result['acb_transaction_id'] : 0;
    }

    protected function updateRecord(string $pk, array $data): void
    {
        // ACB transactions are immutable once posted.
    }

    protected function deleteRecord(string $pk): void
    {
        // ACB transactions are immutable once posted.
    }

    /**
     * Get ACB state for a plan/security.
     *
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-030
     */
    public function getACBState(int $planId, int $securityId): array
    {
        $service = new ACBService();
        return $service->getACBState($planId, $securityId);
    }
}
