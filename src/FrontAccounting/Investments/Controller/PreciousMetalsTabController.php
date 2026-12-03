<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;
use ksfraser\FrontAccounting\Investments\Service\PreciousMetalsService;

/**
 * PreciousMetalsTabController - Precious metals tracking with spot price
 * valuation.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-032
 */
class PreciousMetalsTabController extends AbstractTabController
{
    protected $perPage = 10;

    protected function getPkField(): string
    {
        return 'pm_id';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'entity'      => 'precious_metal',
            'table'       => TB_PREF . 'ksf_investment_precious_metals',
            'label'       => _('Precious Metal'),
            'labelPlural' => _('Precious Metals'),
            'pk'          => 'pm_id',
            'fields'      => [
                ['name' => 'plan_id',       'label' => _('Plan'),      'showInTable' => true,  'showInForm' => true],
                ['name' => 'metal_type',    'label' => _('Metal'),     'showInTable' => true,  'showInForm' => true],
                ['name' => 'holding_type',  'label' => _('Type'),      'showInTable' => true,  'showInForm' => true],
                ['name' => 'weight_oz',     'label' => _('Weight (oz)'),'showInTable' => true,  'showInForm' => true],
                ['name' => 'purity',        'label' => _('Purity'),    'showInTable' => true,  'showInForm' => true],
                ['name' => 'purchase_price_per_oz','label'=> _('Cost/oz'),'showInTable' => true,'showInForm' => true],
                ['name' => 'current_spot_price_per_oz','label'=> _('Spot/oz'),'showInTable' => true,'showInForm' => true],
                ['name' => 'market_value',  'label' => _('Value'),     'showInTable' => true,  'showInForm' => false],
                ['name' => 'status',        'label' => _('Status'),    'showInTable' => true,  'showInForm' => true],
            ],
            'fk_ddls'   => [],
            'ddlHooks'  => [],
            'tableSettings' => [],
        ];
    }

    protected function listRows(int $page, int $perPage): array
    {
        $service = new PreciousMetalsService();
        $planId = isset($_GET['plan_id']) ? (int) $_GET['plan_id'] : 0;
        return $service->getPlanMetals($planId);
    }

    protected function countRows(): int
    {
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\PreciousMetalDAO();
        return $dao->countAll();
    }

    protected function findRecord(string $pk): ?array
    {
        return null;
    }

    protected function createRecord(array $data)
    {
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\PreciousMetalDAO();
        $dto = new \ksfraser\FrontAccounting\Investments\DTO\PreciousMetalDTO($data);
        return $dao->create($dto);
    }

    protected function updateRecord(string $pk, array $data): void
    {
    }

    protected function deleteRecord(string $pk): void
    {
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\PreciousMetalDAO();
        $dao->delete((int) $pk);
    }

    /**
     * Get plan summary for metals.
     *
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-032
     */
    public function getPlanSummary(int $planId): array
    {
        $service = new PreciousMetalsService();
        return $service->getPlanSummary($planId);
    }
}
