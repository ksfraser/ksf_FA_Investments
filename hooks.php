<?php
declare(strict_types=1);

define('SS_ksf_FA_Investments', 203 << 8);

require_once __DIR__ . '/ComposerDependencies.php';
\ksfraser\FrontAccounting\Investments\Utils\ComposerDependencies::ensure(__DIR__);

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

    function install_access() {
        $security_sections[SS_ksf_FA_Investments] = _('Investment Management');

        $security_areas['SA_INVESTMENT_VIEW']   = array(SA_INVESTMENT_VIEW,   _('View Investments'));
        $security_areas['SA_INVESTMENT_MANAGE'] = array(SA_INVESTMENT_MANAGE, _('Manage Investments'));
        $security_areas['SA_INVESTMENT_ADMIN']  = array(SA_INVESTMENT_ADMIN,  _('Administer Investments'));

        return array($security_areas, $security_sections);
    }

    function activate_extension($company, $check_only = true) {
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

    function install_options($app) {
        global $path_to_root;
        if ($app->id !== 'GL') {
            return;
        }
        $base = $path_to_root . '/modules/' . $this->module_name . '/index.php';
        $app->add_rapp_function(
            3, _('Investments'), $base . '?view=loans', 'SA_INVESTMENT_VIEW', MENU_GL
        );
    }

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
            'investment_create' => array('description' => 'Create investments', 'methods' => ['CREATE_INVESTMENT', 'INVESTMENT_CREATED']),
            'investment_search' => array('description' => 'Search investments', 'methods' => ['SEARCH_INVESTMENT', 'INVESTMENT_FOUND']),
        );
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
     * PERSON_CODE_LIST responder — list active person codes by entity type.
     *
     * Payload in:  ['entity_type' => string]
     * Payload out: ['result' => [person_code => label, ...], 'success' => bool]
     *
     * @param array &$data Modified by reference
     * @param array|null $opts
     * @return void
     */
    public function PERSON_CODE_LIST(&$data, $opts = null) {
        $autoload = __DIR__ . '/vendor/autoload.php';
        if (!file_exists($autoload)) {
            $data['error'] = 'Composer autoloader not found';
            $data['success'] = false;
            return;
        }
        require_once $autoload;

        $entityType = $data['entity_type'] ?? '';

        global $db;
        try {
            $sql = "SELECT person_code, first_name, last_name FROM " . TB_PREF . "ksf_amortization_persons
                WHERE is_active = 1
                ORDER BY person_code ASC";
            $res = db_query($sql, 'Could not fetch person codes');
            $result = array();
            while ($row = db_fetch_assoc($res)) {
                $label = trim($row['first_name'] . ' ' . $row['last_name']);
                if ($label === '') {
                    $label = _('Person') . ' ' . (int) $row['person_code'];
                }
                $result[(int) $row['person_code']] = $label;
            }
            $data['result'] = $result;
            $data['success'] = true;
        } catch (\Exception $e) {
            $data['error'] = $e->getMessage();
            $data['success'] = false;
        }
    }
}
