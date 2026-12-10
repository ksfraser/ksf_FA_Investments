<?php
declare(strict_types=1);

namespace Ksfraser\FrontAccounting\Investments\App;

use ksfraser\FrontAccounting\Common\App\AbstractAppShell;
use ksfraser\FrontAccounting\Common\App\TabRegistration;
use Ksfraser\FrontAccounting\Investments\Controller\InvestmentTabController;

/**
 * InvestmentAppShell — registers the investment CRUD tab.
 *
 * @package ksf_FA_Investments
 * @since   1.0.0
 *
 * @BABOK Related: FR-INV-001 (app shell)
 */
class InvestmentAppShell extends AbstractAppShell
{
    public function __construct(string $defaultView = 'loans')
    {
        parent::__construct('investments', 'index.php', 'view', $defaultView);
        $this->registerCoreTabs();
    }

    protected function registerCoreTabs(): void
    {
        $tabs = [
            ['key' => 'loans', 'label' => '&Investments', 'controller' => InvestmentTabController::class,
             'security' => 'SA_INVESTMENT_VIEW'],
            ['key' => 'suffix_map', 'label' => '&Suffix Map', 'controller' => SuffixMapTabController::class,
             'security' => 'SA_INVESTMENT_ADMIN'],
            ['key' => 'bank_accounts', 'label' => '&Bank Accounts', 'controller' => BankAccountTabController::class,
             'security' => 'SA_INVESTMENT_ADMIN'],
        ];

        $priority = 0;
        foreach ($tabs as $tab) {
            $this->registerTab(new TabRegistration(
                $tab['key'],
                $tab['label'],
                $tab['security'],
                $tab['controller'],
                $priority,
                0,
                null,
                null,
                array()
            ));
            $priority += 10;
        }
    }
}
