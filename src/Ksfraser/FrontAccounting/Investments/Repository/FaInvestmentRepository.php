<?php
declare(strict_types=1);

namespace Ksfraser\FrontAccounting\Investments\Repository;

use Ksfraser\Investments\Dto\InvestmentDto;
use Ksfraser\Investments\Dto\InvestmentEventDto;
use Ksfraser\Investments\Dto\InvestmentRateDto;
use Ksfraser\Investments\Dto\ScheduleEntryDto;
use Ksfraser\Investments\Repository\InvestmentRepositoryInterface;

/**
 * FA-native implementation of LoanRepositoryInterface.
 *
 * Uses FrontAccounting's procedural db_* API against tables prefixed with
 * TB_PREF.
 *
 * @since 1.0.0
 */
class FaInvestmentRepository implements InvestmentRepositoryInterface
{
    private string $prefix;

    public function __construct(string $prefix = '')
    {
        $this->prefix = $prefix;
    }

    private function table(string $name): string
    {
        return $this->prefix . $name;
    }

    public function insert(InvestmentDto $investment): int
    {
        global $db;
        $sql = "INSERT INTO " . $this->table('ksf_investment_loans') . "
            (borrower_name, borrower_type, registered_account_type, person_code, start_date,
             interest_rate, principal, term_years, payments_per_year,
             number_of_payments, contracted_payment, regular_payment, status,
             main_gl_liability, main_gl_interest, main_gl_cash,
             sub_account_liability, sub_account_interest, sub_account_cash,
             created_at)
            VALUES (
                " . db_escape($investment->investorName) . ",
                " . db_escape($investment->investorType) . ",
                " . db_escape($investment->registeredAccountType) . ",
                " . db_escape($investment->personCode) . ",
                '" . db_escape($investment->startDate) . "',
                " . (float)$investment->interestRate . ",
                " . (float)$investment->principal . ",
                " . (int)$investment->termYears . ",
                " . (int)$investment->paymentsPerYear . ",
                " . (int)$investment->numberOfPayments . ",
                " . ($investment->contractedPayment === null ? 'NULL' : (float)$investment->contractedPayment) . ",
                " . (float)$investment->regularPayment . ",
                " . db_escape($investment->status) . ",
                " . db_escape($investment->mainGlLiability) . ",
                " . db_escape($investment->mainGlInterest) . ",
                " . db_escape($investment->mainGlCash) . ",
                " . db_escape($investment->subAccountLiability) . ",
                " . db_escape($investment->subAccountInterest) . ",
                " . db_escape($investment->subAccountCash) . ",
                NOW()
            )";
        if (!db_query($sql, 'Could not insert investment')) {
            return 0;
        }
        return (int)db_insert_id($db, $this->table('ksf_investment_loans'));
    }

    public function findById(int $id): InvestmentDto
    {
        global $db;
        $sql = "SELECT * FROM " . $this->table('ksf_investment_loans')
            . " WHERE id = " . (int)$id;
        $res = db_query($sql, 'Could not fetch investment');
        $row = db_fetch_assoc($res);
        if (!$row) {
            throw new \Ksfraser\Investments\Exception\InvestmentNotFoundException($id);
        }
        return $this->rowToDto($row);
    }

    public function update(InvestmentDto $investment): void
    {
        global $db;
        if ($investment->id === null) {
            return;
        }
        $sql = "UPDATE " . $this->table('ksf_investment_loans') . " SET
            borrower_name   = " . db_escape($investment->investorName) . ",
            borrower_type   = " . db_escape($investment->borrowerType) . ",
            registered_account_type = " . db_escape($investment->registeredAccountType) . ",
            person_code           = " . db_escape($investment->personCode) . ",
            start_date      = '" . db_escape($investment->startDate) . "',
            interest_rate   = " . (float)$investment->interestRate . ",
            principal       = " . (float)$investment->principal . ",
            term_years      = " . (int)$investment->termYears . ",
            payments_per_year = " . (int)$investment->paymentsPerYear . ",
            number_of_payments = " . (int)$investment->numberOfPayments . ",
            contracted_payment = " . ($investment->contractedPayment === null ? 'NULL' : (float)$investment->contractedPayment) . ",
            regular_payment  = " . (float)$investment->regularPayment . ",
            status          = " . db_escape($investment->status) . ",
            main_gl_liability   = " . db_escape($investment->mainGlLiability) . ",
            main_gl_interest    = " . db_escape($investment->mainGlInterest) . ",
            main_gl_cash        = " . db_escape($investment->mainGlCash) . ",
            sub_account_liability = " . db_escape($investment->subAccountLiability) . ",
            sub_account_interest  = " . db_escape($investment->subAccountInterest) . ",
            sub_account_cash      = " . db_escape($investment->subAccountCash) . ",
            updated_at     = NOW()
            WHERE id = " . (int)$investment->id;
        db_query($sql, 'Could not update investment loan');
    }

