<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;
use ksfraser\FrontAccounting\Investments\Service\AnnuityService;

/**
 * AnnuityTabController - Annuity tracking with payout schedule.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-033
 */
class AnnuityTabController extends AbstractTabController
{
    protected $perPage = 10;

    protected function getPkField(): string
    {
        return 'annuity_id';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'entity'      => 'annuity',
            'table'       => TB_PREF . 'ksf_investment_annuities',
            'label'       => _('Annuity'),
            'labelPlural' => _('Annuities'),
            'pk'          => 'annuity_id',
            'fields'      => [
                ['name' => 'plan_id',            'label' => _('Plan'),      'showInTable' => true,  'showInForm' => true],
                ['name' => 'issuer',             'label' => _('Issuer'),    'showInTable' => true,  'showInForm' => true],
                ['name' => 'annuity_type',       'label' => _('Type'),      'showInTable' => true,  'showInForm' => true],
                ['name' => 'purchase_price',     'label' => _('Purchase'),  'showInTable' => true,  'showInForm' => true],
                ['name' => 'monthly_payout',     'label' => _('Monthly'),   'showInTable' => true,  'showInForm' => true],
                ['name' => 'payout_frequency',   'label' => _('Frequency'), 'showInTable' => true,  'showInForm' => true],
                ['name' => 'commencement_date',  'label' => _('Commence'),  'showInTable' => true,  'showInForm' => true],
                ['name' => 'current_value',      'label' => _('Value'),     'showInTable' => true,  'showInForm' => false],
                ['name' => 'status',             'label' => _('Status'),    'showInTable' => true,  'showInForm' => true],
            ],
            'fk_ddls'   => [],
            'ddlHooks'  => [],
            'tableSettings' => [],
        ];
    }

    protected function listRows(int $page, int $perPage): array
    {
        $service = new AnnuityService();
        $planId = isset($_GET['plan_id']) ? (int) $_GET['plan_id'] : 0;
        return $service->getPlanAnnuities($planId);
    }

    protected function countRows(): int
    {
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\AnnuityDAO();
        return $dao->countAll();
    }

    protected function findRecord(string $pk): ?array
    {
        return null;
    }

    protected function createRecord(array $data)
    {
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\AnnuityDAO();
        $dto = new \ksfraser\FrontAccounting\Investments\DTO\AnnuityDTO($data);
        return $dao->create($dto);
    }

    protected function updateRecord(string $pk, array $data): void
    {
    }

    protected function deleteRecord(string $pk): void
    {
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\AnnuityDAO();
        $dao->delete((int) $pk);
    }

    /**
     * Get plan summary for annuities.
     *
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-033
     */
    public function getPlanSummary(int $planId): array
    {
        $service = new AnnuityService();
        return $service->getPlanSummary($planId);
    }
}
