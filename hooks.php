<?php
declare(strict_types=1);

/**
 * ksf_FA_Investments — FrontAccounting module for investment tracking.
 *
 * Implements the 4-method discovery contract (getModuleConstants,
 * getModuleCapabilities, hasCapability, respondToCapabilityRequest) and
 * dispatches invest:<action> requests to the service layer. Cross-module
 * native access goes through hook_invoke_first('ksf_FA_NativeResponder', ...);
 * NativeResponder classes are never instantiated directly.
 *
 * @package ksfraser\FrontAccounting\Investments
 * @since   2.4.3-1
 * @license GPL-3.0
 *
 * @BABOK Related: FR-INV-007 hook responders
 * @BABook Related: ARCH-INV-003 hooks boundary
 */

define('SS_ksf_FA_Investments', 157 << 8);

define('KSF_FA_INVESTMENTS_MODULE_NAME', 'ksf_FA_Investments');
define('KSF_FA_INVESTMENTS_VERSION', '2.4.3-1');
define('KSF_FA_INVESTMENTS_CAPABILITIES', 'invest_plans,invest_securities,invest_holdings,invest_contributions,invest_withdrawals,invest_tax,invest_beneficiaries,invest_purchase,invest_sale,invest_transfer,invest_prices,invest_inv_trans,invest_integrity');

require_once __DIR__ . '/ComposerDependencies.php';
\ksfraser\FrontAccounting\Investments\Utils\ComposerDependencies::ensure(__DIR__);

$autoload = __DIR__ . '/vendor/autoload.php';
if (file_exists($autoload)) {
    require_once $autoload;
}

class hooks_ksf_FA_Investments extends hooks
{
    function __construct()
    {
        $this->module_name = 'ksf_FA_Investments';
    }

    /**
     * @BABOK Related: FR-INV-007-001 getModuleConstants
     * @BABOK Related: NFR-INV-007 traceability
     */
    public function getModuleConstants(&$data, $opts = null)
    {
        $constants = [
            'KSF_FA_INVESTMENTS_MODULE_NAME' => KSF_FA_INVESTMENTS_MODULE_NAME,
            'KSF_FA_INVESTMENTS_VERSION'     => KSF_FA_INVESTMENTS_VERSION,
            'KSF_FA_INVESTMENTS_CAPABILITIES'=> KSF_FA_INVESTMENTS_CAPABILITIES,
        ];
        $data['constants'] = $constants;
        $data['_module'] = $this->module_name;
        return $constants;
    }

    /**
     * @BABOK Related: FR-INV-007-002 getModuleCapabilities
     * @BABOK Related: NFR-INV-007 traceability
     */
    public function getModuleCapabilities(&$data, $opts = null)
    {
        $capabilities = [
            'invest_plans' => [
                'description' => 'Investment plan CRUD and GL mapping',
                'methods'     => ['search', 'exists', 'create', 'update', 'inactivate', 'delete'],
                'dto'         => 'ksfraser\\FrontAccounting\\Investments\\DTO\\PlanDTO',
            ],
            'invest_securities' => [
                'description' => 'Security / asset registry CRUD',
                'methods'     => ['search', 'exists', 'create', 'update', 'delete'],
                'dto'         => 'ksfraser\\FrontAccounting\\Investments\\DTO\\SecurityDTO',
            ],
            'invest_holdings' => [
                'description' => 'Plan security holdings CRUD',
                'methods'     => ['search', 'exists', 'create', 'update', 'delete'],
                'dto'         => 'ksfraser\\FrontAccounting\\Investments\\DTO\\HoldingDTO',
            ],
            'invest_contributions' => [
                'description' => 'Plan contributions posting',
                'methods'     => ['search', 'exists', 'create', 'delete'],
                'dto'         => 'ksfraser\\FrontAccounting\\Investments\\DTO\\ContributionDTO',
            ],
            'invest_withdrawals' => [
                'description' => 'Plan withdrawals posting',
                'methods'     => ['search', 'exists', 'create', 'delete'],
                'dto'         => 'ksfraser\\FrontAccounting\\Investments\\DTO\\WithdrawalDTO',
            ],
            'invest_tax' => [
                'description' => 'Tax-year ledger computation',
                'methods'     => ['compute', 'summary'],
                'dto'         => 'ksfraser\\FrontAccounting\\Investments\\DTO\\TaxPositionDTO',
            ],
            'invest_beneficiaries' => [
                'description' => 'Plan beneficiaries and successor holder CRUD',
                'methods'     => ['search', 'exists', 'create', 'update', 'delete'],
                'dto'         => 'ksfraser\\FrontAccounting\\Investments\\DTO\\BeneficiaryDTO',
            ],
            'invest_purchase' => [
                'description' => 'Purchase an asset within a registered account',
                'methods'     => ['create', 'search'],
                'dto'         => 'ksfraser\\FrontAccounting\\Investments\\DTO\\PurchaseDTO',
            ],
            'invest_sale' => [
                'description' => 'Sell an asset held within a registered account',
                'methods'     => ['create', 'search'],
                'dto'         => 'ksfraser\\FrontAccounting\\Investments\\DTO\\SaleDTO',
            ],
            'invest_transfer' => [
                'description' => 'Transfer a security holding in-kind between accounts',
                'methods'     => ['create', 'search'],
                'dto'         => 'ksfraser\\FrontAccounting\\Investments\\DTO\\TransferDTO',
            ],
            'invest_prices' => [
                'description' => 'Security price management (latest/last N, filter, refresh)',
                'methods'     => ['search', 'create', 'update'],
                'dto'         => null,
            ],
            'invest_inv_trans' => [
                'description' => 'Investment transaction register (inv_trans)',
                'methods'     => ['search', 'create'],
                'dto'         => 'ksfraser\\FrontAccounting\\Investments\\DTO\\InvTransDTO',
            ],
            'invest_integrity' => [
                'description' => 'Investment data integrity validation/repair',
                'methods'     => ['validate', 'repair'],
                'dto'         => null,
            ],
            'invest_owner' => [
                'description' => 'Beneficial owner / household records',
                'methods'     => ['search', 'create', 'update', 'delete'],
                'dto'         => 'ksfraser\\FrontAccounting\\Investments\\DTO\\OwnerDTO',
            ],
            'invest_wealth' => [
                'description' => 'Per-owner wealth aggregation rollup',
                'methods'     => ['summary'],
                'dto'         => null,
            ],
            'invest_income' => [
                'description' => 'Income / distribution transactions (dividend, interest)',
                'methods'     => ['search', 'create', 'delete'],
                'dto'         => 'ksfraser\\FrontAccounting\\Investments\\DTO\\IncomeDistributionDTO',
            ],
            'invest_fees' => [
                'description' => 'Account fees (management, trailer, advisory, etc.)',
                'methods'     => ['search', 'create', 'delete'],
                'dto'         => 'ksfraser\\FrontAccounting\\Investments\\DTO\\FeeDTO',
            ],
            'invest_rules' => [
                'description' => 'Plan rule enforcement (RRIF minimums, contribution limits)',
                'methods'     => ['evaluate'],
                'dto'         => null,
            ],
            'invest_taxslip' => [
                'description' => 'Tax slip generation (T4RSP, T4RIF, T5, T4A)',
                'methods'     => ['generate'],
                'dto'         => null,
            ],
            'invest_acb' => [
                'description' => 'Adjusted Cost Base tracking per security per plan',
                'methods'     => ['search', 'create'],
                'dto'         => 'ksfraser\\FrontAccounting\\Investments\\DTO\\ACBTransactionDTO',
            ],
            'invest_gi' => [
                'description' => 'GICs / T-Bills / Guaranteed Investment Accounts',
                'methods'     => ['search', 'create', 'delete'],
                'dto'         => 'ksfraser\\FrontAccounting\\Investments\\DTO\\GuaranteedInvestmentDTO',
            ],
            'invest_bonds' => [
                'description' => 'Bond tracking with YTM and duration',
                'methods'     => ['search', 'create', 'delete'],
                'dto'         => 'ksfraser\\FrontAccounting\\Investments\\DTO\\BondDTO',
            ],
            'invest_real_estate' => [
                'description' => 'Personal real estate tracking',
                'methods'     => ['search', 'create', 'delete'],
                'dto'         => 'ksfraser\\FrontAccounting\\Investments\\DTO\\RealEstateDTO',
            ],
            'invest_precious_metals' => [
                'description' => 'Precious metals tracking with spot pricing',
                'methods'     => ['search', 'create', 'delete'],
                'dto'         => 'ksfraser\\FrontAccounting\\Investments\\DTO\\PreciousMetalDTO',
            ],
            'invest_seg_funds' => [
                'description' => 'Segregated funds with insurance guarantees',
                'methods'     => ['search', 'create', 'delete'],
                'dto'         => 'ksfraser\\FrontAccounting\\Investments\\DTO\\SegregatedFundDTO',
            ],
            'invest_annuities' => [
                'description' => 'Annuity tracking with payout schedule',
                'methods'     => ['search', 'create', 'delete'],
                'dto'         => 'ksfraser\\FrontAccounting\\Investments\\DTO\\AnnuityDTO',
            ],
            'invest_options' => [
                'description' => 'Options tracking with intrinsic value',
                'methods'     => ['search', 'create', 'delete'],
                'dto'         => 'ksfraser\\FrontAccounting\\Investments\\DTO\\OptionDTO',
            ],
            'invest_hbp_llp' => [
                'description' => 'HBP/LLP tracking with repayment schedule',
                'methods'     => ['search', 'create', 'delete'],
                'dto'         => 'ksfraser\\FrontAccounting\\Investments\\DTO\\HBPLLPTransactionDTO',
            ],
            'invest_death_events' => [
                'description' => 'Death events / estate processing',
                'methods'     => ['search', 'create', 'delete'],
                'dto'         => 'ksfraser\\FrontAccounting\\Investments\\DTO\\DeathEventDTO',
            ],
            'invest_transactions_report' => [
                'description' => 'Investment transaction reporting with filtering and GL linkage',
                'methods'     => ['search', 'summary'],
                'dto'         => 'ksfraser\\FrontAccounting\\Investments\\DTO\\TransactionReportDTO',
            ],
        ];
        $data['capabilities'] = $capabilities;
        $data['_module'] = $this->module_name;
        return $capabilities;
    }

