<?php
/**
 * ksf_FA_Investments test bootstrap.
 *
 * Stubs FA runtime functions so the module's services/DAOs can be unit tested
 * without a live FrontAccounting instance. Loads the ksf-investment core
 * autoload and this module's composer autoload when present.
 */

// FA environment stubs.
defined('TB_PREF') || define('TB_PREF', '0_');
defined('ST_JOURNAL') || define('ST_JOURNAL', 0);
$GLOBALS['db'] = null;

if (!function_exists('db_query')) {
    function db_query($sql, $err_msg = '')
    {
        return isset($GLOBALS['FA_DB_STUB_RESULT']) ? $GLOBALS['FA_DB_STUB_RESULT'] : true;
    }
}
if (!function_exists('db_fetch_assoc')) {
    function db_fetch_assoc($res)
    {
        return isset($GLOBALS['FA_DB_STUB_ROWS']) ? array_shift($GLOBALS['FA_DB_STUB_ROWS']) : false;
    }
}
if (!function_exists('db_insert_id')) {
    function db_insert_id($db, $table = '')
    {
        return isset($GLOBALS['FA_DB_STUB_INSERT_ID']) ? (int) $GLOBALS['FA_DB_STUB_INSERT_ID'] : 1;
    }
}
if (!function_exists('mysqli_real_escape_string')) {
    function mysqli_real_escape_string($db, $string)
    {
        return addslashes($string);
    }
}
if (!function_exists('db_escape')) {
    function db_escape($string)
    {
        return addslashes($string);
    }
}

// Test-safe SQL escape helper (not a built-in, so it can be defined/stubbed).
if (!function_exists('ksf_inv_escape')) {
    function ksf_inv_escape($string)
    {
        return addslashes($string);
    }
}
if (!function_exists('get_company_currency')) {
    function get_company_currency()
    {
        return 'CAD';
    }
}
if (!function_exists('add_audit_trail')) {
    function add_audit_trail($type, $trans_no, $date)
    {
        return true;
    }
}
if (!function_exists('get_next_trans_no')) {
    function get_next_trans_no($type)
    {
        static $n = 1000;
        return $n++;
    }
}
if (!function_exists('hook_invoke_first')) {
    function hook_invoke_first($module, $verb, $data, $opts = null)
    {
        return null;
    }
}
if (!function_exists('hook_invoke_all')) {
    function hook_invoke_all($event, $data)
    {
        return null;
    }
}

// Load core package autoload if vendored.
$coreVendor = dirname(__DIR__) . '/../ksf_investment/vendor/autoload.php';
if (file_exists($coreVendor)) {
    require_once $coreVendor;
}
// Load this module autoload if vendored.
$moduleAutoload = dirname(__DIR__) . '/vendor/autoload.php';
if (file_exists($moduleAutoload)) {
    require_once $moduleAutoload;
}

// PSR-4 fallback for src when composer autoload is absent.
if (!class_exists(\Composer\Autoload\ClassLoader::class)) {
    return;
}
$loader = null;
foreach (\Composer\Autoload\ClassLoader::getRegisteredLoaders() as $l) {
    $loader = $l;
}
if ($loader) {
    $loader->addPsr4('Ksfraser\\Investment\\', dirname(__DIR__) . '/../ksf_investment/src/');
    $loader->addPsr4('ksfraser\\FrontAccounting\\Investments\\', dirname(__DIR__) . '/src/');
}