    public function delete(int $id): void
    {
        global $db;
        db_query("DELETE FROM " . $this->table('ksf_investment_loans') .
            " WHERE id = " . (int)$id, 'Could not delete investment');
    }

    public function findAll(array $filters = []): array
    {
        global $db;
        $sql = "SELECT * FROM " . $this->table('ksf_investment_loans');
        $where = array();
        if (!empty($filters['status'])) {
            $where[] = "status = " . db_escape($filters['status']);
        }
        if (!empty($filters['borrowerType'])) {
            $where[] = "borrower_type = " . db_escape($filters['borrowerType']);
        }
        if (!empty($filters['borrowerName'])) {
            $where[] = "borrower_name LIKE " . db_escape('%' . $filters['borrowerName'] . '%');
        }
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY id DESC';
        $res = db_query($sql, 'Could not list investment loans');
        $out = [];
        while ($row = db_fetch_assoc($res)) {
            $out[] = $this->rowToDto($row);
        }
        return $out;
    }

    public function insertSchedule(int $investmentId, array $entries): void
    {
        global $db;
        foreach ($entries as $entry) {
            $sql = "INSERT INTO " . $this->table('ksf_investment_schedule') . "
                (investment_id, payment_number, payment_date, beginning_balance,
                 payment_amount, principal_payment, interest_payment, ending_balance)
                VALUES (
                    " . (int)$investmentId . ",
                    " . (int)$entry->paymentNumber . ",
                    '" . db_escape($entry->paymentDate) . "',
                    " . (float)$entry->beginningBalance . ",
                    " . (float)$entry->paymentAmount . ",
                    " . (float)$entry->principalPayment . ",
                    " . (float)$entry->interestPayment . ",
                    " . (float)$row->endingBalance . "
                )";
            db_query($sql, 'Could not insert investment schedule row');
        }
    }

    public function findSchedule(int $investmentId): array
    {
        global $db;
        $sql = "SELECT * FROM " . $this->table('ksf_investment_schedule')
            . " WHERE investment_id = " . (int)$investmentId
            . " ORDER BY payment_number";
        $res = db_query($sql, 'Could not fetch investment schedule');
        $out = [];
        while ($row = db_fetch_assoc($res)) {
            $out[] = new ScheduleEntryDto([
                'paymentNumber'   => $row['payment_number'],
                'paymentDate'     => $row['payment_date'],
                'beginningBalance'=> (float)$row['beginning_balance'],
                'paymentAmount'   => (float)$row['payment_amount'],
                'principalPayment'=> (float)$row['principal_payment'],
                'interestPayment' => (float)$row['interest_payment'],
                'endingBalance'   => (float)$row['ending_balance'],
            ]);
        }
        return $out;
    }

    public function insertInvestmentEvent(int $investmentId, InvestmentEventDto $event): int
    {
        global $db;
        $sql = "INSERT INTO " . $this->table('ksf_investment_loan_events') . "
            (investment_id, event_type, event_date, amount, notes)
            VALUES (
                " . (int)$investmentId . ",
                " . db_escape($event->eventType) . ",
                '" . db_escape($event->eventDate) . "',
                " . (float)$event->amount . ",
                " . db_escape($event->notes) . "
            )";
        if (!db_query($sql, 'Could not insert investment event')) {
            return 0;
        }
        return (int)db_insert_id($db, $this->table('ksf_investment_loan_events'));
    }