    /**
     * @BABOK Related: FR-INV-007-003 hasCapability
     * @BABOK Related: NFR-INV-007 traceability
     */
    public function hasCapability(&$data, $opts = null)
    {
        $capability = $opts['capability'] ?? $data['capability'] ?? null;
        if ($capability === null) {
            $data['has_capability'] = false;
            $data['error'] = 'No capability specified';
            return false;
        }
        $available = array_keys($this->getModuleCapabilities($data));
        $hasCapability = in_array($capability, $available, true);
        $data['has_capability'] = $hasCapability;
        $data['capability_checked'] = $capability;
        return $hasCapability;
    }

    /**
     * @BABOK Related: FR-INV-007-004 respondToCapabilityRequest
     * @BABOK Related: NFR-INV-007 traceability
     */
    public function respondToCapabilityRequest(&$data, $opts = null)
    {
        $request = $opts['request'] ?? $data['request'] ?? 'capabilities';
        $data['request'] = $request;
        $data['module'] = $this->module_name;

        switch ($request) {
            case 'capabilities':
                return $this->getModuleCapabilities($data, $opts);
            case 'constants':
                return $this->getModuleConstants($data, $opts);
            case (strpos($request, 'has:') === 0):
                $capability = substr($request, 4);
                return $this->hasCapability($data, ['capability' => $capability]);
            case (strpos($request, 'invest:') === 0):
                return $this->handleInvestRequest(substr($request, 7), $data, $opts);
            default:
                $data['error'] = 'Unknown request type: ' . $request;
                return null;
        }
    }

