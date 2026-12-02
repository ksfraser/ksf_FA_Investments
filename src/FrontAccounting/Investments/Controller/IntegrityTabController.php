<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;
use ksfraser\FrontAccounting\Investments\Service\InvestmentIntegrityService;

/**
 * IntegrityTabController — validates and repairs the investment transaction
 * register against native FA gl_trans journals.
 *
 * Runs the integrity check (validate) and lists mismatches/orphaned journals.
 * The repair form accepts a JSON map of 'gl_trans_type:gl_trans_no' to
 * investment dimensions so orphaned journals can be adopted into inv_trans.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-023
 */
class IntegrityTabController extends AbstractTabController
{
    protected $perPage = 10;

    protected function getPkField(): string
    {
        return 'inv_trans_id';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'entity'      => 'integrity',
            'table'       => TB_PREF . 'ksf_investment_inv_trans',
            'label'       => _('Integrity'),
            'labelPlural' => _('Integrity'),
            'pk'          => 'inv_trans_id',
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
        return null;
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
     * Run validation and return issues.
     *
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-023
     */
    public function runValidation(): array
    {
        $service = new InvestmentIntegrityService();
        $issues = [];
        $count = $service->validate($issues);
        return ['count' => $count, 'issues' => $issues];
    }

    /**
     * Attempt to repair orphaned journals using a repair map.
     *
     * @param array $repairMap
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-023
     */
    public function runRepair(array $repairMap): array
    {
        $service = new InvestmentIntegrityService();
        return $service->repair($repairMap);
    }
}
