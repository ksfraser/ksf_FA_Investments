<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;
use ksfraser\FrontAccounting\Investments\Service\PlanService;
use ksfraser\FrontAccounting\Investments\DTO\PlanDTO;

/**
 * PlansTabController — CRUD tab for investment plans.
 *
 * Delegates data access to PlanService. Renders summary table above and entry
 * form below per AbstractTabController SRP layout.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-001, FR-INV-008
 */
class PlansTabController extends AbstractTabController
{
    protected $perPage = 10;

    protected function getPkField(): string
    {
        return 'plan_id';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'labelPlural' => _('Investment Plans'),
            'fields' => [
                'plan_id'        => ['label' => _('Plan #'),        'showInTable' => true,  'showInForm' => false],
                'plan_type'    => ['label' => _('Plan Type'),     'showInTable' => true,  'showInForm' => true,  'type' => 'select'],
                'account_number' => ['label' => _('Account Number'), 'showInTable' => true,  'showInForm' => true,  'type' => 'text'],
                'open_date'     => ['label' => _('Open Date'),     'showInTable' => true,  'showInForm' => true,  'type' => 'date'],
                'status'        => ['label' => _('Status'),        'showInTable' => true,  'showInForm' => true,  'type' => 'select'],
                'track_securities' => ['label' => _('Track Securities'), 'showInTable' => true, 'showInForm' => true, 'type' => 'select'],
                'borrower_type' => ['label' => _('Entity / Owner Type'), 'showInTable' => true, 'showInForm' => true, 'type' => 'select'],
                'person_code'   => ['label' => _('Person Code'),   'showInTable' => true,  'showInForm' => true,  'type' => 'select'],
            ],
            'fk_ddls' => [
                'plan_type' => [], // populated dynamically from plan_types table
                'status' => [
                    'active'    => _('Active'),
                    'inactive'  => _('Inactive'),
                    'closed'    => _('Closed'),
                ],
                'track_securities' => [
                    '0' => _('No'),
                    '1' => _('Yes'),
                ],
                'borrower_type' => [
                    'customer' => _('Customer'),
                    'supplier' => _('Supplier'),
                    'employee' => _('Employee'),
                    'user'     => _('User'),
                    'internal' => _('Internal'),
                    'other'    => _('Other'),
                ],
                'person_code' => [], // populated dynamically via AJAX by entity type
            ],
        ];
    }

    /**
     * Populate plan type DDL options from 0_ksf_investment_plan_types table.
     *
     * @return array<string,string> plan_type => name
     */
    private function planTypeOptions(): array
    {
        global $db;
        $options = [];
        try {
            $res = db_query(
                "SELECT plan_type, name FROM " . TB_PREF . "ksf_investment_plan_types
                 WHERE active = 1
                 ORDER BY plan_type",
                'Could not fetch plan types'
            );
            while ($row = db_fetch_assoc($res)) {
                $options[$row['plan_type']] = $row['plan_type'] . ' - ' . $row['name'];
            }
        } catch (\Exception $e) {
            // Leave empty if table not available
        }
        return $options;
    }

    protected function listRows(int $page, int $perPage): array
    {
        $service = new PlanService();
        return $service->search([], $perPage, ($page - 1) * $perPage);
    }

    protected function countRows(): int
    {
        $service = new PlanService();
        return $service->countAll();
    }

    protected function findRecord(string $pk): ?array
    {
        $service = new PlanService();
        return $service->get((int) $pk);
    }

    protected function createRecord(array $data)
    {
        $service = new PlanService();
        $dto = new PlanDTO($data);
        $result = $service->create($dto);
        return isset($result['plan_id']) ? (int) $result['plan_id'] : 0;
    }

    protected function updateRecord(string $pk, array $data): void
    {
        $service = new PlanService();
        $dto = new PlanDTO(array_merge($data, ['plan_id' => (int) $pk]));
        $service->update($dto);
    }

    protected function deleteRecord(string $pk): void
    {
        $service = new PlanService();
        $service->delete((int) $pk);
    }

    /**
     * Render the entry form with AJAX wiring for person_code DDL population.
     *
     * When borrower_type changes, fetches person codes via the
     * PERSON_CODE_LIST hook responder and repopulates the person_code select.
     *
     * @return string
     */
    protected function renderEntryForm(): string
    {
        $html = parent::renderEntryForm();

        $html .= <<<HTML
<script>
(function() {
    var borrowerTypeSel = document.getElementById('borrower_type');
    var personCodeSel = document.getElementById('person_code');

    if (!borrowerTypeSel || !personCodeSel) {
        return;
    }

    function fetchPersonCodes() {
        var et = borrowerTypeSel.value;
        if (!et) {
            personCodeSel.innerHTML = '<option value="">' + escapeHtml('Select a person...') + '</option>';
            return;
        }
        var url = 'index.php?action=person_codes&entity_type=' + encodeURIComponent(et);
        fetch(url)
            .then(function(r) { return r.json(); })
            .then(function(opts) {
                personCodeSel.innerHTML = '<option value="">' + escapeHtml('Select a person...') + '</option>';
                Object.keys(opts).forEach(function(code) {
                    var opt = document.createElement('option');
                    opt.value = code;
                    opt.textContent = opts[code];
                    personCodeSel.appendChild(opt);
                });
            })
            .catch(function() {
                personCodeSel.innerHTML = '<option value="">' + escapeHtml('Error loading persons') + '</option>';
            });
    }

    function escapeHtml(text) {
        var div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    borrowerTypeSel.addEventListener('change', fetchPersonCodes);

    // Populate on load if a value is already set (edit mode)
    if (borrowerTypeSel.value) {
        fetchPersonCodes();
    }
})();
</script>
HTML;

        return $html;
    }
}