    /**
     * @BABOK Related: FR-INV-007-005 handleInvestRequest
     * @BABOK Related: NFR-INV-007 traceability
     */
    private function handleInvestRequest(string $action, &$data, $opts)
    {
        $this->ensureRuntimeAutoload();
        switch ($action) {
            case 'plans':
                return $this->handlePlanRequest($opts['plan_action'] ?? $data['plan_action'] ?? 'search', $data, $opts);
            case 'securities':
                return $this->handleSecurityRequest($opts['security_action'] ?? $data['security_action'] ?? 'search', $data, $opts);
            case 'holdings':
                return $this->handleHoldingRequest($opts['holding_action'] ?? $data['holding_action'] ?? 'search', $data, $opts);
            case 'contributions':
                return $this->handleContributionRequest($opts['contribution_action'] ?? $data['contribution_action'] ?? 'search', $data, $opts);
            case 'withdrawals':
                return $this->handleWithdrawalRequest($opts['withdrawal_action'] ?? $data['withdrawal_action'] ?? 'search', $data, $opts);
            case 'tax':
                return $this->handleTaxRequest($opts['tax_action'] ?? $data['tax_action'] ?? 'compute', $data, $opts);
            case 'beneficiaries':
                return $this->handleBeneficiaryRequest($opts['beneficiary_action'] ?? $data['beneficiary_action'] ?? 'search', $data, $opts);
            case 'purchase':
                return $this->handlePurchaseRequest($opts['purchase_action'] ?? $data['purchase_action'] ?? 'create', $data, $opts);
            case 'sale':
                return $this->handleSaleRequest($opts['sale_action'] ?? $data['sale_action'] ?? 'create', $data, $opts);
            case 'transfer':
                return $this->handleTransferRequest($opts['transfer_action'] ?? $data['transfer_action'] ?? 'create', $data, $opts);
            case 'prices':
                return $this->handlePricesRequest($opts['price_action'] ?? $data['price_action'] ?? 'search', $data, $opts);
            case 'inv_trans':
                return $this->handleInvTransRequest($opts['invtrans_action'] ?? $data['invtrans_action'] ?? 'search', $data, $opts);
            case 'integrity':
                return $this->handleIntegrityRequest($opts['integrity_action'] ?? $data['integrity_action'] ?? 'validate', $data, $opts);
            case 'acb':
                return $this->handleACBRequest($opts['acb_action'] ?? $data['acb_action'] ?? 'search', $data, $opts);
            case 'gi':
                return $this->handleGIRequest($opts['gi_action'] ?? $data['gi_action'] ?? 'search', $data, $opts);
            case 'bonds':
                return $this->handleBondRequest($opts['bond_action'] ?? $data['bond_action'] ?? 'search', $data, $opts);
            case 'real_estate':
                return $this->handleRealEstateRequest($opts['re_action'] ?? $data['re_action'] ?? 'search', $data, $opts);
            case 'precious_metals':
                return $this->handlePreciousMetalsRequest($opts['pm_action'] ?? $data['pm_action'] ?? 'search', $data, $opts);
            case 'seg_funds':
                return $this->handleSegFundRequest($opts['sf_action'] ?? $data['sf_action'] ?? 'search', $data, $opts);
            case 'annuities':
                return $this->handleAnnuityRequest($opts['annuity_action'] ?? $data['annuity_action'] ?? 'search', $data, $opts);
            case 'options':
                return $this->handleOptionRequest($opts['option_action'] ?? $data['option_action'] ?? 'search', $data, $opts);
            case 'hbp_llp':
                return $this->handleHBPLLPRequest($opts['hl_action'] ?? $data['hl_action'] ?? 'search', $data, $opts);
            case 'death_events':
                return $this->handleDeathEventRequest($opts['event_action'] ?? $data['event_action'] ?? 'search', $data, $opts);
            case 'owner':
                return $this->handleOwnerRequest($opts['owner_action'] ?? $data['owner_action'] ?? 'search', $data, $opts);
            case 'wealth':
                return $this->handleWealthRequest($opts['wealth_action'] ?? $data['wealth_action'] ?? 'summary', $data, $opts);
            case 'income':
                return $this->handleIncomeRequest($opts['income_action'] ?? $data['income_action'] ?? 'search', $data, $opts);
            case 'fees':
                return $this->handleFeesRequest($opts['fee_action'] ?? $data['fee_action'] ?? 'search', $data, $opts);
            case 'rules':
                return $this->handleRulesRequest($opts['rules_action'] ?? $data['rules_action'] ?? 'evaluate', $data, $opts);
            case 'taxslip':
                return $this->handleTaxSlipRequest($opts['taxslip_action'] ?? $data['taxslip_action'] ?? 'generate', $data, $opts);
            case 'transactions_report':
                return $this->handleTransactionReportRequest($opts['transaction_report_action'] ?? $data['transaction_report_action'] ?? 'search', $data, $opts);
            default:
                $data['error'] = 'Unknown invest action: ' . $action;
                return null;
        }
    }

    /**
     * @BABOK Related: FR-INV-001-001 plan dispatch
     */
    private function handlePlanRequest(string $action, &$data, $opts): ?array
    {
        $service = $this->getPlanService();
        switch ($action) {
            case 'search':
                $result = $service->search($opts['criteria'] ?? $data['criteria'] ?? [], (int)($opts['limit'] ?? $data['limit'] ?? 100));
                $data['result'] = $result;
                return $result;
            case 'exists':
                $result = $service->exists($opts['code'] ?? $data['code'] ?? '');
                $data['result'] = $result;
                return $result;
            case 'create':
                $dto = $opts['dto'] ?? $data['dto'] ?? null;
                $result = $service->create($dto);
                $data['result'] = $result;
                return $result;
            case 'update':
                $dto = $opts['dto'] ?? $data['dto'] ?? null;
                $result = $service->update($dto);
                $data['result'] = $result;
                return $result;
            case 'inactivate':
                $result = $service->inactivate($opts['code'] ?? $data['code'] ?? '');
                $data['result'] = $result;
                return $result;
            case 'delete':
                $result = $service->delete($opts['code'] ?? $data['code'] ?? '');
                $data['result'] = $result;
                return $result;
            default:
                $data['error'] = 'Unknown plan action: ' . $action;
                return null;
        }
    }

    /**
     * @BABOK Related: FR-INV-006-001 security dispatch
     */
    private function handleSecurityRequest(string $action, &$data, $opts): ?array
    {
        $service = $this->getSecurityService();
        switch ($action) {
            case 'search':
                $result = $service->search($opts['criteria'] ?? $data['criteria'] ?? [], (int)($opts['limit'] ?? $data['limit'] ?? 100));
                $data['result'] = $result;
                return $result;
            case 'exists':
                $result = $service->exists($opts['symbol'] ?? $data['symbol'] ?? '');
                $data['result'] = $result;
                return $result;
            case 'create':
                $dto = $opts['dto'] ?? $data['dto'] ?? null;
                $result = $service->create($dto);
                $data['result'] = $result;
                return $result;
            case 'update':
                $dto = $opts['dto'] ?? $data['dto'] ?? null;
                $result = $service->update($dto);
                $data['result'] = $result;
                return $result;
            case 'delete':
                $result = $service->delete($opts['symbol'] ?? $data['symbol'] ?? '');
                $data['result'] = $result;
                return $result;
            default:
                $data['error'] = 'Unknown security action: ' . $action;
                return null;
        }
    }

    /**
     * @BABOK Related: FR-INV-006-002 holding dispatch
     */
    private function handleHoldingRequest(string $action, &$data, $opts): ?array
    {
        $service = $this->getHoldingService();
        switch ($action) {
            case 'search':
                $result = $service->search($opts['criteria'] ?? $data['criteria'] ?? [], (int)($opts['limit'] ?? $data['limit'] ?? 100));
                $data['result'] = $result;
                return $result;
            case 'exists':
                $result = $service->exists($opts['holding_id'] ?? $data['holding_id'] ?? 0);
                $data['result'] = $result;
                return $result;
            case 'create':
                $dto = $opts['dto'] ?? $data['dto'] ?? null;
                $result = $service->create($dto);
                $data['result'] = $result;
                return $result;
            case 'update':
                $dto = $opts['dto'] ?? $data['dto'] ?? null;
                $result = $service->update($dto);
                $data['result'] = $result;
                return $result;
            case 'delete':
                $result = $service->delete($opts['holding_id'] ?? $data['holding_id'] ?? 0);
                $data['result'] = $result;
                return $result;
            default:
                $data['error'] = 'Unknown holding action: ' . $action;
                return null;
        }
    }

