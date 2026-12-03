<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\App;

use ksfraser\FrontAccounting\Common\App\AbstractAppShell;
use ksfraser\FrontAccounting\Common\App\TabRegistration;
use ksfraser\FrontAccounting\Investments\Controller\DashboardTabController;
use ksfraser\FrontAccounting\Investments\Controller\FeesTabController;
use ksfraser\FrontAccounting\Investments\Controller\IncomeTabController;
use ksfraser\FrontAccounting\Investments\Controller\IntegrityTabController;
use ksfraser\FrontAccounting\Investments\Controller\OwnersTabController;
use ksfraser\FrontAccounting\Investments\Controller\PricesTabController;
use ksfraser\FrontAccounting\Investments\Controller\PlansTabController;
use ksfraser\FrontAccounting\Investments\Controller\PurchaseTabController;
use ksfraser\FrontAccounting\Investments\Controller\RulesTabController;
use ksfraser\FrontAccounting\Investments\Controller\SaleTabController;
use ksfraser\FrontAccounting\Investments\Controller\SecuritiesTabController;
use ksfraser\FrontAccounting\Investments\Controller\TaxSlipTabController;
use ksfraser\FrontAccounting\Investments\Controller\TaxTabController;
use ksfraser\FrontAccounting\Investments\Controller\TransferTabController;
use ksfraser\FrontAccounting\Investments\Controller\WealthTabController;
use ksfraser\FrontAccounting\Investments\Controller\SetupTabController;
use ksfraser\FrontAccounting\Investments\Controller\ACBTabController;
use ksfraser\FrontAccounting\Investments\Controller\FixedIncomeTabController;
use ksfraser\FrontAccounting\Investments\Controller\BondTabController;
use ksfraser\FrontAccounting\Investments\Controller\RealEstateTabController;
use ksfraser\FrontAccounting\Investments\Controller\PreciousMetalsTabController;
use ksfraser\FrontAccounting\Investments\Controller\SegregatedFundTabController;
use ksfraser\FrontAccounting\Investments\Controller\AnnuityTabController;
use ksfraser\FrontAccounting\Investments\Controller\OptionsTabController;
use ksfraser\FrontAccounting\Investments\Controller\HBPLLPTabController;
use ksfraser\FrontAccounting\Investments\Controller\DeathEventTabController;
use ksfraser\FrontAccounting\Investments\Controller\TransactionReportTabController;

/**
 * InvestmentAppShell — application shell SRP for the Investments module.
 *
 * Registers the core tabs at construction time so the host page can resolve
 * the per-view security area BEFORE session.inc. Fires the
 * `invest_register_tabs` register-with-me hook on boot() so other modules can
 * contribute tabs.
 *
 * @package ksf_FA_Investments
 * @since   2.4.3-1
 * @BABOK Related: FR-INV-008 front controller, ARCH-INV-002
 */
class InvestmentAppShell extends AbstractAppShell
{
    public function __construct(string $defaultView = 'dashboard')
    {
        parent::__construct('investments', 'index.php', 'view', $defaultView);
        $this->registerCoreTabs();
    }

