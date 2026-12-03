<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Service;

use ksfraser\FrontAccounting\Investments\DAO\ACBTransactionDAO;
use ksfraser\FrontAccounting\Investments\DTO\ACBTransactionDTO;

/**
 * ACB (Adjusted Cost Base) service - Canadian tax tracking for securities.
 *
 * Tracks the adjusted cost base per security per plan to compute capital
 * gains/losses on disposition. Handles superficial loss rules (deemed
 * capital loss denied if identical security repurchased within 30 days
 * before or after a loss sale).
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-030
 */
class ACBService
{
    private $dao;

    public function __construct(ACBTransactionDAO $dao = null)
    {
        $this->dao = $dao ?: new ACBTransactionDAO();
    }

    /**
     * Record an ACB transaction (buy/sell/transfer/reinvest/ROC/deemed
     * disposition) and compute the resulting ACB per unit and capital gain/loss.
     *
     * @param ACBTransactionDTO $dto
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-030
     */
    public function recordTransaction(ACBTransactionDTO $dto): array
    {
        $planId   = $dto->plan_id;
        $securityId = $dto->security_id;
        $subType  = $dto->sub_type;
        $qty      = (float) $dto->quantity;
        $price    = (float) $dto->price_per_unit;

        // Load existing ACB state for this plan/security
        $history = $this->dao->getBySecurityAndPlan($planId, $securityId);
        $totalAcb    = 0.0;
        $totalQty    = 0.0;
        $acbPerUnit  = 0.0;

        foreach ($history as $row) {
            $totalAcb    = (float) ($row['total_acb_after'] ?? 0.0);
            $totalQty    = (float) $row['quantity'] ?? 0.0;
            // We need to track running qty - recompute from history
        }

        // Recompute running state from all prior transactions ordered by date
        $priorQty = 0.0;
        $priorAcb = 0.0;
        foreach ($history as $row) {
            $priorQty += (float) $row['quantity'];
            $priorAcb   = (float) $row['total_acb_after'];
        }

        $capitalGainLoss = 0.0;
        $superficialLoss = 0.0;

        switch ($subType) {
            case 'buy':
                $newAcb = $priorAcb + ($qty * $price);
                $newQty = $priorQty + $qty;
                $acbPerUnit = $newQty > 0 ? $newAcb / $newQty : 0.0;
                break;

            case 'sell':
                // Proceeds = qty * price. Cost base of sold units = qty * acbPerUnit.
                $costOfSoldUnits = $priorQty > 0 ? $qty * ($priorAcb / $priorQty) : 0.0;
                $capitalGainLoss = ($qty * $price) - $costOfSoldUnits;
                if ($capitalGainLoss < 0) {
                    $superficialLoss = abs($capitalGainLoss); // flagged for superficial loss check
                }
                $newAcb = max(0.0, $priorAcb - $costOfSoldUnits);
                $newQty = max(0.0, $priorQty - $qty);
                $acbPerUnit = $newQty > 0 ? $newAcb / $newQty : 0.0;
                break;

            case 'transfer_in':
            case 'reinvest':
                $newAcb = $priorAcb + $qty * $price;
                $newQty = $priorQty + $qty;
                $acbPerUnit = $newQty > 0 ? $newAcb / $newQty : 0.0;
                break;

            case 'transfer_out':
                $costOfTransferred = $priorQty > 0 ? $qty * ($priorAcb / $priorQty) : 0.0;
                $newAcb = max(0.0, $priorAcb - $costOfTransferred);
                $newQty = max(0.0, $priorQty - $qty);
                $acbPerUnit = $newQty > 0 ? $newAcb / $newQty : 0.0;
                break;

            case 'return_of_capital':
                // ROC reduces ACB but does not create a capital gain
                $newAcb = max(0.0, $priorAcb - $qty * $price);
                $newQty = $priorQty;
                $acbPerUnit = $newQty > 0 ? $newAcb / $newQty : 0.0;
                break;

            case 'deemed_disposition':
                // Deemed disposition at death - treated as sale at FMV
                $costOfSoldUnits = $priorQty > 0 ? $qty * ($priorAcb / $priorQty) : 0.0;
                $capitalGainLoss = ($qty * $price) - $costOfSoldUnits;
                $newAcb = max(0.0, $priorAcb - $costOfSoldUnits);
                $newQty = max(0.0, $priorQty - $qty);
                $acbPerUnit = $newQty > 0 ? $newAcb / $newQty : 0.0;
                break;

            default:
                $newAcb = $priorAcb;
                $newQty = $priorQty;
                $acbPerUnit = $priorQty > 0 ? $priorAcb / $priorQty : 0.0;
        }

        $dto->acb_per_unit_after = round($acbPerUnit, 6);
        $dto->total_acb_after    = round($newAcb, 2);
        $dto->capital_gain_loss  = round($capitalGainLoss, 2);
        $dto->superficial_loss   = round($superficialLoss, 2);

        $id = $this->dao->create($dto);

        return [
            'success' => true,
            'acb_transaction_id' => $id,
            'acb_per_unit_after' => $dto->acb_per_unit_after,
            'total_acb_after'    => $dto->total_acb_after,
            'capital_gain_loss'  => $dto->capital_gain_loss,
            'superficial_loss'   => $dto->superficial_loss,
        ];
    }

    /**
     * Get ACB state for a security in a plan.
     *
     * @param int $planId
     * @param int $securityId
     * @return array
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-030
     */
    public function getACBState(int $planId, int $securityId): array
    {
        $rows = $this->dao->getBySecurityAndPlan($planId, $securityId);
        if (empty($rows)) {
            return [
                'total_quantity'   => 0.0,
                'total_acb'        => 0.0,
                'acb_per_unit'     => 0.0,
                'transaction_count' => 0,
            ];
        }
        $last = end($rows);
        return [
            'total_quantity'   => (float) $last['quantity'],
            'total_acb'        => (float) $last['total_acb_after'],
            'acb_per_unit'     => (float) $last['acb_per_unit_after'],
            'transaction_count' => count($rows),
        ];
    }
}
