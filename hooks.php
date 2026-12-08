<?php
declare(strict_types=1);

require_once __DIR__ . '/ComposerDependencies.php';
\ksfraser\FrontAccounting\Investments\Utils\ComposerDependencies::ensure(__DIR__);

$autoload_path = dirname(__FILE__) . '/vendor/autoload.php';
if (file_exists($autoload_path)) {
    require_once $autoload_path;
}

define('SS_ksf_FA_Investments', 203 << 8);
if (!defined('SA_INVESTMENT_VIEW')) {
    define('SA_INVESTMENT_VIEW', SS_ksf_FA_Investments | 1);
    define('SA_INVESTMENT_MANAGE', SS_ksf_FA_Investments | 2);
    define('SA_INVESTMENT_ADMIN', SS_ksf_FA_Investments | 3);
}

/**
 * ksf_FA_Investments Module Hooks for FrontAccounting
 *
 * FA adapter over ksfraser/ksf-investments standalone business logic.
 *
 * @package ksf_FA_Investments
 * @since   1.0.0
 *
 * @BABOK Related: FR-INV-001 (investment register)
 * @BABOK Related: FR-AM-002 (schedule calculation)
 * @BABOK Related: FR-AM-003 (GL journal entries)
 */
class hooks_ksf_FA_Investments extends hooks
{
    var $module_name = 'ksf_FA_Investments';
    var $version     = '1.0.0';

    /**
     * Define security areas and sections.
     *
     * @return array [$security_areas, $security_sections]
     */
    function install_access() {
        $security_sections[SS_ksf_FA_Investments] = _("Investment Management");

        $security_areas['SA_INVESTMENT_VIEW']   = array(SA_INVESTMENT_VIEW,   _("View Investments"));
        $security_areas['SA_INVESTMENT_MANAGE'] = array(SA_INVESTMENT_MANAGE, _("Manage Investments"));
        $security_areas['SA_INVESTMENT_ADMIN']  = array(SA_INVESTMENT_ADMIN,  _("Administer Investments"));

        return array($security_areas, $security_sections);
    }

    /**
     * Activate extension — installs schema via update_databases().
     *
     * @param int    $company
     * @param bool   $check_only
     * @return bool
     */
    function activate_extension($company, $check_only = true) {
        $this->ensure_composer_dependencies();

        if (!$check_only) {
            $updates = array(
                '0_ksf_investment_loans.sql'        => array('ksf_investment_loans'),
                '0_ksf_investment_schedule.sql'     => array('ksf_investment_schedule'),
                '0_ksf_investment_loan_events.sql'  => array('ksf_investment_loan_events'),
                '0_ksf_investment_loan_rates.sql'   => array('ksf_investment_loan_rates'),
            );
            $ok = $this->update_databases($company, $updates, false);
            return $ok;
        }

        return true;
    }

    /**
     * Deactivate extension — drops nothing by default (data preserved).
     *
     * @param int    $company
     * @param bool   $check_only
     * @return bool
     */
    function deactivate_extension($company, $check_only = true) {
        if ($check_only) {
            return parent::deactivate_extension($company, $check_only);
        }
        foreach (glob(__DIR__ . '/sql/*_uninstall.sql') as $file) {
            global $db_connections;
            $conn = $db_connections[($company == -1) ? 0 : $company];
            db_import($file, $conn);
        }
        remove_security_section(SS_ksf_FA_Investments);
        return parent::deactivate_extension($company, $check_only);
    }

    /**
     * Register the amortization application tab under the GL menu.
     */
    function install_options($app) {
        global $path_to_root;
        if ($app->id !== 'GL') {
            return;
        }
        $base = $path_to_root . '/modules/' . $this->module_name . '/index.php';
        $app->add_rapp_function(
            3, _("Investments"), $base . '?view=loans', SA_INVESTMENT_VIEW, MENU_GL
        );
    }

    /**
     * Advertise module capabilities for discovery protocol.
     *
     * @return array
     */
    protected function _getAdvertisedValues(): array {
        return array(
            'investment.hooks_version' => '1.0',
            'investment.module_version' => '1.0.0',
            'investment.features' => array('investments', 'schedule', 'gl_posting'),
        );
    }

    public function getModuleConstants(&$data, $opts = null) {
        $data['constants'] = array(
            'INVESTMENT_MODULE_NAME' => $this->module_name,
            'SA_INVESTMENT_VIEW' => SA_INVESTMENT_VIEW,
            'SA_INVESTMENT_MANAGE' => SA_INVESTMENT_MANAGE,
            'SA_INVESTMENT_ADMIN' => SA_INVESTMENT_ADMIN,
        );
        $data['_module'] = $this->module_name;
        return $data['constants'];
    }

    public function getModuleCapabilities(&$data, $opts = null) {
        $data['capabilities'] = array(
            'loan_create' => array('description' => 'Create investments', 'methods' => ['CREATE_INVESTMENT', 'INVESTMENT_CREATED']),
            'investment_search' => array('description' => 'Search investments', 'methods' => ['SEARCH_INVESTMENT', 'INVESTMENT_FOUND']),
        ];
        $data['_module'] = $this->module_name;
        return $data['capabilities'];
    }

    public function hasCapability(&$data, $opts = null) {
        $cap = is_array($opts) ? ($opts['capability'] ?? null) : null;
        if ($cap === null && isset($data['capability'])) {
            $cap = $data['capability'];
        }
        $available = array_keys($this->getModuleCapabilities($data)['capabilities'] ?? array());
        $data['has_capability'] = in_array($cap, $available, true);
        return $data['has_capability'];
    }

    public function respondToCapabilityRequest(&$data, $opts = null) {
        $cap = is_array($opts) ? ($opts['capability'] ?? null) : (isset($data['capability']) ? $data['capability'] : null);
        if ($cap === null || !$this->hasCapability($data, array('capability' => $cap))) {
            $data['supported'] = false;
            return;
        }
        $data['supported'] = true;
        $data['module'] = $this->module_name;
    }

    /**
     * Ensure composer dependencies (vendor/) exist.
     *
     * @return void
     */
    private function ensure_composer_dependencies() {
        $module_dir = dirname(__FILE__);
        $autoload_path = $module_dir . '/vendor/autoload.php';
        if (file_exists($autoload_path)) {
            return;
        }
        $composer_path = $module_dir . '/composer.json';
        if (!file_exists($composer_path)) {
            return;
        }
        chdir($module_dir);
        $output = array();
        $return_code = 0;
        exec('composer install --no-interaction --prefer-dist 2>&1', $output, $return_code);
        if ($return_code !== 0) {
            error_log('ksf_FA_Investments: composer install failed: ' . implode("\n", $output));
        }
    }
}
