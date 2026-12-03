<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;
use ksfraser\FrontAccounting\Investments\Service\RealEstateService;

/**
 * RealEstateTabController - Personal real estate tracking with equity and
 * carrying cost calculations.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-032
 */
class RealEstateTabController extends AbstractTabController
{
    protected $perPage = 10;

    protected function getPkField(): string
    {
        return 're_id';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'entity'      => 'real_estate',
            'table'       => TB_PREF . 'ksf_investment_real_estate',
            'label'       => _('Real Estate'),
            'labelPlural' => _('Real Estate'),
            'pk'          => 're_id',
            'fields'      => [
                ['name' => 'plan_id',       'label' => _('Plan'),      'showInTable' => true,  'showInForm' => true],
                ['name' => 'owner_id',      'label' => _('Owner'),     'showInTable' => true,  'showInForm' => true],
                ['name' => 'property_type', 'label' => _('Type'),      'showInTable' => true,  'showInForm' => true],
                ['name' => 'address',       'label' => _('Address'),   'showInTable' => true,  'showInForm' => true],
                ['name' => 'city',          'label' => _('City'),      'showInTable' => true,  'showInForm' => true],
                ['name' => 'province',      'label' => _('Province'),  'showInTable' => true,  'showInForm' => true],
                ['name' => 'purchase_price','label' => _('Purchase'),  'showInTable' => true,  'showInForm' => true],
                ['name' => 'current_appraised_value','label'=> _('Value'),'showInTable' => true,'showInForm' => true],
                ['name' => 'mortgage_balance','label' => _('Mortgage'), 'showInTable' => true,  'showInForm' => true],
                ['name' => 'status',        'label' => _('Status'),    'showInTable' => true,  'showInForm' => true],
            ],
            'fk_ddls'   => [],
            'ddlHooks'  => [],
            'tableSettings' => [],
        ];
    }

    protected function listRows(int $page, int $perPage): array
    {
        $service = new RealEstateService();
        $ownerId = isset($_GET['owner_id']) ? (int) $_GET['owner_id'] : 0;
        return $service->getOwnerProperties($ownerId);
    }

    protected function countRows(): int
    {
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\RealEstateDAO();
        return $dao->countAll();
    }

    protected function findRecord(string $pk): ?array
    {
        return null;
    }

    protected function createRecord(array $data)
    {
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\RealEstateDAO();
        $dto = new \ksfraser\FrontAccounting\Investments\DTO\RealEstateDTO($data);
        return $dao->create($dto);
    }

    protected function updateRecord(string $pk, array $data): void
    {
    }

    protected function deleteRecord(string $pk): void
    {
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\RealEstateDAO();
        $dao->delete((int) $pk);
    }

    /**
     * Get owner summary with equity.
     *
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-032
     */
    public function getOwnerSummary(int $ownerId): array
    {
        $service = new RealEstateService();
        return $service->getOwnerSummary($ownerId);
    }
}
