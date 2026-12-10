<?php
declare(strict_types=1);

namespace Ksfraser\FrontAccounting\Investments\Service;

use Ksfraser\Investments\Dto\InvestmentDto;
use Ksfraser\Investments\Dto\RecurrentJournalTemplateDto;
use Ksfraser\Investments\Dto\ScheduleEntryDto;
use Ksfraser\Investments\Repository\InvestmentRepositoryInterface;

/**
 * InvestmentManager — FA-side service that wires the standalone
 * InvestmentService to FA's database and GL layer.
 *
 * @package ksf_FA_Investments
 * @since   1.0.0
 *
 * @BABOK Related: FR-INV-001 (loan register)
 * @BABOK Related: FR-AM-002 (schedule calculation)
 * @BABOK Related: FR-AM-003 (GL journal entries)
 */
class InvestmentManager
{
    /** @var \Ksfraser\Investments\Service\InvestmentService */
    private $service;
    /** @var RecurrentJournalService */
    private $journalService;
    /** @var GlPoster */
    private $glPoster;

    /**
     * @param string $tablePrefix company table prefix (TB_PREF)
     * @param array  $glAccounts  { loan_liability, interest_expense, cash_bank }
     */
    public function __construct(string $tablePrefix = '', array $glAccounts = array())
    {
        $loanRepo = new \Ksfraser\FrontAccounting\Investments\Repository\FaInvestmentRepository($tablePrefix);
        $calculator = new \Ksfraser\Investments\Calculator\ScheduleCalculator();
        $this->glPoster = new GlPoster($glAccounts);
        $this->journalService = new RecurrentJournalService($loanRepo, $this->glPoster);
        $this->service = new \Ksfraser\Investments\Service\InvestmentService($loanRepo, $calculator, $this->glPoster, $this->journalService);
    }

    public function originateInvestment(array $input): int
    {
        return $this->service->originateInvestment($input);
    }

    public function getInvestmentWithSchedule(int $id): array
    {
        return $this->service->getInvestmentWithSchedule($id);
    }

    public function listInvestments(array $filters = []): array
    {
        return $this->service->listInvestments($filters);
    }

    public function recordExtraPayment(int $investmentId, string $eventDate, float $amount, string $notes = ''): void
    {
        $this->service->recordExtraPayment($investmentId, $eventDate, $amount, $notes);
    }

    public function recordSkipPayment(int $investmentId, string $eventDate, float $amount, string $notes = ''): void
    {
        $this->service->recordSkipPayment($investmentId, $eventDate, $amount, $notes);
    }

    public function recordDoublePayment(int $investmentId, string $eventDate, string $notes = ''): void
    {
        $this->service->recordDoublePayment($investmentId, $eventDate, $notes);
    }

    public function recordLumpSumPayment(int $investmentId, string $eventDate, float $amount, string $notes = ''): void
    {
        $this->service->recordLumpSumPayment($investmentId, $eventDate, $amount, $notes);
    }

    public function recordRateChange(int $investmentId, string $effectiveDate, float $interestRate, string $notes = ''): void
    {
        $this->service->recordRateChange($investmentId, $effectiveDate, $interestRate, $notes);
    }

    public function generateJournalEntries(int $investmentId, RecurrentJournalTemplateDto $template): array
    {
        return $this->journalService->generateEntries($investmentId, $template);
    }

    public function postJournalEntries(int $investmentId, RecurrentJournalTemplateDto $template): int
    {
        return $this->journalService->postEntries($investmentId, $template);
    }

    public function voidAndRepostFuture(int $investmentId, RecurrentJournalTemplateDto $template, string $fromDate): int
    {
        return $this->journalService->voidAndRepostFuture($investmentId, $template, $fromDate);
    }

    public function setGlAccounts(array $accounts): void
    {
        $this->glPoster->setAccounts($accounts);
    }
}
