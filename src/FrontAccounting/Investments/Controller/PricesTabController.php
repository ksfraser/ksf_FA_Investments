<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;
use ksfraser\FrontAccounting\Investments\DAO\SecurityDAO;
use ksfraser\FrontAccounting\Investments\DAO\SecurityPriceDAO;
use ksfraser\FrontAccounting\Investments\DTO\SecurityDTO;

/**
 * PricesTabController — review and manage security prices.
 *
 * Summary table shows either the latest price per symbol or the last N prices
 * for a symbol, selectable by radio. A filter DDL selects the symbol/asset
 * class. The entry form below adds or edits a price row; a Refresh button
 * (handled by the PricesService/cron) can pull prices from yfinance or a CSV.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-006, FR-INV-022
 */
class PricesTabController extends AbstractTabController
{
    protected $perPage = 20;

    protected function getPkField(): string
    {
        return 'price_id';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'entity'      => 'security_prices',
            'table'       => TB_PREF . 'ksf_investment_security_prices',
            'label'       => _('Security Price'),
            'labelPlural' => _('Security Prices'),
            'pk'          => 'price_id',
            'fields'      => [
                ['name' => 'symbol',    'label' => _('Symbol'),     'showInTable' => true,  'showInForm' => true],
                ['name' => 'date_',     'label' => _('Date'),       'showInTable' => true,  'showInForm' => true],
                ['name' => 'price',     'label' => _('Price'),      'showInTable' => true,  'showInForm' => true],
                ['name' => 'source',    'label' => _('Source'),     'showInTable' => true,  'showInForm' => true],
            ],
            'fk_ddls'   => [],
            'ddlHooks'  => [],
            'tableSettings' => [],
        ];
    }

    /**
     * Resolve the price-view radio from the request.
     *
     * @return string 'latest' or 'history'
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-022
     */
    private function priceView(): string
    {
        return isset($_GET['price_view']) && $_GET['price_view'] === 'history' ? 'history' : 'latest';
    }

    /**
     * Resolve the symbol filter from the request.
     *
     * @return string
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-022
     */
    private function symbolFilter(): string
    {
        return isset($_GET['symbol_filter']) ? (string) $_GET['symbol_filter'] : '';
    }

    protected function listRows(int $page, int $perPage): array
    {
        $dao = new SecurityPriceDAO();
        $symbol = $this->symbolFilter();
        if ($this->priceView() === 'history') {
            if ($symbol !== '') {
                return $dao->getPriceHistory($symbol, $perPage);
            }
            return $dao->search([], $perPage, ($page - 1) * $perPage);
        }
        // Latest price per symbol.
        return $dao->getLatestPrices($symbol, $perPage, ($page - 1) * $perPage);
    }

    protected function countRows(): int
    {
        $dao = new SecurityPriceDAO();
        $symbol = $this->symbolFilter();
        if ($this->priceView() === 'history' && $symbol !== '') {
            return count($dao->getPriceHistory($symbol, 10000));
        }
        return $dao->countAll();
    }

    protected function findRecord(string $pk): ?array
    {
        return null;
    }

    protected function createRecord(array $data)
    {
        $dao = new SecurityPriceDAO();
        return (int) $dao->upsert(
            $data['symbol'] ?? '',
            $data['date_'] ?? date('Y-m-d'),
            (float) ($data['price'] ?? 0.0),
            $data['source'] ?? 'manual'
        );
    }

    protected function updateRecord(string $pk, array $data): void
    {
        $dao = new SecurityPriceDAO();
        $dao->upsert(
            $data['symbol'] ?? '',
            $data['date_'] ?? date('Y-m-d'),
            (float) ($data['price'] ?? 0.0),
            $data['source'] ?? 'manual'
        );
    }

    protected function deleteRecord(string $pk): void
    {
        // Prices are retained; deletion not exposed.
    }

    /**
     * Distinct symbols for the filter DDL.
     *
     * @return array<int, array<string, mixed>>
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-022
     */
    public function symbolOptions(): array
    {
        $dao = new SecurityDAO();
        $securities = $dao->search([], 1000);
        $options = [];
        foreach ($securities as $s) {
            $options[] = [
                'value' => $s['symbol'],
                'label' => $s['symbol'] . ' — ' . $s['name'] . ' (' . $s['asset_class'] . ')',
            ];
        }
        return $options;
    }
}