    /**
     * @BABOK Related: FR-INV-003-001 contribution dispatch
     */
    private function handleContributionRequest(string $action, &$data, $opts): ?array
    {
        $service = $this->getContributionService();
        switch ($action) {
            case 'search':
                $result = $service->search($opts['criteria'] ?? $data['criteria'] ?? [], (int)($opts['limit'] ?? $data['limit'] ?? 100));
                $data['result'] = $result;
                return $result;
            case 'exists':
                $result = $service->exists($opts['contribution_id'] ?? $data['contribution_id'] ?? 0);
                $data['result'] = $result;
                return $result;
            case 'create':
                $dto = $opts['dto'] ?? $data['dto'] ?? null;
                $result = $service->create($dto);
                $data['result'] = $result;
                return $result;
            case 'delete':
                $result = $service->delete($opts['contribution_id'] ?? $data['contribution_id'] ?? 0);
                $data['result'] = $result;
                return $result;
            default:
                $data['error'] = 'Unknown contribution action: ' . $action;
                return null;
        }
    }

    /**
     * @BABOK Related: FR-INV-004-001 withdrawal dispatch
     */
    private function handleWithdrawalRequest(string $action, &$data, $opts): ?array
    {
        $service = $this->getWithdrawalService();
        switch ($action) {
            case 'search':
                $result = $service->search($opts['criteria'] ?? $data['criteria'] ?? [], (int)($opts['limit'] ?? $data['limit'] ?? 100));
                $data['result'] = $result;
                return $result;
            case 'exists':
                $result = $service->exists($opts['withdrawal_id'] ?? $data['withdrawal_id'] ?? 0);
                $data['result'] = $result;
                return $result;
            case 'create':
                $dto = $opts['dto'] ?? $data['dto'] ?? null;
                $result = $service->create($dto);
                $data['result'] = $result;
                return $result;
            case 'delete':
                $result = $service->delete($opts['withdrawal_id'] ?? $data['withdrawal_id'] ?? 0);
                $data['result'] = $result;
                return $result;
            default:
                $data['error'] = 'Unknown withdrawal action: ' . $action;
                return null;
        }
    }

    /**
     * @BABOK Related: FR-INV-005-001 tax dispatch
     */
    private function handleTaxRequest(string $action, &$data, $opts): ?array
    {
        $service = $this->getTaxService();
        switch ($action) {
            case 'compute':
                $result = $service->compute($opts['investor_id'] ?? $data['investor_id'] ?? 0, $opts['tax_year'] ?? $data['tax_year'] ?? date('Y'));
                $data['result'] = $result;
                return $result;
            case 'summary':
                $result = $service->summary($opts['investor_id'] ?? $data['investor_id'] ?? 0);
                $data['result'] = $result;
                return $result;
            default:
                $data['error'] = 'Unknown tax action: ' . $action;
                return null;
        }
    }

    /**
     * @BABOK Related: FR-INV-014-001 beneficiary dispatch
     */
    private function handleBeneficiaryRequest(string $action, &$data, $opts): ?array
    {
        $service = $this->getBeneficiaryService();
        switch ($action) {
            case 'search':
                $result = $service->search($opts['criteria'] ?? $data['criteria'] ?? [], (int)($opts['limit'] ?? $data['limit'] ?? 100));
                $data['result'] = $result;
                return $result;
            case 'exists':
                $result = $service->get($opts['beneficiary_id'] ?? $data['beneficiary_id'] ?? 0);
                $data['result'] = $result;
                return $result;
            case 'create':
                $dto = $opts['dto'] ?? $data['dto'] ?? null;
                $result = $service->create($dto);
                $data['result'] = $result;
                return $result;
            case 'update':
                $dto = $opts['dto'] ?? $data['dto'] ?? null;
                $result = $service->update($dto);
                $data['result'] = $result;
                return $result;
            case 'delete':
                $result = $service->delete($opts['beneficiary_id'] ?? $data['beneficiary_id'] ?? 0);
                $data['result'] = $result;
                return $result;
            default:
                $data['error'] = 'Unknown beneficiary action: ' . $action;
                return null;
        }
    }

    /**
     * @BABOK Related: FR-INV-017-001 purchase dispatch
     */
    private function handlePurchaseRequest(string $action, &$data, $opts): ?array
    {
        $service = $this->getPurchaseService();
        switch ($action) {
            case 'create':
                $dto = $opts['dto'] ?? $data['dto'] ?? null;
                $result = $service->create($dto);
                $data['result'] = $result;
                return $result;
            case 'search':
                $result = $service->search($opts['criteria'] ?? $data['criteria'] ?? [], (int)($opts['limit'] ?? $data['limit'] ?? 100));
                $data['result'] = $result;
                return $result;
            default:
                $data['error'] = 'Unknown purchase action: ' . $action;
                return null;
        }
    }

    /**
     * @BABOK Related: FR-INV-019-001 sale dispatch
     */
    private function handleSaleRequest(string $action, &$data, $opts): ?array
    {
        $service = $this->getSaleService();
        switch ($action) {
            case 'create':
                $dto = $opts['dto'] ?? $data['dto'] ?? null;
                $result = $service->create($dto);
                $data['result'] = $result;
                return $result;
            case 'search':
                $result = $service->search($opts['criteria'] ?? $data['criteria'] ?? [], (int)($opts['limit'] ?? $data['limit'] ?? 100));
                $data['result'] = $result;
                return $result;
            default:
                $data['error'] = 'Unknown sale action: ' . $action;
                return null;
        }
    }

    /**
     * @BABOK Related: FR-INV-020-001 transfer dispatch
     */
    private function handleTransferRequest(string $action, &$data, $opts): ?array
    {
        $service = $this->getTransferService();
        switch ($action) {
            case 'create':
                $dto = $opts['dto'] ?? $data['dto'] ?? null;
                $result = $service->create($dto);
                $data['result'] = $result;
                return $result;
            case 'search':
                $result = $service->search($opts['criteria'] ?? $data['criteria'] ?? [], (int)($opts['limit'] ?? $data['limit'] ?? 100));
                $data['result'] = $result;
                return $result;
            default:
                $data['error'] = 'Unknown transfer action: ' . $action;
                return null;
        }
    }

    /**
     * @return \ksfraser\FrontAccounting\Investments\Service\BeneficiaryService
     * @since 1.0.0
     * @BABook Related: FR-INV-014
     */
    private function getBeneficiaryService()
    {
        return new \ksfraser\FrontAccounting\Investments\Service\BeneficiaryService();
    }

    /**
     * @return \ksfraser\FrontAccounting\Investments\Service\PurchaseService
     * @since 1.0.0
     * @BABook Related: FR-INV-017
     */
    private function getPurchaseService()
    {
        return new \ksfraser\FrontAccounting\Investments\Service\PurchaseService();
    }

    /**
     * @return \ksfraser\FrontAccounting\Investments\Service\SaleService
     * @since 1.0.0
     * @BABook Related: FR-INV-019
     */
    private function getSaleService()
    {
        return new \ksfraser\FrontAccounting\Investments\Service\SaleService();
    }

    /**
     * @return \ksfraser\FrontAccounting\Investments\Service\TransferService
     * @since 1.0.0
     * @BABook Related: FR-INV-020
     */
    private function getTransferService()
    {
        return new \ksfraser\FrontAccounting\Investments\Service\TransferService();
    }

