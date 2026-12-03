<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Service;

use ksfraser\FrontAccounting\Investments\DAO\ContributionDAO;
use ksfraser\FrontAccounting\Investments\DAO\GLMappingDAO;
use ksfraser\FrontAccounting\Investments\DAO\HBPLLPTransactionDAO;
use ksfraser\FrontAccounting\Investments\DAO\IncomeDistributionDAO;
use ksfraser\FrontAccounting\Investments\DAO\InvTransDAO;
use ksfraser\FrontAccounting\Investments\DAO\OwnerDAO;
use ksfraser\FrontAccounting\Investments\DAO\PlanDAO;
use ksfraser\FrontAccounting\Investments\DAO\SecurityDAO;
use ksfraser\FrontAccounting\Investments\DAO\TransactionReportDAO;
use ksfraser\FrontAccounting\Investments\DAO\WithdrawalDAO;
use ksfraser\FrontAccounting\Investments\DTO\TransactionReportDTO;

/**
 * Investment transaction reporting service.
 *
 * Provides unified reporting across contributions, withdrawals, and the
 * investment transaction register (inv_trans). Supports filtering by owner,
 * date range, plan type, account, and transaction type. Each row includes
 * GL linking information and tax implication indicators for reporting.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-046
 */
class InvestmentTransactionReportService
{
    private $dao;
    private $planDao;
    private $ownerDao;
    private $securityDao;
    private $contributionDAO;
    private $withdrawalDAO;
    private $incomeDAO;
    private $feeDAO;
    private $hlpDao;
    private $deathDao;
    private $glMapping;

    public function __construct(
        TransactionReportDAO $dao = null,
        PlanDAO $planDao = null,
        OwnerDAO $ownerDao = null,
        SecurityDAO $securityDao = null,
        ContributionDAO $contributionDAO = null,
        WithdrawalDAO $withdrawalDAO = null,
        IncomeDistributionDAO $incomeDAO = null,
        FeeDAO $feeDAO = null,
        HBPLLPTransactionDAO $hlpDao = null,
        DeathEventDAO $deathDao = null,
        GLMappingDAO $glMapping = null
    ) {
        $this->dao             = $dao ?: new TransactionReportDAO();
        $this->planDao         = $planDao ?: new PlanDAO();
        $this->ownerDao        = $ownerDao ?: new OwnerDAO();
        $this->securityDao     = $securityDao ?: new SecurityDAO();
        $this->contributionDAO = $contributionDAO ?: new ContributionDAO();
        $this->withdrawalDAO   = $withdrawalDAO ?: new WithdrawalDAO();
        $this->incomeDAO       = $incomeDAO ?: new IncomeDistributionDAO();
        $this->feeDAO          = $feeDAO ?: new FeeDAO();
        $this->hlpDao          = $hlpDao ?: new HBPLLPTransactionDAO();
        $this->deathDao        = $deathDao ?: new DeathEventDAO();
        $this->glMapping       = $glMapping ?: new GLMappingDAO();
    }

    /**
     * Search investment transactions across all transaction tables with
     * optional filtering by owner, date range, plan type, account, and type.
     *
     * Each returned row includes GL linking information and tax implication
     * indicators for reporting.
     *
     * @param array $criteria {
     *     @var int|null   owner_id          Filter by owner (CRM person or plan owner)
     *     @var int|null   plan_id           Filter by specific plan
     *     @var string|null type           Transaction type
     *     @var string|null start_date     Inclusive start date (Y-m-d)
     *     @var string|null end_date       Inclusive end date (Y-m-d)
     *     @var int|null   security_id     Filter by security
     *     @var string|null symbol         Filter by symbol
     *   }
     * @param int $limit
     * @param int $offset
     * @return array<int, array<string, mixed>>
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-046
     */
    public function search(array $criteria, int $limit = 100, int $offset = 0): array
    {
        $rows = $this->dao->search($criteria, $limit, $offset);
        $results = [];

        foreach ($rows as $row) {
            $dto = new TransactionReportDTO($row);
            $dto = $this->enrichWithTaxInfo($dto);
            $dto = $this->enrichWithGLInfo($dto);
            $results[] = $dto->toArray();
        }

        return $results;
    }

    /**
     * Get total count for the transaction search.
     *
     * @param array $criteria
     * @return int
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-046
     */
    public function countAll(array $criteria): int
    {
        return $this->dao->countAll($criteria);
    }

    /**
     * Get transaction summary totals for the given criteria.
     *
     * @param array $criteria
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-046
     */
    public function getSummary(array $criteria): array
    {
        $rows = $this->dao->search($criteria, 10000, 0);
        $totalAmount = 0.0;
        $totalTaxWithheld = 0.0;
        $countByType = [];

        foreach ($rows as $row) {
            $totalAmount += (float) ($row['amount'] ?? 0.0);
            $totalTaxWithheld += (float) ($row['tax_withheld'] ?? 0.0);
            $type = $row['sub_type'] ?? 'unknown';
            $countByType[$type] = ($countByType[$type] ?? 0) + 1;
        }

        return [
            'total_transactions' => count($rows),
            'total_amount' => round($totalAmount, 2),
            'total_tax_withheld' => round($totalTaxWithheld, 2),
            'count_by_type' => $countByType,
        ];
    }

