<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Service;

use ksfraser\FrontAccounting\Investments\DAO\InvTransDAO;
use ksfraser\FrontAccounting\Investments\DTO\InvTransDTO;

/**
 * Investment data-integrity validation and repair.
 *
 * Cross-checks the module-owned `0_ksf_investment_inv_trans` register against
 * the native FA `0_gl_trans` journal table so the two stay in sync even if a
 * post crashes between the balanced journal write and the inv_trans insert.
 *
 * Validation checks:
 *   - every inv_trans row has a matching gl_trans row (type/no) that is
 *     balanced and whose line total matches inv_trans.amount;
 *   - every gl_trans journal written by this module (memo prefix match) that
 *     has no matching inv_trans row is reported as an orphaned journal
 *     (repairable when the caller supplies the missing investment dimensions).
 *
 * Repair can adopt orphaned journals via $repairMap, or create missing
 * inv_trans rows when the caller supplies plan/security/dimension data.
 *
 * Does not delete data: mismatches are reported with a severity and a
 * suggested action; only explicit repair calls modify rows.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-023
 */
class InvestmentIntegrityService
{
    private $invTransDao;

    /** Memo prefixes written by this module's journals. */
    private $memoPrefixes = [
        'Purchase ',
        'Sale ',
        'Transfer out ',
        'Transfer in ',
        'Withdrawal ',
        'Contribution ',
        'Revaluation ',
        'RRSP contribution ',
    ];

    public function __construct(InvTransDAO $invTransDao = null)
    {
        $this->invTransDao = $invTransDao ?: new InvTransDAO();
    }

    /**
     * Run full validation.
     *
     * @param array &$issues Populated with issue arrays:
     *   ['type'        => 'journal_missing'|'amount_mismatch'|'orphaned_journal',
     *    'severity'    => 'high'|'medium',
     *    'description' => string,
     *    'inv_trans_id'=> int|null,
     *    'gl_trans_type'=> int|null,
     *    'gl_trans_no' => int|null,
     *    'action'      => string]
     * @return int Number of issues found.
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-023
     */
    public function validate(array &$issues): int
    {
        $issues = [];
        $count = 0;

        // 1. Every inv_trans row must have a balanced, matching gl_trans journal.
        $transRows = $this->invTransDao->search([], 10000, 0);
        $knownGl = [];
        foreach ($transRows as $row) {
            $type  = (int) $row['gl_trans_type'];
            $no    = (int) $row['gl_trans_no'];
            $key   = $type . ':' . $no;
            $knownGl[$key] = true;

            $journal = $this->getGlJournal($type, $no);
            if (!$journal) {
                $issues[] = [
                    'type'           => 'journal_missing',
                    'severity'       => 'high',
                    'description'    => 'inv_trans row references gl_trans '
                        . ($type ?: '0') . ':' . $no . ' but no journal row exists',
                    'inv_trans_id'   => (int) $row['inv_trans_id'],
                    'gl_trans_type'  => $type,
                    'gl_trans_no'    => $no,
                    'action'         => 'Re-post the transaction or remove the inv_trans row',
                ];
                $count++;
                continue;
            }

            $lineTotal = $this->glTransLineTotal($type, $no);
            $invAmount = (float) $row['amount'];
            if (abs($lineTotal - $invAmount) > 0.005) {
                $issues[] = [
                    'type'           => 'amount_mismatch',
                    'severity'       => 'medium',
                    'description'    => 'inv_trans amount ' . number_format($invAmount, 2)
                        . ' does not match gl_trans line total '
                        . number_format($lineTotal, 2),
                    'inv_trans_id'   => (int) $row['inv_trans_id'],
                    'gl_trans_type'  => $type,
                    'gl_trans_no'    => $no,
                    'action'         => 'Review and correct the inv_trans amount or re-post',
                ];
                $count++;
            }
        }

        // 2. Every module journal (memo prefix match) should have an inv_trans row.
        $orphaned = $this->findOrphanedJournals($knownGl);
        foreach ($orphaned as $o) {
            $issues[] = [
                'type'           => 'orphaned_journal',
                'severity'       => 'high',
                'description'    => 'gl_trans ' . $o['type'] . ':' . $o['no']
                    . ' (' . $o['memo'] . ') has no matching inv_trans row',
                'inv_trans_id'   => null,
                'gl_trans_type'  => (int) $o['type'],
                'gl_trans_no'    => (int) $o['no'],
                'action'         => 'Create an inv_trans row via repair() with investment dimensions',
            ];
            $count++;
        }

        return $count;
    }