    /**
     * @BABOK Related: FR-INV-022 prices dispatch
     */
    private function handlePricesRequest(string $action, &$data, $opts): ?array
    {
        $dao = new \ksfraser\FrontAccounting\Investments\DAO\SecurityPriceDAO();
        switch ($action) {
            case 'search':
                $symbol = $opts['symbol'] ?? $data['symbol'] ?? '';
                $view   = $opts['view'] ?? $data['view'] ?? 'latest';
                $limit  = (int) ($opts['limit'] ?? $data['limit'] ?? 20);
                if ($view === 'history' && $symbol !== '') {
                    $result = $dao->getPriceHistory($symbol, $limit);
                } else {
                    $result = $dao->getLatestPrices($symbol, $limit, 0);
                }
                $data['result'] = $result;
                return $result;
            case 'create':
                $dto = $opts['dto'] ?? $data['dto'] ?? null;
                if (!$dto) {
                    $data['error'] = 'price_dto required';
                    return null;
                }
                $ok = $dao->upsert(
                    $dto->symbol ?? '',
                    $dto->date_ ?? date('Y-m-d'),
                    (float) ($dto->price ?? 0.0),
                    $dto->source ?? 'manual'
                );
                $data['result'] = ['success' => (bool) $ok];
                return $data['result'];
            case 'update':
                $dto = $opts['dto'] ?? $data['dto'] ?? null;
                if (!$dto) {
                    $data['error'] = 'price_dto required';
                    return null;
                }
                $ok = $dao->upsert(
                    $dto->symbol ?? '',
                    $dto->date_ ?? date('Y-m-d'),
                    (float) ($dto->price ?? 0.0),
                    $dto->source ?? 'manual'
                );
                $data['result'] = ['success' => (bool) $ok];
                return $data['result'];
            default:
                $data['error'] = 'Unknown price action: ' . $action;
                return null;
        }
    }

    /**
     * @BABOK Related: FR-INV-021 inv_trans dispatch
     */
    private function handleInvTransRequest(string $action, &$data, $opts): ?array
    {
        $service = $this->getInvTransService();
        switch ($action) {
            case 'search':
                $result = $service->search($opts['criteria'] ?? $data['criteria'] ?? [], (int)($opts['limit'] ?? $data['limit'] ?? 100), (int)($opts['offset'] ?? $data['offset'] ?? 0));
                $data['result'] = $result;
                return $result;
            case 'create':
                $dto = $opts['dto'] ?? $data['dto'] ?? null;
                $result = $service->create($dto);
                $data['result'] = $result;
                return $result;
            default:
                $data['error'] = 'Unknown inv_trans action: ' . $action;
                return null;
        }
    }

    /**
     * @return \ksfraser\FrontAccounting\Investments\Service\InvTransService
     * @since 1.0.0
     * @BABook Related: FR-INV-021
     */
    private function getInvTransService()
    {
        return new \ksfraser\FrontAccounting\Investments\Service\InvTransService();
    }

    /**
     * @BABOK Related: FR-INV-023 integrity dispatch
     */
    private function handleIntegrityRequest(string $action, &$data, $opts): ?array
    {
        $service = $this->getIntegrityService();
        switch ($action) {
            case 'validate':
                $issues = [];
                $count = $service->validate($issues);
                $data['result'] = ['issue_count' => $count, 'issues' => $issues];
                return $data['result'];
            case 'repair':
                $repairMap = $opts['repair_map'] ?? $data['repair_map'] ?? [];
                $result = $service->repair($repairMap);
                $data['result'] = $result;
                return $result;
            default:
                $data['error'] = 'Unknown integrity action: ' . $action;
                return null;
        }
    }

    /**
     * @return \ksfraser\FrontAccounting\Investments\Service\InvestmentIntegrityService
     * @since 1.0.0
     * @BABook Related: FR-INV-023
     */
    private function getIntegrityService()
    {
        return new \ksfraser\FrontAccounting\Investments\Service\InvestmentIntegrityService();
    }

    /**
     * @BABOK Related: FR-INV-024 owner dispatch
     */
    private function handleOwnerRequest(string $action, &$data, $opts): ?array
    {
        $service = $this->getOwnerService();
        switch ($action) {
            case 'search':
                $result = $service->search($opts['criteria'] ?? $data['criteria'] ?? [], (int)($opts['limit'] ?? $data['limit'] ?? 100), (int)($opts['offset'] ?? $data['offset'] ?? 0));
                $data['result'] = $result;
                return $result;
            case 'create':
                $dto = $opts['dto'] ?? $data['dto'] ?? null;
                $result = $service->create($dto);
                $data['result'] = $result;
                return $result;
            case 'update':
                $dto = $opts['dto'] ?? $data['dto'] ?? null;
                $result = $service->update($dto);
                $data['result'] = $result;
                return $result;
            case 'delete':
                $result = $service->delete($opts['owner_id'] ?? $data['owner_id'] ?? 0);
                $data['result'] = $result;
                return $result;
            default:
                $data['error'] = 'Unknown owner action: ' . $action;
                return null;
        }
    }

    /**
     * @BABOK Related: FR-INV-024 wealth dispatch
     */
    private function handleWealthRequest(string $action, &$data, $opts): ?array
    {
        $service = $this->getOwnerWealthService();
        switch ($action) {
            case 'summary':
                $ownerId = (int) ($opts['owner_id'] ?? $data['owner_id'] ?? 0);
                $taxYear = (int) ($opts['tax_year'] ?? $data['tax_year'] ?? date('Y'));
                $data['result'] = $service->wealthSummary($ownerId, $taxYear)->toArray();
                return $data['result'];
            case 'list':
                $taxYear = (int) ($opts['tax_year'] ?? $data['tax_year'] ?? date('Y'));
                $data['result'] = $service->listOwnerSummaries($taxYear);
                return $data['result'];
            default:
                $data['error'] = 'Unknown wealth action: ' . $action;
                return null;
        }
    }

    /**
     * @BABOK Related: FR-INV-025 income dispatch
     */
    private function handleIncomeRequest(string $action, &$data, $opts): ?array
    {
        $service = $this->getIncomeDistributionService();
        switch ($action) {
            case 'search':
                $result = $service->search($opts['criteria'] ?? $data['criteria'] ?? [], (int)($opts['limit'] ?? $data['limit'] ?? 100), (int)($opts['offset'] ?? $data['offset'] ?? 0));
                $data['result'] = $result;
                return $result;
            case 'create':
                $dto = $opts['dto'] ?? $data['dto'] ?? null;
                $result = $service->create($dto);
                $data['result'] = $result;
                return $result;
            case 'delete':
                $result = $service->delete($opts['distribution_id'] ?? $data['distribution_id'] ?? 0);
                $data['result'] = $result;
                return $result;
            default:
                $data['error'] = 'Unknown income action: ' . $action;
                return null;
        }
    }