    /**
     * Enrich a DTO with tax implication information.
     *
     * @param TransactionReportDTO $dto
     * @return TransactionReportDTO
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-046
     */
    private function enrichWithTaxInfo(TransactionReportDTO $dto): TransactionReportDTO
    {
        $plan = $dto->plan_id ? $this->planDao->get($dto->plan_id) : null;
        $planType = $plan ? $plan['plan_type'] : '';

        switch ($dto->sub_type) {
            case 'contribution':
                $dto->tax_implication = $dto->tax_deductible ? 'deductible' : 'none';
                $dto->tax_slip_type = $dto->tax_deductible ? 'RRSP_RECEIPT' : 'NONE';
                break;

            case 'withdrawal':
                $dto->tax_implication = 'taxable';
                $dto->tax_slip_type = $this->slipTypeForPlanType($planType);
                $dto->tax_withheld = (float) ($dto->tax_withheld ?? 0.0);
                break;

            case 'dividend':
            case 'interest':
            case 'capital_gain_distribution':
            case 'foreign_dividend':
                $dto->tax_implication = 'taxable';
                $dto->tax_slip_type = $this->taxSlipForIncomeType($dto->sub_type, $planType);
                break;

            case 'return_of_capital':
                $dto->tax_implication = 'none';
                $dto->tax_slip_type = 'NONE';
                break;

            case 'split':
            case 'reverse_split':
            case 'cancel':
            case 'revaluation':
                $dto->tax_implication = 'none';
                $dto->tax_slip_type = 'NONE';
                break;

            default:
                $dto->tax_implication = 'none';
                $dto->tax_slip_type = 'NONE';
        }

        return $dto;
    }

    /**
     * Enrich a DTO with GL account information.
     *
     * @param TransactionReportDTO $dto
     * @return TransactionReportDTO
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-046
     */
    private function enrichWithGLInfo(TransactionReportDTO $dto): TransactionReportDTO
    {
        $plan = $dto->plan_id ? $this->planDao->get($dto->plan_id) : null;
        $planType = $plan ? $plan['plan_type'] : '';

        // Determine the GL account based on transaction type
        $role = $this->glRoleForTransactionType($dto->sub_type);
        if ($role && $planType) {
            $dto->gl_account_code = $this->glMapping->getCode($planType, $role);
        }

        // Check if the GL transaction exists (reconciliation)
        if ($dto->gl_trans_type && $dto->gl_trans_no) {
            $dto->reconciled = true;
        }

        return $dto;
    }

    /**
     * Get the GL mapping role for a transaction sub_type.
     *
     * @param string $subType
     * @return string
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-046
     */
    private function glRoleForTransactionType(string $subType): string
    {
        $map = [
            'contribution'       => 'investment_asset',
            'withdrawal'         => 'investment_asset',
            'purchase'           => 'investment_asset',
            'sale'               => 'investment_asset',
            'transfer_in'        => 'investment_asset',
            'transfer_out'       => 'investment_asset',
            'dividend'           => 'dividend_income',
            'interest'           => 'interest_income',
            'capital_gain_distribution' => 'dividend_income',
            'return_of_capital'  => 'dividend_income',
            'foreign_dividend'   => 'dividend_income',
            'split'              => 'investment_asset',
            'reverse_split'      => 'investment_asset',
            'cancel'             => 'investment_asset',
            'revaluation'        => 'unrealized_gain',
        ];
        return $map[$subType] ?? 'investment_asset';
    }

    /**
     * Get the tax slip type for a plan type.
     *
     * @param string $planType
     * @return string
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-046
     */
    private function slipTypeForPlanType(string $planType): string
    {
        $map = [
            'RRSP' => 'T4RSP',
            'RRIF' => 'T4RIF',
            'FHSA' => 'T4FHSA',
            'RESP' => 'T4A',
            'RDSP' => 'T4A',
            'DPSP' => 'T4PSP',
            'LIRA' => 'T4RIF',
            'LRSP' => 'T4RIF',
            'TFSA' => 'NONE',
        ];
        return $map[$planType] ?? 'T4RSP';
    }

    /**
     * Get the tax slip type for an income subtype.
     *
     * @param string $subType
     * @param string $planType
     * @return string
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-046
     */
    private function taxSlipForIncomeType(string $subType, string $planType): string
    {
        if ($subType === 'dividend' || $subType === 'foreign_dividend') {
            return 'T5';
        }
        if ($subType === 'interest') {
            return 'T5';
        }
        if ($subType === 'capital_gain_distribution') {
            return 'T3';
        }
        return 'T5';
    }

    /**
     * Get summary statistics for all transactions matching the criteria.
     *
     * @param array $criteria
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-046
     */
    public function getSummary(array $criteria): array
    {
        $rows = $this->dao->search($criteria, 10000, 0);
        $totalAmount = 0.0;
        $totalTaxWithheld = 0.0;
        $countByType = [];

        foreach ($rows as $row) {
            $totalAmount += (float) ($row['amount'] ?? 0.0);
            $totalTaxWithheld += (float) ($row['tax_withheld'] ?? 0.0);
            $type = $row['sub_type'] ?? 'unknown';
            $countByType[$type] = ($countByType[$type] ?? 0) + 1;
        }

        return [
            'total_transactions' => count($rows),
            'total_amount' => round($totalAmount, 2),
            'total_tax_withheld' => round($totalTaxWithheld, 2),
            'count_by_type' => $countByType,
        ];
    }
}
