<?php
declare(strict_types=1);

namespace Ksfraser\FrontAccounting\Investments\Service;

use Ksfraser\Investments\Dto\InvestmentDto;
use Ksfraser\Investments\Dto\InvestmentRateDto;
use Ksfraser\Investments\Dto\RecurrentJournalTemplateDto;
use Ksfraser\Investments\Dto\ScheduleEntryDto;
use Ksfraser\Investments\Service\AmortizationService;
use Ksfraser\Investments\Service\GlPosterInterface;
use Ksfraser\Investments\Service\JournalPosterInterface;
use Ksfraser\Investments\Service\RecurrentJournalService;
use Ksfraser\FrontAccounting\Investments\Repository\FaInvestmentRepository;

/**
 * InvestmentManager — FA-side service that wires the standalone
 * InvestmentService to FA's database and GL layer.
 *
 * @package ksf_FA_Investments
 * @since   1.0.0
 *
 * @BABOK Related: FR-INV-001 (investment register)
 * @BABOK Related: FR-AM-002 (schedule calculation)
 * @BABOK Related: FR-AM-003 (GL journal entries)
 * @BABOK Related: FR-AM-004 (void and re-post on schedule change)
 * @BABOK Related: FR-AM-005 (investment events: extra / skip / lump sum)
 * @BABOK Related: FR-AM-009 (calculated sub-account GL codes)
 */
class InvestmentManager
{
    /** @var InvestmentService */
    private $service;
    /** @var RecurrentJournalService */
    private $journalService;
    /** @var GlPoster */
    private $glPoster;

    public function __construct(string $tablePrefix = '', array $glAccounts = array())
    {
        $loanRepo = new FaInvestmentRepository($tablePrefix);
        $calculator = new \Ksfraser\Investments\Calculator\ScheduleCalculator();
        $this->glPoster = new GlPoster($glAccounts);
        $this->journalService = new RecurrentJournalService($loanRepo, $this->glPoster);
        $this->service = new InvestmentService($loanRepo, $calculator, $this->glPoster, $this->journalService);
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
