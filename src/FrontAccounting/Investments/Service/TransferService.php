<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Service;

use Ksfraser\Investment\Engine\JournalEntryBuilder;
use ksfraser\FrontAccounting\Investments\DAO\GLMappingDAO;
use ksfraser\FrontAccounting\Investments\DAO\HoldingDAO;
use ksfraser\FrontAccounting\Investments\DAO\InvTransDAO;
use ksfraser\FrontAccounting\Investments\DAO\PlanDAO;
use ksfraser\FrontAccounting\Investments\DAO\SecurityDAO;
use ksfraser\FrontAccounting\Investments\DTO\InvTransDTO;
use ksfraser\FrontAccounting\Investments\DTO\TransferDTO;

/**
 * Transfer service: moves a security holding in-kind from one account to
 * another (e.g. TFSA to TFSA at a different institution, or RRSP to RRIF).
 *
 * Same-type registered transfers produce no taxable event. Cross-type
   transfers are flagged as a potential deemed disposition.
 *
 * Source journal: Dr Source Funding / Cr Source Investment Asset.
 * Destination journal: Dr Destination Investment Asset / Cr Destination Funding.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-020
 */
class TransferService
{
    private $planDao;
    private $glMapping;
    private $poster;
    private $holdingDao;
    private $securityDao;
    private $journalBuilder;
    private $invTransDao;

    public function __construct(
        PlanDAO $planDao = null,
        GLMappingDAO $glMapping = null,
        JournalPostingService $poster = null,
        HoldingDAO $holdingDao = null,
        SecurityDAO $securityDao = null,
        InvTransDAO $invTransDao = null
    ) {
        $this->planDao     = $planDao ?: new PlanDAO();
        $this->glMapping   = $glMapping ?: new GLMappingDAO();
        $this->poster      = $poster ?: new JournalPostingService();
        $this->holdingDao  = $holdingDao ?: new HoldingDAO();
        $this->securityDao = $securityDao ?: new SecurityDAO();
        $this->journalBuilder = new JournalEntryBuilder();
        $this->invTransDao  = $invTransDao ?: new InvTransDAO();
    }