    public function getInvestmentRates(int $investmentId): array
    {
        global $db;
        $sql = "SELECT * FROM " . $this->table('ksf_investment_loan_rates')
            . " WHERE investment_id = " . (int)$investmentId
            . " ORDER BY effective_date, id";
        $res = db_query($sql, 'Could not fetch investment rates');
        $out = [];
        while ($row = db_fetch_assoc($res)) {
            $out[] = [
                'id'        => (int)$row['id'],
                'investment_id'   => (int)$row['investment_id'],
                'event_type' => $row['rate_type'],
                'event_date' => $row['effective_date'],
                'interest_rate'    => (float)$row['interest_rate'],
                'notes'     => $row['notes'] ?? '',
            ];
        }
        return $out;
    }

    public function insertInvestmentRate(int $investmentId, InvestmentRateDto $rate): int
    {
        global $db;
        $sql = "INSERT INTO " . $this->table('ksf_investment_loan_rates') . "
            (investment_id, effective_date, interest_rate, rate_type, notes)
            VALUES (
                " . (int)$investmentId . ",
                '" . db_escape($rate->effectiveDate) . "',
                " . (float)$rate->interestRate . ",
                " . db_escape($rate->rateType) . ",
                " . db_escape($rate->notes) . "
            )";
        if (!db_query($sql, 'Could not insert investment rate')) {
            return 0;
        }
        return (int)db_insert_id($db, $this->table('ksf_investment_loan_rates'));
    }

    public function replaceScheduleAfter(int $investmentId, string $fromDate, array $newRows): void
    {
        global $db;
        db_query("DELETE FROM " . $this->table('ksf_investment_schedule')
            . " WHERE investment_id = " . (int)$investmentId
            . " AND payment_date >= '" . db_escape($fromDate) . "'",
            'Could not delete future schedule rows');

        foreach ($newRows as $row) {
            $sql = "INSERT INTO " . $this->table('ksf_investment_schedule') . "
                (investment_id, payment_number, payment_date, beginning_balance,
                 payment_amount, principal_payment, interest_payment, ending_balance)
                VALUES (
                    " . (int)$investmentId . ",
                    " . (int)$row->paymentNumber . ",
                    '" . db_escape($row->paymentDate) . "',
                    " . (float)$row->beginningBalance . ",
                    " . (float)$row->paymentAmount . ",
                    " . (float)$row->principalPayment . ",
                    " . (float)$row->interestPayment . ",
                    " . (float)$row->endingBalance . "
                )";
            db_query($sql, 'Could not insert recalculated schedule row');
        }
    }

    private function rowToDto(array $row): InvestmentDto
    {
        return new InvestmentDto([
            'id'                => (int)($row['id'] ?? 0),
            'investorName'      => $row['borrower_name'] ?? '',
            'investorType'      => $row['borrower_type'] ?? '',
            'registeredAccountType' => $row['registered_account_type'] ?? '',
            'personId'          => isset($row['person_id']) && $row['person_id'] !== '' ? (int)$row['person_id'] : null,
            'personCode'        => $row['person_code'] ?? '',
            'startDate'         => $row['start_date'] ?? '',
            'interestRate'      => (float)($row['interest_rate'] ?? 0.0),
            'principal'         => (float)($row['principal'] ?? 0.0),
            'termYears'         => (int)($row['term_years'] ?? 0),
            'paymentsPerYear'   => (int)($row['payments_per_year'] ?? 12),
            'numberOfPayments'  => (int)($row['number_of_payments'] ?? 0),
            'contractedPayment' => isset($row['contracted_payment']) && $row['contracted_payment'] !== ''
                ? (float)$row['contracted_payment'] : null,
            'regularPayment'    => (float)($row['regular_payment'] ?? 0.0),
            'status'            => $row['status'] ?? 'active',
            'createdAt'         => $row['created_at'] ?? null,
            'mainGlLiability'   => $row['main_gl_liability'] ?? null,
            'mainGlInterest'    => $row['main_gl_interest'] ?? null,
            'mainGlCash'        => $row['main_gl_cash'] ?? null,
            'subAccountLiability' => $row['sub_account_liability'] ?? null,
            'subAccountInterest'  => $row['sub_account_interest'] ?? null,
            'subAccountCash'      => $row['sub_account_cash'] ?? null,
        ]);
    }
}
