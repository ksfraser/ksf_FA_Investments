<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Service;

use Ksfraser\Investment\Engine\ValuationEngine;
use ksfraser\FrontAccounting\Investments\DAO\HoldingDAO;
use ksfraser\FrontAccounting\Investments\DAO\SecurityPriceDAO;
use ksfraser\FrontAccounting\Investments\DAO\GLMappingDAO;
use ksfraser\FrontAccounting\Investments\DAO\PlanDAO;

/**
 * Revaluation service: revalues all holdings at latest prices and posts
 * revaluation journals against unrealized gain/loss GL sub-accounts.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-006
 */
class RevaluationService
{
    private $holdingDao;
    private $priceDao;
    private $planDao;
    private $glMapping;
    private $valuation;

    public function __construct(HoldingDAO $holdingDao = null, SecurityPriceDAO $priceDao = null, PlanDAO $planDao = null, GLMappingDAO $glMapping = null, ValuationEngine $valuation = null)
    {
        $this->holdingDao = $holdingDao ?: new HoldingDAO();
        $this->priceDao   = $priceDao ?: new SecurityPriceDAO();
        $this->planDao    = $planDao ?: new PlanDAO();
        $this->glMapping  = $glMapping ?: new GLMappingDAO();
        $this->valuation  = $valuation ?: new ValuationEngine();
    }

    public function revaluePlan(int $plan_id, string $asOfDate): array
    {
        $plan = $this->planDao->get($plan_id);
        if (!$plan) {
            return ['success' => false, 'error' => 'Plan not found'];
        }
        if (!$plan['track_securities']) {
            return ['success' => false, 'error' => 'track_securities not enabled for plan'];
        }
        $holdings = $this->holdingDao->search(['plan_id' => $plan_id], 1000);
        $results = [];
        $totalGainLoss = 0.0;
        foreach ($holdings as $h) {
            $latest = $this->priceDao->getLatest($h['symbol'] ?? '');
            if (!$latest) {
                continue;
            }
            $newPrice = (float) $latest['price'];
            $oldPrice = (float) ($h['market_price'] ?? 0.0);
            $delta = $this->valuation->revaluationDelta(
                (float) $h['quantity'], $oldPrice, $newPrice
            );
            $totalGainLoss += $delta['gain_loss'];

            // Update holding.
            $dto = new \ksfraser\FrontAccounting\Investments\DTO\HoldingDTO(array_merge($h, [
                'market_price'         => $newPrice,
                'market_value'         => $delta['new_value'],
                'unrealized_gain_loss' => $delta['gain_loss'],
                'last_reval_date'      => $asOfDate,
            ]));
            $this->holdingDao->update($dto);

            // TODO: post revaluation journal via JournalPostingService when
            # unrealized gain/loss GL mapping is wired.
            $results[] = [
                'security_id' => $h['security_id'],
                'symbol'      => $h['symbol'] ?? '',
                'old_price'   => $oldPrice,
                'new_price'   => $newPrice,
                'gain_loss'   => $delta['gain_loss'],
            ];
        }

        hook_invoke_all('investment_revalued', [
            'plan_id' => $plan_id, 'date' => $asOfDate,
            'total_gain_loss' => $totalGainLoss, 'holdings' => count($results),
        ]);

        return ['success' => true, 'total_gain_loss' => $totalGainLoss, 'holdings' => $results];
    }
}
