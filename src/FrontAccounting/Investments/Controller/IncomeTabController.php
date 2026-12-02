<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;
use ksfraser\FrontAccounting\Investments\Service\IncomeDistributionService;
use ksfraser\FrontAccounting\Investments\DTO\IncomeDistributionDTO;

/**
 * IncomeTabController — income / distribution transactions (dividends,
 * interest, capital gains distributions, return of capital).
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-025
 */
class IncomeTabController extends AbstractTabController
{
    protected $perPage = 10;

    protected function getPkField(): string
    {
        return 'distribution_id';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'entity'      => 'income_distribution',
            'table'       => TB_PREF . 'ksf_investment_income_distributions',
            'label'       => _('Income Distribution'),
            'labelPlural' => _('Income Distributions'),
            'pk'          => 'distribution_id',
            'fields'      => [
                ['name' => 'plan_id',        'label' => _('Plan'),      'showInTable' => true,  'showInForm' => true],
                ['name' => 'symbol',         'label' => _('Symbol'),    'showInTable' => true,  'showInForm' => true],
                ['name' => 'sub_type',       'label' => _('Type'),      'showInTable' => true,  'showInForm' => true],
                ['name' => 'gross_amount',   'label' => _('Gross'),     'showInTable' => true,  'showInForm' => true],
                ['name' => 'withholding_tax','label' => _('Withholding'),'showInTable' => true,  'showInForm' => true],
                ['name' => 'net_amount',     'label' => _('Net'),       'showInTable' => true,  'showInForm' => true],
                ['name' => 'tax_year',       'label' => _('Tax Year'),  'showInTable' => true,  'showInForm' => true],
                ['name' => 'distribution_date','label'=> _('Date'),     'showInTable' => true,  'showInForm' => true],
                ['name' => 'reinvested',     'label' => _('Reinvested'),'showInTable' => false, 'showInForm' => true],
            ],
            'fk_ddls'   => [],
            'ddlHooks'  => [],
            'tableSettings' => [],
        ];
    }

    protected function listRows(int $page, int $perPage): array
    {
        $service = new IncomeDistributionService();
        return $service->search([], $perPage, ($page - 1) * $perPage);
    }

    protected function countRows(): int
    {
        $service = new IncomeDistributionService();
        return $service->countAll();
    }

    protected function findRecord(string $pk): ?array
    {
        return null;
    }

    protected function createRecord(array $data)
    {
        $service = new IncomeDistributionService();
        $dto = new IncomeDistributionDTO($data);
        $result = $service->create($dto);
        return isset($result['distribution_id']) ? (int) $result['distribution_id'] : 0;
    }

    protected function updateRecord(string $pk, array $data): void
    {
        // Distributions are immutable once posted.
    }

    protected function deleteRecord(string $pk): void
    {
        $service = new IncomeDistributionService();
        $service->delete((int) $pk);
    }
}
