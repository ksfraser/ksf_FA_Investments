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
            'labelPlural' => _('Investment Purchases'),
            'fields' => [
                'purchase_id'      => ['label' => _('Purchase #'), 'showInTable' => true,  'showInForm' => false],
                'plan_id'          => ['label' => _('Plan / Account'),   'showInTable' => true,  'showInForm' => true,  'type' => 'select'],
                'symbol'           => ['label' => _('Security Symbol'),  'showInTable' => true,  'showInForm' => true,  'type' => 'text'],
                'amount'           => ['label' => _('Amount'),           'showInTable' => true,  'showInForm' => true,  'type' => 'text'],
                'funding_account_code' => ['label' => _('Funding Account'),  'showInTable' => true,  'showInForm' => true,  'type' => 'select'],
                'purchase_date'    => ['label' => _('Purchase Date'),    'showInTable' => true,  'showInForm' => true,  'type' => 'date'],
                'allow_negative_balance' => ['label' => _('Allow Negative Balance'), 'showInTable' => false, 'showInForm' => true, 'type' => 'select'],
            ],
            'fk_ddls' => [
                'plan_id' => [], // populated dynamically from plans table
                'funding_account_code' => [], // populated dynamically from chart_master
                'allow_negative_balance' => [
                    '0' => _('No'),
                    '1' => _('Yes'),
                ],
            ],
        ];
    }

    /**
     * Populate plan DDL options from 0_ksf_investment_plans table.
     *
     * @return array<string,string> plan_id => plan_type - account_number
     */
    private function planOptions(): array
    {
        global $db;
        $options = [];
        try {
            $res = db_query(
                "SELECT plan_id, plan_type, account_number FROM " . TB_PREF . "ksf_investment_plans
                 WHERE status = 'active'
                 ORDER BY plan_type, account_number",
                'Could not fetch plans'
            );
            while ($row = db_fetch_assoc($res)) {
                $options[(int) $row['plan_id']] = $row['plan_type'] . ' - ' . $row['account_number'];
            }
        } catch (\Exception $e) {
            // Leave empty if table not available
        }
        return $options;
    }

    /**
     * Populate GL account DDL options from FA's chart_master table.
     *
     * @return array<string,string> account_code => account_code - account_name
     */
    private function glAccountOptions(): array
    {
        global $db;
        $options = [];
        try {
            $res = db_query(
                "SELECT account_code, account_name FROM " . TB_PREF . "chart_master
                 ORDER BY account_code",
                'Could not fetch GL accounts'
            );
            while ($row = db_fetch_assoc($res)) {
                $options[$row['account_code']] = $row['account_code'] . ' - ' . $row['account_name'];
            }
        } catch (\Exception $e) {
            // Leave empty if GL table not available
        }
        return $options;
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
