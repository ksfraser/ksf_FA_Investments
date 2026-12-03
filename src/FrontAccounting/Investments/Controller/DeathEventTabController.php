<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;
use ksfraser\FrontAccounting\Investments\Service\CanadianTaxService;

/**
 * DeathEventTabController - Death events / estate processing with deemed
 * disposition at death, spousal rollover, beneficiary payout processing.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-036
 */
class DeathEventTabController extends AbstractTabController
{
    protected $perPage = 10;

    protected function getPkField(): string
    {
        return 'event_id';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'entity'      => 'death_event',
            'table'       => TB_PREF . 'ksf_investment_death_events',
            'label'       => _('Death Event'),
            'labelPlural' => _('Death Events'),
            'pk'          => 'event_id',
            'fields'      => [
                ['name' => 'plan_id',             'label' => _('Plan'),       'showInTable' => true,  'showInForm' => true],
                ['name' => 'owner_id',            'label' => _('Owner'),      'showInTable' => true,  'showInForm' => true],
                ['name' => 'date_of_death',       'label' => _('Date'),       'showInTable' => true,  'showInForm' => true],
                ['name' => 'deemed_disposition_amount','label'=> _('Deemed Disposition'),'showInTable' => true,  'showInForm' => true],
                ['name' => 'capital_gain_on_death','label' => _('Capital Gain'),'showInTable' => true,  'showInForm' => true],
                ['name' => 'spousal_rollover',    'label' => _('Spousal Rollover'),'showInTable' => true,  'showInForm' => true],
                ['name' => 'beneficiary_payout_amount','label'=> _('Payout'),'showInTable' => true,  'showInForm' => true],
                ['name' => 'estate_inclusion_amount','label'=> _('Estate Inclusion'),'showInTable' => true,'showInForm' => false],
                ['name' => 'taxes_withheld',      'label' => _('Tax Withheld'),'showInTable' => true,  'showInForm' => true],
                ['name' => 'status',              'label' => _('Status'),     'showInTable' => true,  'showInForm' => true],
            ],
            'fk_ddls'   => [],
            'ddlHooks'  => [],
            'tableSettings' => [],
        ];
    }

    protected function listRows(int $page, int $perPage): array
    {
        $service = new CanadianTaxService();
        $ownerId = isset($_GET['owner_id']) ? (int) $_GET['owner_id'] : 0;
        return $service->getDeathEvents($ownerId);
    }

    protected function countRows(): int
    {
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\DeathEventDAO();
        return $dao->countAll();
    }

    protected function findRecord(string $pk): ?array
    {
        return null;
    }

    protected function createRecord(array $data)
    {
        $service = new CanadianTaxService();
        $dto = new \ksfraser\FrontAccounting\Investments\DTO\DeathEventDTO($data);
        $result = $service->recordDeath($dto);
        return isset($result['event_id']) ? (int) $result['event_id'] : 0;
    }

    protected function updateRecord(string $pk, array $data): void
    {
    }

    protected function deleteRecord(string $pk): void
    {
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\DeathEventDAO();
        $dao->delete((int) $pk);
    }

    /**
     * Get death events for an owner.
     *
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-036
     */
    public function getOwnerEvents(int $ownerId): array
    {
        $service = new CanadianTaxService();
        return $service->getDeathEvents($ownerId);
    }
}
