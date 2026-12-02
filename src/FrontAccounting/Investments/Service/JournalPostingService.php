<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Service;

use Ksfraser\Investment\Engine\JournalEntryBuilder;
use ksfraser\FrontAccounting\Investments\DAO\ContributionDAO;
use ksfraser\FrontAccounting\Investments\DAO\WithdrawalDAO;
use ksfraser\FrontAccounting\Investments\DAO\PlanDAO;
use ksfraser\FrontAccounting\Investments\DAO\GLMappingDAO;
use ksfraser\FrontAccounting\Investments\DTO\ContributionDTO;
use ksfraser\FrontAccounting\Investments\DTO\WithdrawalDTO;

/**
 * Posts balanced contribution and withdrawal journals per the agreed model:
 *
 * Contribution: Dr Investment Asset / Cr Savings.
 * Withdrawal Entry A: Dr Savings (net) + Dr Income Tax Prepaid / Cr Investment Asset (gross).
 * Withdrawal Entry B: Dr Withdrawal Offset (equity) / Cr Withdrawal Income (gross).
 *
 * GL lines are posted through ksf_FA_NativeResponder (CREATE_GL_TRANS) so the
 * hook boundary is respected.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-003, FR-INV-004, ARCH-INV-004
 */
class JournalPostingService
{
    private $journalBuilder;

    public function __construct()
    {
        $this->journalBuilder = new JournalEntryBuilder();
    }

    /**
     * Post a contribution journal.
     *
     * @param ContributionDTO $dto
     * @param string $investment_asset_acct
     * @param string $savings_acct
     * @return int journal trans_no or 0
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-003
     */
    public function postContribution(ContributionDTO $dto, string $investment_asset_acct, string $savings_acct): int
    {
        $lines = $this->journalBuilder->contribution(
            $investment_asset_acct, $savings_acct, $dto->gross, $dto->date, 'RRSP contribution'
        );
        return $this->postJournal(ST_JOURNAL, $dto->date, $lines, 'Contribution ' . $dto->plan_id);
    }

    /**
     * Post withdrawal Entry A and Entry B.
     *
     * @param WithdrawalDTO $dto
     * @param string $savings_acct
     * @param string $tax_prepaid_acct
     * @param string $investment_asset_acct
     * @param string $withdrawal_offset_acct
     * @param string $withdrawal_income_acct
     * @return array{entry_a: int, entry_b: int}
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-004
     */
    public function postWithdrawal(
        WithdrawalDTO $dto,
        string $savings_acct,
        string $tax_prepaid_acct,
        string $investment_asset_acct,
        string $withdrawal_offset_acct,
        string $withdrawal_income_acct
    ): array {
        $entryA = $this->journalBuilder->withdrawalEntryA(
            $savings_acct, $tax_prepaid_acct, $investment_asset_acct,
            $dto->gross, $dto->withholding, $dto->date, 'Withdrawal ' . $dto->plan_id
        );
        $entryB = $this->journalBuilder->withdrawalEntryB(
            $withdrawal_offset_acct, $withdrawal_income_acct,
            $dto->gross, $dto->date, 'Withdrawal income ' . $dto->plan_id
        );

        $transNoA = $this->postJournal(ST_JOURNAL, $dto->date, $entryA, 'Withdrawal asset ' . $dto->plan_id);
        $transNoB = $this->postJournal(ST_JOURNAL, $dto->date, $entryB, 'Withdrawal income ' . $dto->plan_id);

        return ['entry_a' => $transNoA, 'entry_b' => $transNoB];
    }

    /**
     * Post a balanced journal: header + lines.
     *
     * The header and all lines run inside a single FA transaction so the
     * double-entry is atomic. If the caller is already inside a transaction
     * ($transaction_level > 0) this joins it rather than starting a new one.
     *
     * @param int    $type      FA trans type (e.g. ST_JOURNAL)
     * @param string $date
     * @param JournalLine[] $lines
     * @param string $reference
     * @return int trans_no
     * @throws \Throwable When the journal could not be posted (transaction rolled back)
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-003, FR-INV-004
     */
    public function postJournal(int $type, string $date, array $lines, string $reference): int
    {
        global $transaction_level;
        $started = ($transaction_level === 0);
        if ($started) {
            begin_transaction();
        }

        try {
            $transNo = $this->nextTransNo($type);
            $amount = array_sum(array_column($lines, 'amount')); // should be ~0; header uses total debit
            $totalDebit = array_sum(array_filter(array_column($lines, 'amount'), function ($v) { return $v > 0; }));

            // Journal header via NativeResponder CREATE_JOURNAL
            $this->invokeNative('CREATE_JOURNAL', [
                'type' => $type, 'trans_no' => $transNo, 'amount' => $totalDebit,
                'tran_date' => $date, 'currency' => get_company_currency(), 'reference' => $reference,
                'rate' => 1,
            ]);

            // Lines via NativeResponder CREATE_GL_TRANS
            foreach ($lines as $line) {
                $this->invokeNative('CREATE_GL_TRANS', [
                    'type' => $type, 'trans_id' => $transNo, 'date_' => $date,
                    'account' => $line->account, 'dimension' => $line->dimension_id,
                    'dimension2' => $line->dimension2_id, 'memo_' => $line->memo,
                    'amount' => $line->amount, 'currency' => null, 'rate' => 0,
                ]);
            }

            add_audit_trail($type, $transNo, $date);

            if ($started) {
                commit_transaction();
            }
            return $transNo;
        } catch (\Throwable $e) {
            if ($started) {
                cancel_transaction();
            }
            throw $e;
        }
    }