    protected function registerCoreTabs(): void
    {
        $tabs = [
            ['key' => 'dashboard',    'label' => '&Dashboard',     'controller' => DashboardTabController::class,     'security' => 'SA_ksf_FA_InvestmentsVIEW'],
            ['key' => 'plans',        'label' => '&Plans',         'controller' => PlansTabController::class,         'security' => 'SA_ksf_FA_InvestmentsVIEW'],
            ['key' => 'purchase',     'label' => '&Purchase',      'controller' => PurchaseTabController::class,     'security' => 'SA_ksf_FA_InvestmentsVIEW'],
            ['key' => 'sale',         'label' => '&Sale',          'controller' => SaleTabController::class,         'security' => 'SA_ksf_FA_InvestmentsVIEW'],
            ['key' => 'transfer',     'label' => '&Transfer',      'controller' => TransferTabController::class,     'security' => 'SA_ksf_FA_InvestmentsVIEW'],
            ['key' => 'securities',   'label' => '&Securities',    'controller' => SecuritiesTabController::class,    'security' => 'SA_ksf_FA_InvestmentsVIEW'],
            ['key' => 'tax',          'label' => '&Tax',           'controller' => TaxTabController::class,          'security' => 'SA_ksf_FA_InvestmentsVIEW'],
            ['key' => 'prices',       'label' => '&Prices',        'controller' => PricesTabController::class,       'security' => 'SA_ksf_FA_InvestmentsVIEW'],
            ['key' => 'integrity',    'label' => '&Integrity',     'controller' => IntegrityTabController::class,     'security' => 'SA_ksf_FA_InvestmentsMANAGE'],
            ['key' => 'owners',       'label' => '&Owners',        'controller' => OwnersTabController::class,       'security' => 'SA_ksf_FA_InvestmentsVIEW'],
            ['key' => 'wealth',       'label' => '&Wealth',        'controller' => WealthTabController::class,       'security' => 'SA_ksf_FA_InvestmentsVIEW'],
            ['key' => 'income',       'label' => '&Income',        'controller' => IncomeTabController::class,       'security' => 'SA_ksf_FA_InvestmentsVIEW'],
            ['key' => 'fees',         'label' => '&Fees',          'controller' => FeesTabController::class,         'security' => 'SA_ksf_FA_InvestmentsVIEW'],
            ['key' => 'rules',        'label' => '&Rules',         'controller' => RulesTabController::class,        'security' => 'SA_ksf_FA_InvestmentsVIEW'],
            ['key' => 'taxslip',      'label' => '&Tax Slips',     'controller' => TaxSlipTabController::class,      'security' => 'SA_ksf_FA_InvestmentsVIEW'],
            ['key' => 'acb',            'label' => '&ACB',           'controller' => ACBTabController::class,           'security' => 'SA_ksf_FA_InvestmentsVIEW'],
            ['key' => 'fixed_income',   'label' => '&Fixed Income',  'controller' => FixedIncomeTabController::class,   'security' => 'SA_ksf_FA_InvestmentsVIEW'],
            ['key' => 'bonds',          'label' => '&Bonds',         'controller' => BondTabController::class,          'security' => 'SA_ksf_FA_InvestmentsVIEW'],
            ['key' => 'real_estate',    'label' => '&Real Estate',   'controller' => RealEstateTabController::class,    'security' => 'SA_ksf_FA_InvestmentsVIEW'],
            ['key' => 'precious_metals','label' => '&Precious Metals','controller' => PreciousMetalsTabController::class,'security' => 'SA_ksf_FA_InvestmentsVIEW'],
            ['key' => 'seg_funds',      'label' => '&Seg Funds',     'controller' => SegregatedFundTabController::class,'security' => 'SA_ksf_FA_InvestmentsVIEW'],
            ['key' => 'annuities',      'label' => '&Annuities',     'controller' => AnnuityTabController::class,       'security' => 'SA_ksf_FA_InvestmentsVIEW'],
            ['key' => 'options',        'label' => '&Options',       'controller' => OptionsTabController::class,       'security' => 'SA_ksf_FA_InvestmentsVIEW'],
            ['key' => 'hbp_llp',        'label' => '&HBP/LLP',       'controller' => HBPLLPTabController::class,        'security' => 'SA_ksf_FA_InvestmentsVIEW'],
            ['key' => 'death_events',   'label' => '&Death Events',  'controller' => DeathEventTabController::class,      'security' => 'SA_ksf_FA_InvestmentsVIEW'],
            ['key' => 'transactions',   'label' => '&Transactions',  'controller' => TransactionReportTabController::class,'security' => 'SA_ksf_FA_InvestmentsVIEW'],
            ['key' => 'setup',          'label' => '&Setup',         'controller' => SetupTabController::class,         'security' => 'SA_ksf_FA_InvestmentsMANAGE'],
        ];

        $priority = 0;
        foreach ($tabs as $tab) {
            $this->registerTab(new TabRegistration(
                $tab['key'],
                $tab['label'],
                $tab['security'],
                $tab['controller'],
                $priority,
                0
            ));
            $priority += 10;
        }
    }
}
