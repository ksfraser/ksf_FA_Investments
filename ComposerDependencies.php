<?php

declare(strict_types=1);

/**
 * Composer bootstrap guard — per-module copy for ksf_FA_Investments.
 *
 * Call it at the VERY TOP of hooks.php, before any other requires:
 *
 *     require_once __DIR__ . '/ComposerDependencies.php';
 *     \ksfraser\FrontAccounting\Investments\Utils\ComposerDependencies::ensure(__DIR__);
 *
 * @since 1.0.0
 * @BABOK Related: NFR-INV-003 composer dependencies
 */

namespace ksfraser\FrontAccounting\Investments\Utils;

$ksfModuleComposerDepsNamespace = __NAMESPACE__;
$ksfModuleComposerDepsClass = 'ComposerDependencies';
$ksfModuleComposerDepsSentinel = 'KSF_FA_COMPOSER_DEPENDENCIES_' . md5($ksfModuleComposerDepsNamespace);
$ksfModuleComposerDepsWasDeclared = class_exists($ksfModuleComposerDepsNamespace . '\\' . $ksfModuleComposerDepsClass, false);

if (!defined($ksfModuleComposerDepsSentinel) && !$ksfModuleComposerDepsWasDeclared) {
    define($ksfModuleComposerDepsSentinel, true);

    final class ComposerDependencies
    {
        public static function ensure(string $moduleDir): bool
        {
            $autoloadPath = $moduleDir . '/vendor/autoload.php';
            if (file_exists($autoloadPath)) {
                return true;
            }

            $composerPath = $moduleDir . '/composer.json';
            if (!file_exists($composerPath)) {
                return false;
            }

            chdir($moduleDir);
            $output = [];
            $returnCode = 0;
            exec('composer install --no-interaction --prefer-dist 2>&1', $output, $returnCode);
            if ($returnCode !== 0) {
                error_log('KSF Module: composer install failed: ' . implode("\n", $output));
            }

            return file_exists($autoloadPath);
        }
    }
}
