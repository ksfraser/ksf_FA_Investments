<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;
use ksfraser\FrontAccounting\Investments\DAO\OwnerDAO;
use ksfraser\FrontAccounting\Investments\DTO\OwnerDTO;

/**
 * OwnersTabController — manage beneficial owners / households.
 *
 * One owner may hold multiple plans across types and institutions. Links to a
 * CRM contact person (ksf_FA_CRM) when the owner is a client contact, and to
 * an FA debtor when the owner is an in-house account.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-024
 */
class OwnersTabController extends AbstractTabController
{
    protected $perPage = 10;

    protected function getPkField(): string
    {
        return 'owner_id';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'entity'      => 'owner',
            'table'       => TB_PREF . 'ksf_investment_plan_owners',
            'label'       => _('Investment Owner'),
            'labelPlural' => _('Investment Owners'),
            'pk'          => 'owner_id',
            'fields'      => [
                ['name' => 'owner_name',     'label' => _('Owner Name'),    'showInTable' => true,  'showInForm' => true],
                ['name' => 'crm_person_id',  'label' => _('CRM Person ID'), 'showInTable' => true,  'showInForm' => true],
                ['name' => 'debtor_no',      'label' => _('Debtor No'),     'showInTable' => true,  'showInForm' => true],
                ['name' => 'email',          'label' => _('Email'),         'showInTable' => true,  'showInForm' => true],
                ['name' => 'tax_province',   'label' => _('Tax Province'),  'showInTable' => false, 'showInForm' => true],
                ['name' => 'household_id',   'label' => _('Household ID'),  'showInTable' => false, 'showInForm' => true],
            ],
            'fk_ddls'   => [],
            'ddlHooks'  => [],
            'tableSettings' => [],
        ];
    }

    protected function listRows(int $page, int $perPage): array
    {
        $dao = new OwnerDAO();
        return $dao->search([], $perPage, ($page - 1) * $perPage);
    }

    protected function countRows(): int
    {
        $dao = new OwnerDAO();
        return $dao->countAll();
    }

    protected function findRecord(string $pk): ?array
    {
        $dao = new OwnerDAO();
        return $dao->get((int) $pk);
    }

    protected function createRecord(array $data)
    {
        $dao = new OwnerDAO();
        $dto = new OwnerDTO($data);
        return $dao->create($dto);
    }

    protected function updateRecord(string $pk, array $data): void
    {
        $dao = new OwnerDAO();
        $dto = new OwnerDTO(array_merge($data, ['owner_id' => (int) $pk]));
        $dao->update($dto);
    }

    protected function deleteRecord(string $pk): void
    {
        $dao = new OwnerDAO();
        $dao->delete((int) $pk);
    }
}
