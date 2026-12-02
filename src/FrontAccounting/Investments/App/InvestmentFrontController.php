<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\App;

use ksfraser\FrontAccounting\Common\App\AbstractFrontController;
use ksfraser\FrontAccounting\Common\App\TabRegistration;

/**
 * InvestmentFrontController — reduced to a declaration.
 *
 * Everything the old preamble did by hand now lives in AbstractFrontController.
 * The subclass pins the Investments URL surface and supplies the page title.
 *
 * Options:
 *   tab_param       'view' — canonical tab selector.
 *   alias_param     'tab'  — accepted, never emitted.
 *   normalise_get   false  — keep ?view= on pager links.
 *   load_ui_includes false — index.php includes includes/ui.inc at global scope.
 *
 * @package ksf_FA_Investments
 * @since   2.4.3-1
 * @BABOK Related: FR-INV-008 front controller, ARCH-INV-002
 */
class InvestmentFrontController extends AbstractFrontController
{
    public static function defaultOptions(): array
    {
        return [
            'tab_param'        => 'view',
            'alias_param'      => 'tab',
            'normalise_get'    => false,
            'load_ui_includes' => false,
        ];
    }

    public function __construct(
        \ksfraser\FrontAccounting\Common\App\AbstractAppShell $appShell,
        string $fallbackSecurity,
        string $pathToRoot = '',
        array $options = []
    ) {
        parent::__construct(
            $appShell,
            $fallbackSecurity,
            $pathToRoot,
            $options + self::defaultOptions()
        );
    }

    protected function getPageTitle(): string
    {
        return _("Investments");
    }

    protected function dispatchAction(TabRegistration $tab, string $action): void
    {
        // Controllers own their verbs inside run(); reproduce existing
        // behaviour by dispatching the tab unconditionally after enforcement.
        $this->getAppShell()->dispatch($tab->getKey());
    }
}
