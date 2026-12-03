<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;
use ksfraser\FrontAccounting\Investments\Service\CanadianTaxService;

/**
 * HBPLLPTabController - HBP (Home Buyers' Plan) / LLP (Lifelong Learning Plan)
 * tracking with repayment schedule.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-035
 */
class HBPLLPTabController extends AbstractTabController
{
    protected $perPage = 10;

    protected function getPkField(): string
    {
        return 'hl_id';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'entity'      => 'hbp_llp',
            'table'       => TB_PREF . 'ksf_investment_hbp_llp',
            'label'       => _('HBP/LLP'),
            'labelPlural' => _('HBP/LLP Plans'),
            'pk'          => 'hl_id',
            'fields'      => [
                ['name' => 'plan_id',        'label' => _('Plan'),       'showInTable' => true,  'showInForm' => true],
                ['name' => 'owner_id',       'label' => _('Owner'),      'showInTable' => true,  'showInForm' => true],
                ['name' => 'program_type',   'label' => _('Program'),    'showInTable' => true,  'showInForm' => true],
                ['name' => 'withdrawal_date','label' => _('Withdrawal'), 'showInTable' => true,  'showInForm' => true],
                ['name' => 'withdrawal_amount','label' => _('Amount'),   'showInTable' => true,  'showInForm' => true],
                ['name' => 'repayment_start_year','label'=> _('Repay Start'),'showInTable' => true,'showInForm' => true],
                ['name' => 'repayment_period_years','label'=> _('Years'),'showInTable' => true,  'showInForm' => true],
                ['name' => 'annual_repayment_amount','label'=> _('Annual Repay'),'showInTable' => true,'showInForm' => true],
                ['name' => 'amount_outstanding','label' => _('Outstanding'),'showInTable' => true,'showInForm' => false],
                ['name' => 'next_repayment_due','label' => _('Next Due'), 'showInTable' => true,  'showInForm' => false],
                ['name' => 'status',         'label' => _('Status'),     'showInTable' => true,  'showInForm' => true],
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
        return $service->getHLLPStatus($ownerId)['records'];
    }

    protected function countRows(): int
    {
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\HBPLLPTransactionDAO();
        return $dao->countAll();
    }

    protected function findRecord(string $pk): ?array
    {
        return null;
    }

    protected function createRecord(array $data)
    {
        $service = new CanadianTaxService();
        $dto = new \ksfraser\FrontAccounting\Investments\DTO\HBPLLPTransactionDTO($data);
        $result = $service->recordWithdrawal($dto);
        return isset($result['hl_id']) ? (int) $result['hl_id'] : 0;
    }

    protected function updateRecord(string $pk, array $data): void
    {
    }

    protected function deleteRecord(string $pk): void
    {
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\HBPLLPTransactionDAO();
        $dao->delete((int) $pk);
    }

    /**
     * Get HBP/LLP status for an owner.
     *
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-035
     */
    public function getOwnerStatus(int $ownerId): array
    {
        $service = new CanadianTaxService();
        return $service->getHLLPStatus($ownerId);
    }
}