    /**
     * @BABOK Related: FR-INV-026 fees dispatch
     */
    private function handleFeesRequest(string $action, &$data, $opts): ?array
    {
        $service = $this->getFeeService();
        switch ($action) {
            case 'search':
                $result = $service->search($opts['criteria'] ?? $data['criteria'] ?? [], (int)($opts['limit'] ?? $data['limit'] ?? 100), (int)($opts['offset'] ?? $data['offset'] ?? 0));
                $data['result'] = $result;
                return $result;
            case 'create':
                $dto = $opts['dto'] ?? $data['dto'] ?? null;
                $result = $service->create($dto);
                $data['result'] = $result;
                return $result;
            case 'delete':
                $result = $service->delete($opts['fee_id'] ?? $data['fee_id'] ?? 0);
                $data['result'] = $result;
                return $result;
            default:
                $data['error'] = 'Unknown fee action: ' . $action;
                return null;
        }
    }

    /**
     * @BABOK Related: FR-INV-027 rules dispatch
     */
    private function handleRulesRequest(string $action, &$data, $opts): ?array
    {
        $service = $this->getPlanRuleEnforcementService();
        switch ($action) {
            case 'evaluate':
                $planId = (int) ($opts['plan_id'] ?? $data['plan_id'] ?? 0);
                $taxYear = (int) ($opts['tax_year'] ?? $data['tax_year'] ?? date('Y'));
                $clientAge = (int) ($opts['client_age'] ?? $data['client_age'] ?? 65);
                $data['result'] = $service->evaluate($planId, $taxYear, $clientAge);
                return $data['result'];
            default:
                $data['error'] = 'Unknown rules action: ' . $action;
                return null;
        }
    }

    /**
     * @BABOK Related: FR-INV-028 taxslip dispatch
     */
    private function handleTaxSlipRequest(string $action, &$data, $opts): ?array
    {
        $service = $this->getTaxSlipService();
        switch ($action) {
            case 'generate':
                $planId = (int) ($opts['plan_id'] ?? $data['plan_id'] ?? 0);
                $taxYear = (int) ($opts['tax_year'] ?? $data['tax_year'] ?? date('Y'));
                $data['result'] = $service->generateForPlan($planId, $taxYear);
                return $data['result'];
            default:
                $data['error'] = 'Unknown tax slip action: ' . $action;
                return null;
        }
    }

    /**
     * @return \ksfraser\FrontAccounting\Investments\Service\OwnerService
     * @since 1.0.0
     * @BABook Related: FR-INV-024
     */
    private function getOwnerService()
    {
        return new \ksfraser\FrontAccounting\Investments\Service\OwnerService();
    }

    /**
     * @return \ksfraser\FrontAccounting\Investments\Service\OwnerWealthService
     * @since 1.0.0
     * @BABook Related: FR-INV-024
     */
    private function getOwnerWealthService()
    {
        return new \ksfraser\FrontAccounting\Investments\Service\OwnerWealthService();
    }

    /**
     * @return \ksfraser\FrontAccounting\Investments\Service\IncomeDistributionService
     * @since 1.0.0
     * @BABook Related: FR-INV-025
     */
    private function getIncomeDistributionService()
    {
        return new \ksfraser\FrontAccounting\Investments\Service\IncomeDistributionService();
    }

    /**
     * @return \ksfraser\FrontAccounting\Investments\Service\FeeService
     * @since 1.0.0
     * @BABook Related: FR-INV-026
     */
    private function getFeeService()
    {
        return new \ksfraser\FrontAccounting\Investments\Service\FeeService();
    }

    /**
     * @return \ksfraser\FrontAccounting\Investments\Service\PlanRuleEnforcementService
     * @since 1.0.0
     * @BABook Related: FR-INV-027
     */
    private function getPlanRuleEnforcementService()
    {
        return new \ksfraser\FrontAccounting\Investments\Service\PlanRuleEnforcementService();
    }

    /**
     * @return \ksfraser\FrontAccounting\Investments\Service\TaxSlipService
     * @since 1.0.0
     * @BABook Related: FR-INV-028
     */
    private function getTaxSlipService()
    {
        return new \ksfraser\FrontAccounting\Investments\Service\TaxSlipService();
    }

    /**
     * @return \ksfraser\FrontAccounting\Investments\Service\ACBService
     * @since 1.0.0
     * @BABook Related: FR-INV-030
     */
    private function getACBService()
    {
        return new \ksfraser\FrontAccounting\Investments\Service\ACBService();
    }

    /**
     * @return \ksfraser\FrontAccounting\Investments\Service\FixedIncomeService
     * @since 1.0.0
     * @BABook Related: FR-INV-031
     */
    private function getFixedIncomeService()
    {
        return new \ksfraser\FrontAccounting\Investments\Service\FixedIncomeService();
    }

    /**
     * @return \ksfraser\FrontAccounting\Investments\Service\RealEstateService
     * @since 1.0.0
     * @BABook Related: FR-INV-032
     */
    private function getRealEstateService()
    {
        return new \ksfraser\FrontAccounting\Investments\Service\RealEstateService();
    }

    /**
     * @return \ksfraser\FrontAccounting\Investments\Service\PreciousMetalsService
     * @since 1.0.0
     * @BABook Related: FR-INV-032
     */
    private function getPreciousMetalsService()
    {
        return new \ksfraser\FrontAccounting\Investments\Service\PreciousMetalsService();
    }

    /**
     * @return \ksfraser\FrontAccounting\Investments\Service\SegregatedFundService
     * @since 1.0.0
     * @BABook Related: FR-INV-033
     */
    private function getSegregatedFundService()
    {
        return new \ksfraser\FrontAccounting\Investments\Service\SegregatedFundService();
    }

    /**
     * @return \ksfraser\FrontAccounting\Investments\Service\AnnuityService
     * @since 1.0.0
     * @BABook Related: FR-INV-033
     */
    private function getAnnuityService()
    {
        return new \ksfraser\FrontAccounting\Investments\Service\AnnuityService();
    }

    /**
     * @return \ksfraser\FrontAccounting\Investments\Service\OptionService
     * @since 1.0.0
     * @BABook Related: FR-INV-034
     */
    private function getOptionService()
    {
        return new \ksfraser\FrontAccounting\Investments\Service\OptionService();
    }

    /**
     * @return \ksfraser\FrontAccounting\Investments\Service\CanadianTaxService
     * @since 1.0.0
     * @BABook Related: FR-INV-035, FR-INV-036
     */
    private function getCanadianTaxService()
    {
        return new \ksfraser\FrontAccounting\Investments\Service\CanadianTaxService();
    }

    /**
     * @BABOK Related: FR-INV-046 transaction report dispatch
     */
    private function handleTransactionReportRequest(string $action, &$data, $opts): ?array
    {
        $service = $this->getTransactionReportService();
        switch ($action) {
            case 'search':
                $result = $service->search($opts['criteria'] ?? $data['criteria'] ?? [], (int)($opts['limit'] ?? $data['limit'] ?? 100), (int)($opts['offset'] ?? $data['offset'] ?? 0));
                $data['result'] = $result;
                return $result;
            case 'summary':
                $result = $service->getSummary($opts['criteria'] ?? $data['criteria'] ?? []);
                $data['result'] = $result;
                return $result;
            default:
                $data['error'] = 'Unknown transaction report action: ' . $action;
                return null;
        }
    }

