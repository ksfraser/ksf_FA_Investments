<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Service;

use Ksfraser\Investment\Engine\ValuationEngine;
use ksfraser\FrontAccounting\Investments\DAO\SecurityDAO;
use ksfraser\FrontAccounting\Investments\DAO\SecurityPriceDAO;
use ksfraser\FrontAccounting\Investments\DAO\HoldingDAO;
use ksfraser\FrontAccounting\Investments\DTO\SecurityDTO;
use ksfraser\FrontAccounting\Investments\DTO\HoldingDTO;

/**
 * Security service: registry, daily price upsert, holdings, revaluation.
 *
 * Securities behave like daily-quoted instruments; precious metals priced like
 * spot rates. Real estate uses appraisal/cost valuation.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-006
 */
class SecurityService
{
    private $dao;
    private $priceDao;
    private $holdingDao;
    private $valuation;

    public function __construct(SecurityDAO $dao = null, SecurityPriceDAO $priceDao = null, HoldingDAO $holdingDao = null, ValuationEngine $valuation = null)
    {
        $this->dao       = $dao ?: new SecurityDAO();
        $this->priceDao  = $priceDao ?: new SecurityPriceDAO();
        $this->holdingDao= $holdingDao ?: new HoldingDAO();
        $this->valuation = $valuation ?: new ValuationEngine();
    }

    public function search(array $criteria, int $limit = 100, int $offset = 0): array
    {
        return $this->dao->search($criteria, $limit, $offset);
    }

    public function exists(string $symbol): ?array
    {
        return $this->dao->getBySymbol($symbol);
    }

    public function create(SecurityDTO $dto): array
    {
        if ($this->dao->getBySymbol($dto->symbol)) {
            return ['success' => false, 'error' => 'Security symbol already exists: ' . $dto->symbol];
        }
        $id = $this->dao->create($dto);
        return ['success' => true, 'security_id' => $id];
    }

    public function update(SecurityDTO $dto): array
    {
        if (!$dto->security_id) {
            return ['success' => false, 'error' => 'security_id required'];
        }
        $ok = $this->dao->update($dto);
        return ['success' => (bool) $ok];
    }

    public function delete(int $security_id): array
    {
        $ok = $this->dao->delete($security_id);
        return ['success' => (bool) $ok];
    }

    public function upsertPrice(string $symbol, string $date, float $price, string $source = 'manual'): bool
    {
        return $this->priceDao->upsert($symbol, $date, $price, $source);
    }

    public function getLatestPrice(string $symbol): ?array
    {
        return $this->priceDao->getLatest($symbol);
    }

    public function getPriceHistory(string $symbol, int $limit = 30): array
    {
        return $this->priceDao->getHistory($symbol, $limit);
    }

    public function searchHoldings(array $criteria, int $limit = 100): array
    {
        return $this->holdingDao->search($criteria, $limit);
    }

    public function createHolding(HoldingDTO $dto): array
    {
        $valued = $this->valuation->valueHolding(
            $dto->quantity, $dto->market_price, $dto->cost_basis_per_unit
        );
        $dto->market_value      = $valued['market_value'];
        $dto->cost_basis        = $valued['cost_basis'];
        $dto->unrealized_gain_loss = $valued['unrealized_gain_loss'];
        $dto->last_reval_date   = $dto->last_reval_date ?: date('Y-m-d');
        $id = $this->holdingDao->create($dto);
        return ['success' => true, 'holding_id' => $id] + $valued;
    }

    public function updateHolding(HoldingDTO $dto): array
    {
        $valued = $this->valuation->valueHolding(
            $dto->quantity, $dto->market_price, $dto->cost_basis_per_unit
        );
        $dto->market_value      = $valued['market_value'];
        $dto->cost_basis        = $valued['cost_basis'];
        $dto->unrealized_gain_loss = $valued['unrealized_gain_loss'];
        $dto->last_reval_date   = date('Y-m-d');
        $ok = $this->holdingDao->update($dto);
        return ['success' => (bool) $ok] + $valued;
    }

    public function deleteHolding(int $holding_id): array
    {
        $ok = $this->holdingDao->delete($holding_id);
        return ['success' => (bool) $ok];
    }
}