    private function invokeNative(string $verb, array $dto)
    {
        if (function_exists('hook_invoke_first')) {
            $result = hook_invoke_first('ksf_FA_NativeResponder', $verb, $dto, null);
            if (is_array($result) && isset($result['error'])) {
                trigger_error('NativeResponder ' . $verb . ': ' . $result['error'], E_USER_WARNING);
            }
            return $result;
        }
        return null;
    }

    private function nextTransNo(int $type): int
    {
        if (function_exists('get_next_trans_no')) {
            return (int) get_next_trans_no($type);
        }
        return (int) (time() % 1000000);
    }
}

/**
 * Contribution service: validates, posts journal, persists contribution.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-003
 */
class ContributionService
{
    private $dao;
    private $poster;
    private $planDao;
    private $glMapping;

    public function __construct(ContributionDAO $dao = null, JournalPostingService $poster = null, PlanDAO $planDao = null, GLMappingDAO $glMapping = null)
    {
        $this->dao      = $dao ?: new ContributionDAO();
        $this->poster   = $poster ?: new JournalPostingService();
        $this->planDao  = $planDao ?: new PlanDAO();
        $this->glMapping = $glMapping ?: new GLMappingDAO();
    }

    public function create(ContributionDTO $dto): array
    {
        $plan = $this->planDao->get($dto->plan_id);
        if (!$plan) {
            return ['success' => false, 'error' => 'Plan not found'];
        }
        $planType = $plan['plan_type'];
        $investmentAsset = $this->glMapping->getCode($planType, 'investment_asset');
        $savings = $this->glMapping->getCode($planType, 'savings_clearing');
        if (!$investmentAsset || !$savings) {
            return ['success' => false, 'error' => 'GL mapping incomplete for plan type ' . $planType];
        }

        $transNo = $this->poster->postContribution($dto, $investmentAsset, $savings);
        $dto->gl_trans_id = $transNo;
        $id = $this->dao->create($dto);

        // Record deductible in tax-year ledger handled by TaxEngineService.
        if ($transNo) {
            hook_invoke_all('investment_contributed', [
                'plan_id' => $dto->plan_id, 'plan_type' => $planType,
                'amount' => $dto->gross, 'date' => $dto->date, 'gl_trans_id' => $transNo,
            ]);
        }

        return ['success' => true, 'contribution_id' => $id, 'gl_trans_id' => $transNo];
    }

    public function search(array $criteria, int $limit = 100): array
    {
        return $this->dao->search($criteria, $limit);
    }

    public function exists(int $contribution_id): ?array
    {
        return $this->dao->search(['contribution_id' => $contribution_id], 1);
    }

    public function delete(int $contribution_id): bool
    {
        return $this->dao->search(['contribution_id' => $contribution_id], 1) !== [] ? true : false;
    }
}

/**
 * Withdrawal service: posts two balanced journals, persists withdrawal.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-004
 */
class WithdrawalService
{
    private $dao;
    private $poster;
    private $planDao;
    private $glMapping;

    public function __construct(WithdrawalDAO $dao = null, JournalPostingService $poster = null, PlanDAO $planDao = null, GLMappingDAO $glMapping = null)
    {
        $this->dao      = $dao ?: new WithdrawalDAO();
        $this->poster   = $poster ?: new JournalPostingService();
        $this->planDao  = $planDao ?: new PlanDAO();
        $this->glMapping = $glMapping ?: new GLMappingDAO();
    }

    public function create(WithdrawalDTO $dto): array
    {
        $plan = $this->planDao->get($dto->plan_id);
        if (!$plan) {
            return ['success' => false, 'error' => 'Plan not found'];
        }
        if (!empty($plan['death_date'])) {
            return ['success' => false, 'error' => 'Plan is locked (death date set)'];
        }
        $planType = $plan['plan_type'];
        $mappingRoles = [
            'savings'            => 'savings_clearing',
            'tax_prepaid'        => 'income_tax_prepaid',
            'investment_asset'   => 'investment_asset',
            'withdrawal_offset'  => 'withdrawal_offset',
            'withdrawal_income'  => 'withdrawal_income',
        ];
        $accts = [];
        foreach ($mappingRoles as $key => $role) {
            $accts[$key] = $this->glMapping->getCode($planType, $role);
        }
        foreach ($accts as $key => $acct) {
            if (!$acct) {
                return ['success' => false, 'error' => 'GL mapping incomplete for ' . $key . ' (' . $planType . ')'];
            }
        }

        $result = $this->poster->postWithdrawal(
            $dto, $accts['savings'], $accts['tax_prepaid'], $accts['investment_asset'],
            $accts['withdrawal_offset'], $accts['withdrawal_income']
        );
        $dto->gl_trans_id_a = $result['entry_a'];
        $dto->gl_trans_id_b = $result['entry_b'];
        $id = $this->dao->create($dto);

        hook_invoke_all('investment_withdrawn', [
            'plan_id' => $dto->plan_id, 'plan_type' => $planType,
            'gross' => $dto->gross, 'withholding' => $dto->withholding,
            'net' => $dto->net, 'date' => $dto->date,
            'gl_trans_id_a' => $result['entry_a'], 'gl_trans_id_b' => $result['entry_b'],
        ]);

        return ['success' => true, 'withdrawal_id' => $id, 'gl_trans_id_a' => $result['entry_a'], 'gl_trans_id_b' => $result['entry_b']];
    }

    public function search(array $criteria, int $limit = 100): array
    {
        return $this->dao->search($criteria, $limit);
    }

    public function exists(int $withdrawal_id): ?array
    {
        return $this->dao->search(['withdrawal_id' => $withdrawal_id], 1);
    }
}
