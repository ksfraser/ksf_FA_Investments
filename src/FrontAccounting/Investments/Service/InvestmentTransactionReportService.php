<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Service;

use ksfraser\FrontAccounting\Investments\DAO\TransactionReportDAO;
use ksfraser\FrontAccounting\Investments\DTO\TransactionReportDTO;

/**
 * Investment transaction report service.
 *
 * Provides unified reporting across contributions, withdrawals, and the
 * investment transaction register (inv_trans). Supports filtering by owner,
 * date range, transaction type, plan, account, and symbol. Each row includes
 * GL linking information and tax implication indicators for reporting.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-046
 */
class InvestmentTransactionReportService
{
    private $dao;

    public function __construct(TransactionReportDAO $dao = null)
    {
        $this->dao = $dao ?: new TransactionReportDAO();
    }

    /**
     * Search investment transactions across all transaction tables with
     * optional filtering by owner, date range, transaction type, plan,
     * account, and symbol.
     *
     * @param array $criteria {
     *     @var int|null   owner_id          Filter by owner (CRM person or plan owner)
     *     @var int|null   plan_id           Filter by specific plan
     *     @var string|null sub_type        Transaction type (contribution,
     *                                       withdrawal, purchase, sale, transfer,
     *                                       dividend, interest, etc.)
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
        return $this->dao->search($criteria, $limit, $offset);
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