    /**
     * @return \ksfraser\FrontAccounting\Investments\Service\InvestmentTransactionReportService
     * @since 1.0.0
     * @BABook Related: FR-INV-046
     */
    private function getTransactionReportService()
    {
        return new \ksfraser\FrontAccounting\Investments\Service\InvestmentTransactionReportService();
    }

    /**
     * Ensure composer autoloader is available at runtime.
     *
     * @return void
     * @since 1.0.0
     * @BABOK Related: NFR-INV-003 composer dependencies
     */
    private function ensureRuntimeAutoload(): void
    {
        $autoload = __DIR__ . '/vendor/autoload.php';
        if (!file_exists($autoload)) {
            trigger_error('ksf_FA_Investments: vendor/autoload.php missing. Run composer install.', E_USER_WARNING);
        }
    }

    /**
     * @return \ksfraser\FrontAccounting\Investments\Service\PlanService
     * @since 1.0.0
     * @BABook Related: FR-INV-001
     */
    private function getPlanService()
    {
        return new \ksfraser\FrontAccounting\Investments\Service\PlanService();
    }

    /**
     * @return \ksfraser\FrontAccounting\Investments\Service\SecurityService
     * @since 1.0.0
     * @BABook Related: FR-INV-006
     */
    private function getSecurityService()
    {
        return new \ksfraser\FrontAccounting\Investments\Service\SecurityService();
    }

    /**
     * @return \ksfraser\FrontAccounting\Investments\Service\HoldingService
     * @since 1.0.0
     * @BABook Related: FR-INV-006
     */
    private function getHoldingService()
    {
        return new \ksfraser\FrontAccounting\Investments\Service\HoldingService();
    }

    /**
     * @return \ksfraser\FrontAccounting\Investments\Service\ContributionService
     * @since 1.0.0
     * @BABook Related: FR-INV-003
     */
    private function getContributionService()
    {
        return new \ksfraser\FrontAccounting\Investments\Service\ContributionService();
    }

    /**
     * @return \ksfraser\FrontAccounting\Investments\Service\WithdrawalService
     * @since 1.0.0
     * @BABook Related: FR-INV-004
     */
    private function getWithdrawalService()
    {
        return new \ksfraser\FrontAccounting\Investments\Service\WithdrawalService();
    }

    /**
     * @return \ksfraser\FrontAccounting\Investments\Service\TaxEngineService
     * @since 1.0.0
     * @BABook Related: FR-INV-005
     */
    private function getTaxService()
    {
        return new \ksfraser\FrontAccounting\Investments\Service\TaxEngineService();
    }

    /**
     * @BABOK Related: FR-INV-030 ACB dispatch
     */
    private function handleACBRequest(string $action, &$data, $opts): ?array
    {
        $service = $this->getACBService();
        switch ($action) {
            case 'search':
                $result = $service->getACBState(
                    (int) ($opts['plan_id'] ?? $data['plan_id'] ?? 0),
                    (int) ($opts['security_id'] ?? $data['security_id'] ?? 0)
                );
                $data['result'] = $result;
                return $result;
            case 'create':
                $dto = $opts['dto'] ?? $data['dto'] ?? null;
                $result = $service->recordTransaction($dto);
                $data['result'] = $result;
                return $result;
            default:
                $data['error'] = 'Unknown ACB action: ' . $action;
                return null;
        }
    }

    /**
     * @BABOK Related: FR-INV-031 GIC dispatch
     */
    private function handleGIRequest(string $action, &$data, $opts): ?array
    {
        $service = $this->getFixedIncomeService();
        switch ($action) {
            case 'search':
                $planId = (int) ($opts['plan_id'] ?? $data['plan_id'] ?? 0);
                $asOfDate = $opts['as_of_date'] ?? $data['as_of_date'] ?? date('Y-m-d');
                $data['result'] = $service->getGIAccruals($planId, $asOfDate);
                return $result;
            case 'create':
                $dto = $opts['dto'] ?? $data['dto'] ?? null;
                $dao = new \ksfraser\FrontAccounting\Investments\DAO\GuaranteedInvestmentDAO();
                $result = $dao->create($dto);
                $data['result'] = ['success' => true, 'gi_id' => $result];
                return $result;
            default:
                $data['error'] = 'Unknown GI action: ' . $action;
                return null;
        }
    }

    /**
     * @BABOK Related: FR-INV-031 Bond dispatch
     */
    private function handleBondRequest(string $action, &$data, $opts): ?array
    {
        $service = $this->getFixedIncomeService();
        switch ($action) {
            case 'search':
                $planId = (int) ($opts['plan_id'] ?? $data['plan_id'] ?? 0);
                $data['result'] = $service->getBondYields($planId);
                return $result;
            case 'create':
                $dto = $opts['dto'] ?? $data['dto'] ?? null;
                $dao = new \ksfraser\FrontAccounting\Investments\DAO\BondDAO();
                $result = $dao->create($dto);
                $data['result'] = ['success' => true, 'bond_id' => $result];
                return $result;
            default:
                $data['error'] = 'Unknown bond action: ' . $action;
                return null;
        }
    }

    /**
     * @BABOK Related: FR-INV-032 Real estate dispatch
     */
    private function handleRealEstateRequest(string $action, &$data, $opts): ?array
    {
        $service = $this->getRealEstateService();
        switch ($action) {
            case 'search':
                $ownerId = (int) ($opts['owner_id'] ?? $data['owner_id'] ?? 0);
                $data['result'] = $service->getOwnerProperties($ownerId);
                return $result;
            case 'create':
                $dto = $opts['dto'] ?? $data['dto'] ?? null;
                $dao = new \ksfraser\FrontAccounting\Investments\DAO\RealEstateDAO();
                $result = $dao->create($dto);
                $data['result'] = ['success' => true, 're_id' => $result];
                return $result;
            default:
                $data['error'] = 'Unknown real estate action: ' . $action;
                return null;
        }
    }

    /**
     * @BABOK Related: FR-INV-032 Precious metals dispatch
     */
    private function handlePreciousMetalsRequest(string $action, &$data, $opts): ?array
    {
        $service = $this->getPreciousMetalsService();
        switch ($action) {
            case 'search':
                $planId = (int) ($opts['plan_id'] ?? $data['plan_id'] ?? 0);
                $data['result'] = $service->getPlanMetals($planId);
                return $result;
            case 'create':
                $dto = $opts['dto'] ?? $data['dto'] ?? null;
                $dao = new \ksfraser\FrontAccounting\Investments\DAO\PreciousMetalDAO();
                $result = $dao->create($dto);
                $data['result'] = ['success' => true, 'pm_id' => $result];
                return $result;
            default:
                $data['error'] = 'Unknown precious metals action: ' . $action;
                return null;
        }
    }

