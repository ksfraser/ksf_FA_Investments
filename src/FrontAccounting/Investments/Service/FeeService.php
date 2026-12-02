<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Service;

use ksfraser\FrontAccounting\Investments\DAO\FeeDAO;
use ksfraser\FrontAccounting\Investments\DAO\GLMappingDAO;
use ksfraser\FrontAccounting\Investments\DAO\PlanDAO;
use ksfraser\FrontAccounting\Investments\DTO\FeeDTO;
use Ksfraser\Investment\Engine\JournalEntryBuilder;

/**
 * Fee service.
 *
 * Records management, trailer, advisory, transaction and administration fees
 * charged on an account. Posts a balanced journal:
 *   - Fee charged: Dr Fee Expense (or Investment Asset if embedded) / Cr
 *     Accounts Payable or Bank (cash paid).
 *   - Non-registered fees may be tax-deductible; registered account fees are
 *     not.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-026
 */
class FeeService
{
    private $dao;
    private $planDao;
    private $glMapping;
    private $poster;
    private $journalBuilder;

    public function __construct(
        FeeDAO $dao = null,
        PlanDAO $planDao = null,
        GLMappingDAO $glMapping = null,
        JournalPostingService $poster = null,
        JournalEntryBuilder $journalBuilder = null
    ) {
        $this->dao       = $dao ?: new FeeDAO();
        $this->planDao   = $planDao ?: new PlanDAO();
        $this->glMapping = $glMapping ?: new GLMappingDAO();
        $this->poster    = $poster ?: new JournalPostingService();
        $this->journalBuilder = $journalBuilder ?: new JournalEntryBuilder();
    }

    /**
     * Record a fee and post the balancing journal.
     *
     * @param FeeDTO $dto
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-026
     */
    public function create(FeeDTO $dto): array
    {
        $plan = $this->planDao->get($dto->plan_id);
        if (!$plan) {
            return ['success' => false, 'error' => 'Plan not found'];
        }
        $planType = $plan['plan_type'];

        $expenseAcct = $this->glMapping->getCode($planType, 'investment_fee_expense');
        $payableAcct = $this->glMapping->getCode($planType, 'fee_payable');
        if (!$expenseAcct || !$payableAcct) {
            return ['success' => false, 'error' => 'GL mapping incomplete for plan type ' . $planType];
        }

        $lines = [
            new \Ksfraser\Investment\VO\JournalLine($expenseAcct, $dto->fee_amount, 'Fee: ' . $dto->sub_type, $dto->fee_date),
            new \Ksfraser\Investment\VO\JournalLine($payableAcct, -$dto->net_amount, 'Fee: ' . $dto->sub_type, $dto->fee_date),
        ];
        // If tax was withheld on the fee, add a third line to tax prepaid.
        if ($dto->tax_amount > 0) {
            $taxAcct = $this->glMapping->getCode($planType, 'income_tax_prepaid');
            if ($taxAcct) {
                $lines[] = new \Ksfraser\Investment\VO\JournalLine($taxAcct, $dto->tax_amount, 'Fee tax: ' . $dto->sub_type, $dto->fee_date);
                // Re-balance: increase credit to payable by tax amount.
                $lines[1] = new \Ksfraser\Investment\VO\JournalLine($payableAcct, -($dto->net_amount + $dto->tax_amount), 'Fee: ' . $dto->sub_type, $dto->fee_date);
            }
        }

        $transNo = $this->poster->postJournal(\ST_JOURNAL, $dto->fee_date, $lines, 'Fee ' . $dto->sub_type);
        if (!$transNo) {
            return ['success' => false, 'error' => 'Failed to post fee journal'];
        }
        $dto->gl_trans_id = $transNo;

        $id = $this->dao->create($dto);

        \hook_invoke_all('investment_fee', [
            'plan_id' => $dto->plan_id, 'plan_type' => $planType,
            'sub_type' => $dto->sub_type, 'fee_amount' => $dto->fee_amount,
            'tax_amount' => $dto->tax_amount, 'net' => $dto->net_amount,
            'tax_year' => $dto->tax_year, 'gl_trans_id' => $transNo,
            'fee_id' => $id,
        ]);

        return ['success' => true, 'fee_id' => $id, 'gl_trans_id' => $transNo];
    }

    public function search(array $criteria, int $limit = 100, int $offset = 0): array
    {
        return $this->dao->search($criteria, $limit, $offset);
    }

    public function countAll(): int
    {
        return $this->dao->countAll();
    }

    public function delete(int $feeId): bool
    {
        return $this->dao->delete($feeId);
    }
}
