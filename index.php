<?php
declare(strict_types=1);

use ksfraser\FrontAccounting\Investments\App\InvestmentFrontController;
use ksfraser\FrontAccounting\Investments\App\InvestmentAppShell;

$path_to_root = '../..';

if (file_exists(__DIR__ . '/bootstrap.php')) {
    require_once __DIR__ . '/bootstrap.php';
}

// Ensure Composer autoloader is registered before instantiating app classes.
// hooks.php (loaded via session.inc below) also calls ComposerDependencies::ensure(),
// but index.php instantiates InvestmentFrontController/InvestmentAppShell
// *before* session.inc is included, so the autoloader must be available here.
require_once __DIR__ . '/ComposerDependencies.php';
\ksfraser\FrontAccounting\Investments\Utils\ComposerDependencies::ensure(__DIR__);
$autoload_path = __DIR__ . '/vendor/autoload.php';
if (file_exists($autoload_path)) {
    require_once $autoload_path;
}

$frontController = new InvestmentFrontController(
    new InvestmentAppShell(),
    'SA_INVESTMENT_VIEW',
    $path_to_root
);

$page_security = $frontController->getSecurityArea();
include_once($path_to_root . "/includes/session.inc");
add_access_extensions();
include_once($path_to_root . "/includes/ui.inc");

$frontController->run();