    public function create(TransferDTO $dto): array
    {
        $sourcePlan = $this->planDao->get($dto->source_plan_id);
        $destPlan   = $this->planDao->get($dto->destination_plan_id);
        if (!$sourcePlan) {
            return ['success' => false, 'error' => 'Source plan not found'];
        }
        if (!$destPlan) {
            return ['success' => false, 'error' => 'Destination plan not found'];
        }
        if (!empty($sourcePlan['death_date']) || !empty($destPlan['death_date'])) {
            return ['success' => false, 'error' => 'A plan is locked (death date set)'];
        }

        // Same beneficial owner check (via investor_id when set).
        if ($sourcePlan['investor_id'] && $destPlan['investor_id']
            && $sourcePlan['investor_id'] !== $destPlan['investor_id']) {
            return ['success' => false, 'error' => 'Source and destination plans have different beneficial owners'];
        }

        // Validate source holding quantity.
        $holdings = $this->holdingDao->search([
            'plan_id' => $dto->source_plan_id,
            'security_id' => $dto->security_id,
        ], 1);
        if (empty($holdings)) {
            return ['success' => false, 'error' => 'No holding for security ' . $dto->symbol . ' in source account'];
        }
        $holding = $holdings[0];
        if ((float) $holding['quantity'] < $dto->quantity) {
            return [
                'success' => false,
                'error' => 'Insufficient source quantity: available '
                    . number_format((float) $holding['quantity'], 6) . ', requested '
                    . number_format($dto->quantity, 6),
            ];
        }

        $sourceAsset   = $this->glMapping->getCode($sourcePlan['plan_type'], 'investment_asset');
        $sourceFunding = $this->glMapping->getCode($sourcePlan['plan_type'], 'funding_clearing');
        $destAsset     = $this->glMapping->getCode($destPlan['plan_type'], 'investment_asset');
        $destFunding   = $this->glMapping->getCode($destPlan['plan_type'], 'funding_clearing');
        if (!$sourceAsset || !$sourceFunding || !$destAsset || !$destFunding) {
            return ['success' => false, 'error' => 'GL mapping incomplete for source or destination plan type'];
        }

        $transferValue = $dto->transfer_value ?: ($dto->quantity * $dto->price);

        // Source journal: Dr Source Funding / Cr Source Investment Asset (transfer out).
        $sourceLines = [
            new \Ksfraser\Investment\VO\JournalLine($sourceFunding, $transferValue, 'Transfer out ' . $dto->symbol, $dto->transfer_date),
            new \Ksfraser\Investment\VO\JournalLine($sourceAsset, -$transferValue, 'Transfer out ' . $dto->symbol, $dto->transfer_date),
        ];
        $sourceTransNo = $this->poster->postJournal(ST_JOURNAL, $dto->transfer_date, $sourceLines, 'Transfer out ' . $dto->source_plan_id);
        if (!$sourceTransNo) {
            return ['success' => false, 'error' => 'Failed to post source transfer journal'];
        }
        $dto->source_gl_trans_id = $sourceTransNo;

        // Destination journal: Dr Destination Investment Asset / Cr Destination Funding (transfer in).
        $destLines = [
            new \Ksfraser\Investment\VO\JournalLine($destAsset, $transferValue, 'Transfer in ' . $dto->symbol, $dto->transfer_date),
            new \Ksfraser\Investment\VO\JournalLine($destFunding, -$transferValue, 'Transfer in ' . $dto->symbol, $dto->transfer_date),
        ];
        $destTransNo = $this->poster->postJournal(ST_JOURNAL, $dto->transfer_date, $destLines, 'Transfer in ' . $dto->destination_plan_id);
        if (!$destTransNo) {
            return ['success' => false, 'error' => 'Failed to post destination transfer journal'];
        }
        $dto->destination_gl_trans_id = $destTransNo;

        // Determine whether this is a taxable deemed disposition (cross-type).
        $dto->taxable_event = $sourcePlan['plan_type'] !== $destPlan['plan_type'];

        // Move holding: reduce source, create/update destination.
        $newSourceQty = (float) $holding['quantity'] - $dto->quantity;
        $costBasisMoved = round($dto->quantity * (float) ($holding['cost_basis_per_unit'] ?? 0.0), 2);
        $newSourceCost = round((float) $holding['cost_basis']) - $costBasisMoved;
        if ($newSourceCost < 0) {
            $newSourceCost = 0.0;
        }

        if ($newSourceQty <= 0) {
            $this->holdingDao->delete((int) $holding['holding_id']);
        } else {
            $srcDto = new \ksfraser\FrontAccounting\Investments\DTO\HoldingDTO(array_merge($holding, [
                'quantity'             => $newSourceQty,
                'cost_basis'           => $newSourceCost,
                'market_value'         => $newSourceQty * (float) ($holding['market_price'] ?? 0.0),
                'unrealized_gain_loss' => 0.0,
                'last_reval_date'      => $dto->transfer_date,
            ]));
            $this->holdingDao->update($srcDto);
        }

        // Destination: create or increase holding.
        $destHoldings = $this->holdingDao->search([
            'plan_id' => $dto->destination_plan_id,
            'security_id' => $dto->security_id,
        ], 1);
        $costPerUnit = $dto->price;
        $newDestQty = $dto->quantity;
        $newDestCost = $costBasisMoved;
        if (!empty($destHoldings)) {
            $destH = $destHoldings[0];
            $newDestQty = (float) $destH['quantity'] + $dto->quantity;
            $oldDestCost = (float) $destH['cost_basis'];
            $newDestCost = round($oldDestCost + $costBasisMoved, 2);
            $costPerUnit = $newDestQty > 0 ? $newDestCost / $newDestQty : $dto->price;
            $destDto = new \ksfraser\FrontAccounting\Investments\DTO\HoldingDTO(array_merge($destH, [
                'quantity'             => $newDestQty,
                'cost_basis_per_unit'  => $costPerUnit,
                'cost_basis'           => $newDestCost,
                'market_price'         => $dto->price,
                'market_value'         => $newDestQty * $dto->price,
                'unrealized_gain_loss' => 0.0,
                'last_reval_date'      => $dto->transfer_date,
            ]));
            $this->holdingDao->update($destDto);
        } else {
            $destDto = new \ksfraser\FrontAccounting\Investments\DTO\HoldingDTO([
                'plan_id'              => $dto->destination_plan_id,
                'security_id'          => $dto->security_id,
                'quantity'             => $newDestQty,
                'cost_basis_per_unit'  => $costPerUnit,
                'market_price'         => $dto->price,
                'market_value'         => $newDestQty * $dto->price,
                'cost_basis'           => $newDestCost,
                'unrealized_gain_loss' => 0.0,
                'last_reval_date'      => $dto->transfer_date,
            ]);
            $this->holdingDao->create($destDto);
        }

        hook_invoke_all('investment_transferred', [
            'source_plan_id' => $dto->source_plan_id,
            'destination_plan_id' => $dto->destination_plan_id,
            'security_id' => $dto->security_id,
            'symbol' => $dto->symbol,
            'quantity' => $dto->quantity,
            'transfer_value' => $transferValue,
            'taxable_event' => $dto->taxable_event,
            'source_gl_trans_id' => $sourceTransNo,
            'destination_gl_trans_id' => $destTransNo,
        ]);

        // Record both legs of the transfer in the investment transaction register.
        $this->invTransDao->create(new InvTransDTO([
            'plan_id'       => $dto->source_plan_id,
            'security_id'   => $dto->security_id,
            'symbol'        => $dto->symbol,
            'sub_type'      => 'transfer_out',
            'quantity'      => $dto->quantity,
            'price'         => $dto->price,
            'amount'        => $transferValue,
            'gl_trans_type' => ST_JOURNAL,
            'gl_trans_no'   => $sourceTransNo,
            'trans_date'    => $dto->transfer_date,
            'memo'          => 'Transfer out ' . $dto->symbol,
        ]));
        $this->invTransDao->create(new InvTransDTO([
            'plan_id'       => $dto->destination_plan_id,
            'security_id'   => $dto->security_id,
            'symbol'        => $dto->symbol,
            'sub_type'      => 'transfer_in',
            'quantity'      => $dto->quantity,
            'price'         => $dto->price,
            'amount'        => $transferValue,
            'gl_trans_type' => ST_JOURNAL,
            'gl_trans_no'   => $destTransNo,
            'trans_date'    => $dto->transfer_date,
            'memo'          => 'Transfer in ' . $dto->symbol,
        ]));

        return [
            'success' => true,
            'transfer_id' => $sourceTransNo,
            'source_gl_trans_id' => $sourceTransNo,
            'destination_gl_trans_id' => $destTransNo,
            'transfer_value' => $transferValue,
            'taxable_event' => $dto->taxable_event,
        ];
    }

    public function search(array $criteria, int $limit = 100): array
    {
        return [];
    }
}