    /**
     * @BABOK Related: FR-INV-033 Seg fund dispatch
     */
    private function handleSegFundRequest(string $action, &$data, $opts): ?array
    {
        $service = $this->getSegregatedFundService();
        switch ($action) {
            case 'search':
                $planId = (int) ($opts['plan_id'] ?? $data['plan_id'] ?? 0);
                $data['result'] = $service->getPlanFunds($planId);
                return $result;
            case 'create':
                $dto = $opts['dto'] ?? $data['dto'] ?? null;
                $dao = new \ksfraser\FrontAccounting\Investments\DAO\SegregatedFundDAO();
                $result = $dao->create($dto);
                $data['result'] = ['success' => true, 'sf_id' => $result];
                return $result;
            default:
                $data['error'] = 'Unknown seg fund action: ' . $action;
                return null;
        }
    }

    /**
     * @BABOK Related: FR-INV-033 Annuity dispatch
     */
    private function handleAnnuityRequest(string $action, &$data, $opts): ?array
    {
        $service = $this->getAnnuityService();
        switch ($action) {
            case 'search':
                $planId = (int) ($opts['plan_id'] ?? $data['plan_id'] ?? 0);
                $data['result'] = $service->getPlanAnnuities($planId);
                return $result;
            case 'create':
                $dto = $opts['dto'] ?? $data['dto'] ?? null;
                $dao = new \ksfraser\FrontAccounting\Investments\DAO\AnnuityDAO();
                $result = $dao->create($dto);
                $data['result'] = ['success' => true, 'annuity_id' => $result];
                return $result;
            default:
                $data['error'] = 'Unknown annuity action: ' . $action;
                return null;
        }
    }

    /**
     * @BABOK Related: FR-INV-034 Option dispatch
     */
    private function handleOptionRequest(string $action, &$data, $opts): ?array
    {
        $service = $this->getOptionService();
        switch ($action) {
            case 'search':
                $planId = (int) ($opts['plan_id'] ?? $data['plan_id'] ?? 0);
                $data['result'] = $service->getPlanOptions($planId);
                return $result;
            case 'create':
                $dto = $opts['dto'] ?? $data['dto'] ?? null;
                $dao = new \ksfraser\FrontAccounting\Investments\DAO\OptionDAO();
                $result = $dao->create($dto);
                $data['result'] = ['success' => true, 'option_id' => $result];
                return $result;
            default:
                $data['error'] = 'Unknown option action: ' . $action;
                return null;
        }
    }

    /**
     * @BABOK Related: FR-INV-035 HBP/LLP dispatch
     */
    private function handleHBPLLPRequest(string $action, &$data, $opts): ?array
    {
        $service = $this->getCanadianTaxService();
        switch ($action) {
            case 'search':
                $ownerId = (int) ($opts['owner_id'] ?? $data['owner_id'] ?? 0);
                $data['result'] = $service->getHLLPStatus($ownerId);
                return $result;
            case 'create':
                $dto = $opts['dto'] ?? $data['dto'] ?? null;
                $result = $service->recordWithdrawal($dto);
                $data['result'] = $result;
                return $result;
            default:
                $data['error'] = 'Unknown HBP/LLP action: ' . $action;
                return null;
        }
    }

    /**
     * @BABOK Related: FR-INV-036 Death event dispatch
     */
    private function handleDeathEventRequest(string $action, &$data, $opts): ?array
    {
        $service = $this->getCanadianTaxService();
        switch ($action) {
            case 'search':
                $ownerId = (int) ($opts['owner_id'] ?? $data['owner_id'] ?? 0);
                $data['result'] = $service->getDeathEvents($ownerId);
                return $result;
            case 'create':
                $dto = $opts['dto'] ?? $data['dto'] ?? null;
                $result = $service->recordDeath($dto);
                $data['result'] = $result;
                return $result;
            default:
                $data['error'] = 'Unknown death event action: ' . $action;
                return null;
        }
    }

    /**
     * @return \ksfraser\FrontAccounting\Investments\Service\ACBService
     * @since 1.0.0
     * @BABook Related: FR-INV-030
     */
    /**
     * Ensure composer autoloader is available at runtime.
     */
    function install_access()
    {
        $security_sections[SS_ksf_FA_Investments] = _('Investments');
        $security_areas['SA_ksf_FA_InvestmentsVIEW'] = array(
            SS_ksf_FA_Investments | 1,
            _('View Investments')
        );
        $security_areas['SA_ksf_FA_InvestmentsMANAGE'] = array(
            SS_ksf_FA_Investments | 2,
            _('Manage Investments')
        );
        $security_areas['SA_ksf_FA_InvestmentsADMIN'] = array(
            SS_ksf_FA_Investments | 3,
            _('Administer Investments')
        );
        return array($security_areas, $security_sections);
    }

    /**
     * Register module pages under an application shell, when supported.
     *
     * @param object $app
     * @return void
     * @since 1.0.0
     * @BABOK Related: FR-INV-008 front controller
     */
    function install_options($app)
    {
        if (method_exists($this, 'add_module_app')) {
            $this->add_module_app('invest_plans', _('Investment Plans'), 'modules/ksf_FA_Investments/index.php?view=plans', SA_ksf_FA_InvestmentsVIEW);
            $this->add_module_app('invest_securities', _('Securities'), 'modules/ksf_FA_Investments/index.php?view=securities', SA_ksf_FA_InvestmentsVIEW);
            $this->add_module_app('invest_tax', _('Tax'), 'modules/ksf_FA_Investments/index.php?view=tax', SA_ksf_FA_InvestmentsVIEW);
            $this->add_module_app('invest_setup', _('Setup'), 'modules/ksf_FA_Investments/index.php?view=setup', SA_ksf_FA_InvestmentsMANAGE);
        }
    }

    /**
     * Install database schema on activation.
     *
     * @param int    $company
     * @param bool   $check_only
     * @return bool
     * @since 1.0.0
     * @BABOK Related: NFR-INV-003 TB_PREF convention
     */
    function activate_extension($company, $check_only = true)
    {
        ensure_composer_dependencies();

        if (!$check_only) {
            $updates = array(
                'install.sql' => array($this->module_name),
            );
            return $this->update_databases($company, $updates, $check_only);
        }
        return true;
    }

    /**
     * Ensure composer autoloader is available (standalone, used by lifecycle
     * hooks where $this is the bound hooks object).
     *
     * @return bool
     * @since 1.0.0
     * @BABOK Related: NFR-INV-003 composer dependencies
     */
    function ensure_composer_dependencies()
    {
        $autoload = __DIR__ . '/vendor/autoload.php';
        if (!file_exists($autoload)) {
            trigger_error(_('ksf_FA_Investments requires composer dependencies. Run composer install.'), E_USER_WARNING);
            return false;
        }
        return true;
    }

    /**
     * @BABOK Related: NFR-INV-004 security areas cleanup
     */
    function deactivate_extension($company, $check_only = true)
    {
        if (!$check_only) {
            remove_security_section(SS_ksf_FA_Investments);
        }
        return true;
    }
}
