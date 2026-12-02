<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;
use ksfraser\FrontAccounting\Investments\Service\PlanRuleEnforcementService;

/**
 * RulesTabController — plan rule enforcement dashboard.
 *
 * Evaluates RRIF minimum withdrawals, RRSP/FHSA contribution room limits, and
 * locked-in account withdrawal restrictions per plan and tax year.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-027
 */
class RulesTabController extends AbstractTabController
{
    protected $perPage = 10;

    protected function getPkField(): string
    {
        return 'plan_id';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'entity'      => 'rule_evaluation',
            'table'       => TB_PREF . 'ksf_investment_plans',
            'label'       => _('Rule Evaluation'),
            'labelPlural' => _('Rule Evaluations'),
            'pk'          => 'plan_id',
            'fields'      => [],
            'fk_ddls'   => [],
            'ddlHooks'  => [],
            'tableSettings' => [],
        ];
    }

    protected function listRows(int $page, int $perPage): array
    {
        $taxYear = (int) ($_GET['tax_year'] ?? date('Y'));
        $clientAge = (int) ($_GET['client_age'] ?? 65);
        $service = new PlanRuleEnforcementService();
        $evals = $service->evaluateOwner(0, $taxYear, $clientAge);
        $rows = [];
        foreach ($evals as $planId => $e) {
            $rows[] = array_merge(['plan_id' => $planId], $e);
        }
        return array_slice($rows, ($page - 1) * $perPage, $perPage);
    }

    protected function countRows(): int
    {
        $taxYear = (int) ($_GET['tax_year'] ?? date('Y'));
        $clientAge = (int) ($_GET['client_age'] ?? 65);
        $service = new PlanRuleEnforcementService();
        return count($service->evaluateOwner(0, $taxYear, $clientAge));
    }

    protected function findRecord(string $pk): ?array
    {
        $taxYear = (int) ($_GET['tax_year'] ?? date('Y'));
        $clientAge = (int) ($_GET['client_age'] ?? 65);
        $service = new PlanRuleEnforcementService();
        return $service->evaluate((int) $pk, $taxYear, $clientAge);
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
     * Tax year used for rule evaluation.
     *
     * @return int
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-027
     */
    public function taxYear(): int
    {
        return (int) ($_GET['tax_year'] ?? date('Y'));
    }

    /**
     * Client age used for RRIF minimums.
     *
     * @return int
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-027
     */
    public function clientAge(): int
    {
        return (int) ($_GET['client_age'] ?? 65);
    }
}