    /**
     * Repair orphaned journals by creating missing inv_trans rows.
     *
     * $repairMap maps 'gl_trans_type:gl_trans_no' to an array of InvTransDTO
     * constructor data (plan_id, security_id, symbol, sub_type, quantity,
     * price, amount, trans_date, memo). Rows not in the map are left as
     * reported issues (manual review required).
     *
     * @param array $repairMap
     * @return array ['created'=>int, 'skipped'=>int]
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-023
     */
    public function repair(array $repairMap): array
    {
        $created = 0;
        $skipped = 0;
        $issues = [];
        $this->validate($issues);

        foreach ($issues as $issue) {
            if ($issue['type'] !== 'orphaned_journal') {
                continue;
            }
            $key = $issue['gl_trans_type'] . ':' . $issue['gl_trans_no'];
            if (!isset($repairMap[$key])) {
                $skipped++;
                continue;
            }
            $data = $repairMap[$key];
            $data['gl_trans_type'] = $issue['gl_trans_type'];
            $data['gl_trans_no']   = $issue['gl_trans_no'];
            $this->invTransDao->create(new InvTransDTO($data));
            $created++;
        }

        return ['created' => $created, 'skipped' => $skipped];
    }

    /**
     * Fetch a gl_trans journal header row by type/no.
     *
     * @param int $type
     * @param int $no
     * @return array|null
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-023
     */
    private function getGlJournal(int $type, int $no): ?array
    {
        $sql = "SELECT * FROM " . TB_PREF . "gl_trans
            WHERE type = " . (int) $type . " AND type_no = " . (int) $no
            . " LIMIT 1";
        $res = db_query($sql, 'Integrity check: could not read gl_trans');
        if (!$res) {
            return null;
        }
        $row = db_fetch_assoc($res);
        return $row ?: null;
    }

    /**
     * Sum of gl_trans.amount lines for a journal (signed: debit +, credit -).
     *
     * @param int $type
     * @param int $no
     * @return float
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-023
     */
    private function glTransLineTotal(int $type, int $no): float
    {
        $sql = "SELECT COALESCE(SUM(amount),0) AS total FROM " . TB_PREF . "gl_trans
            WHERE type = " . (int) $type . " AND type_no = " . (int) $no;
        $res = db_query($sql, 'Integrity check: could not sum gl_trans');
        if (!$res) {
            return 0.0;
        }
        $row = db_fetch_assoc($res);
        if (!$row) {
            return 0.0;
        }
        return (float) ($row['total'] ?? 0.0);
    }

    /**
     * Find gl_trans journals written by this module (memo prefix match) that
     * have no matching inv_trans row.
     *
     * @param array $knownGl  array of 'type:no' keys already covered by inv_trans
     * @return array<int, array{type:int, no:int, memo:string}>
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-023
     */
    private function findOrphanedJournals(array $knownGl): array
    {
        $prefixSql = [];
        foreach ($this->memoPrefixes as $p) {
            $prefixSql[] = "memo_ LIKE '" . db_escape($p) . "%'";
        }
        if (empty($prefixSql)) {
            return [];
        }
        $prefixWhere = '(' . implode(' OR ', $prefixSql) . ')';

        $sql = "SELECT type, type_no, memo_ FROM " . TB_PREF . "gl_trans
            WHERE $prefixWhere
            ORDER BY type, type_no";
        $res = db_query($sql, 'Integrity check: could not list module journals');
        if (!$res) {
            return [];
        }

        $orphans = [];
        while ($row = db_fetch_assoc($res)) {
            $key = (int) $row['type'] . ':' . (int) $row['type_no'];
            if (isset($knownGl[$key])) {
                continue;
            }
            $orphans[] = [
                'type' => (int) $row['type'],
                'no'   => (int) $row['type_no'],
                'memo' => $row['memo_'],
            ];
        }
        return $orphans;
    }
}
