<?php
/**
 * ksf_FA_Investments — single front controller.
 *
 * URL shape:
 *   index.php                                default tab (dashboard)
 *   index.php?view=plans                     read a tab (canonical)
 *   index.php?tab=plans                      alias
 *   index.php?view=plans&page=3              tab + paging
 *   index.php?view=plans&action=save         mutation
 *
 * @package ksf_FA_Investments
 * @since   2.4.3-1
 * @BABOK Related: FR-INV-008 front controller
 * @UML Note: APP_TAB_ARCHITECTURE.md §11 (host page = thin router)
 */

chdir(__DIR__);

if (file_exists(__DIR__ . '/bootstrap.php')) {
    require_once __DIR__ . '/bootstrap.php';
}

$path_to_root = "../..";

$frontController = new \ksfraser\FrontAccounting\Investments\App\InvestmentFrontController(
    new \ksfraser\FrontAccounting\Investments\App\InvestmentAppShell(),
    'SA_ksf_FA_InvestmentsVIEW',
    $path_to_root
);

// Phase A (global scope): security area must be known before session.inc.
// It can only come from tabs registered at shell-construction time; the
// register hook fires on boot() which needs a session. A tab contributed by
// another module opens the session under the fallback area; run() re-checks
// against its own area once boot() has run.
$page_security = $frontController->getSecurityArea();
include_once($path_to_root . "/includes/session.inc");
add_access_extensions();

// FA's bootstrap loads ui_controls only; ui.inc pulls in ui_lists/ui_input/etc.
// required by the tab controllers. Included here at global scope so
// $path_to_root resolves correctly; load_ui_includes is off in the controller.
include_once($path_to_root . "/includes/ui.inc");

// Phase B: boot + re-resolve, enforce security, render menu, dispatch.
$frontController->run();
