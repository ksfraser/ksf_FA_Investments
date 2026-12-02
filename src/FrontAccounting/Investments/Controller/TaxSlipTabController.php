<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;
use ksfraser\FrontAccounting\Investments\Service\TaxSlipService;

/**
 * TaxSlipTabController — tax slip generation from transaction data.
 *
 * Generates slip box data (T4RSP, T4RIF, T4FHSA, T4A, T5, NR4) from book
 * transactions for a plan or owner and tax year. Slip printing / CRA filing
 * is out of scope; this service produces the box data.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-028
 */
class TaxSlipTabController extends AbstractTabController
{
    protected $perPage = 10;

    protected function getPkField(): string
    {
        return 'plan_id';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'entity'      => 'tax_slip',
            'table'       => TB_PREF . 'ksf_investment_plans',
            'label'       => _('Tax Slip'),
            'labelPlural' => _('Tax Slips'),
            'pk'          => 'plan_id',
            'fields'      => [],
            'fk_ddls'   => [],
            'ddlHooks'  => [],
            'tableSettings' => [],
        ];
    }

    protected function listRows(int $page, int $perPage): array
    {
        return [];
    }

    protected function countRows(): int
    {
        return 0;
    }

    protected function findRecord(string $pk): ?array
    {
        $taxYear = (int) ($_GET['tax_year'] ?? date('Y'));
        $service = new TaxSlipService();
        return $service->generateForPlan((int) $pk, $taxYear);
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
     * Generate slips for an owner and tax year.
     *
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-028
     */
    public function generateForOwner(): array
    {
        $ownerId = (int) ($_GET['owner_id'] ?? 0);
        $taxYear = (int) ($_GET['tax_year'] ?? date('Y'));
        $service = new TaxSlipService();
        return $service->generateForOwner($ownerId, $taxYear);
    }

    /**
     * Tax year used for slip generation.
     *
     * @return int
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-028
     */
    public function taxYear(): int
    {
        return (int) ($_GET['tax_year'] ?? date('Y'));
    }
}
