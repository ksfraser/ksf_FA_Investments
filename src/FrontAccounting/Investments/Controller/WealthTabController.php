<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;
use ksfraser\FrontAccounting\Investments\Service\OwnerWealthService;

/**
 * WealthTabController — per-owner wealth rollup.
 *
 * Displays the aggregated wealth summary for one beneficial owner across all
 * plans: market value, cost basis, unrealized gain/loss, registered vs
 * non-registered, per-type breakdown (TFSA/RRSP/RRIF/etc.), and estimated
 * tax.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-024
 */
class WealthTabController extends AbstractTabController
{
    protected $perPage = 10;

    protected function getPkField(): string
    {
        return 'owner_id';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'entity'      => 'wealth_summary',
            'table'       => TB_PREF . 'ksf_investment_plan_owners',
            'label'       => _('Wealth Summary'),
            'labelPlural' => _('Wealth Summaries'),
            'pk'          => 'owner_id',
            'fields'      => [
                ['name' => 'owner_name',         'label' => _('Owner'),           'showInTable' => true,  'showInForm' => false],
                ['name' => 'total_market_value', 'label' => _('Market Value'),    'showInTable' => true,  'showInForm' => false],
                ['name' => 'total_unrealized_gain_loss', 'label'=> _('Unrealized G/L'), 'showInTable' => true, 'showInForm' => false],
                ['name' => 'registered_value',   'label' => _('Registered'),      'showInTable' => true,  'showInForm' => false],
                ['name' => 'non_registered_value','label' => _('Non-Registered'),'showInTable' => true,  'showInForm' => false],
                ['name' => 'total_estimated_tax','label' => _('Est. Tax'),        'showInTable' => true,  'showInForm' => false],
            ],
            'fk_ddls'   => [],
            'ddlHooks'  => [],
            'tableSettings' => [],
        ];
    }

    protected function listRows(int $page, int $perPage): array
    {
        $taxYear = (int) ($_GET['tax_year'] ?? date('Y'));
        $service = new OwnerWealthService();
        return $service->listOwnerSummaries($taxYear);
    }

    protected function countRows(): int
    {
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\OwnerDAO();
        return $dao->countAll();
    }

    protected function findRecord(string $pk): ?array
    {
        $taxYear = (int) ($_GET['tax_year'] ?? date('Y'));
        $service = new OwnerWealthService();
        $vo = $service->wealthSummary((int) $pk, $taxYear);
        return $vo->toArray();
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

    /**
     * Tax year used for the rollup.
     *
     * @return int
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-024
     */
    public function taxYear(): int
    {
        return (int) ($_GET['tax_year'] ?? date('Y'));
    }
}
