-- ksf_FA_Investments install.sql
-- Hardcoded 0_ prefix; FA db_import() resolves 0_ -> TB_PREF at runtime.
-- One file per call; gated by update_databases via check_table.

-- Settings (home country, track defaults, etc.)
CREATE TABLE IF NOT EXISTS `0_ksf_investment_settings` (
    `setting_key` varchar(50) NOT NULL DEFAULT '',
    `setting_value` text DEFAULT NULL,
    `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `0_ksf_investment_settings` (`setting_key`, `setting_value`) VALUES
('home_country', 'CA')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);

-- Plan type registry (Canadian registered plans; data-driven, extensible)
CREATE TABLE IF NOT EXISTS `0_ksf_investment_plan_types` (
    `plan_type` varchar(10) NOT NULL DEFAULT '',
    `name` varchar(100) NOT NULL DEFAULT '',
    `alias` varchar(10) NOT NULL DEFAULT '',
    `tax_deductible_contributions` tinyint(1) NOT NULL DEFAULT '0',
    `taxable_withdrawals` tinyint(1) NOT NULL DEFAULT '0',
    `tax_free_growth` tinyint(1) NOT NULL DEFAULT '0',
    `locked_in` tinyint(1) NOT NULL DEFAULT '0',
    `annual_contribution_limit` decimal(15,2) NOT NULL DEFAULT '0.00',
    `lifetime_limit` decimal(15,2) NOT NULL DEFAULT '0.00',
    `minimum_withdrawal_rule` varchar(30) DEFAULT NULL,
    `withholding_on_withdrawal` tinyint(1) NOT NULL DEFAULT '0',
    `pension_credit_eligible` tinyint(1) NOT NULL DEFAULT '0',
    `reporting_slip_type` varchar(10) DEFAULT NULL,
    `active` tinyint(1) NOT NULL DEFAULT '1',
    PRIMARY KEY (`plan_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `0_ksf_investment_plan_types` (
    `plan_type`, `name`, `alias`, `tax_deductible_contributions`, `taxable_withdrawals`,
    `tax_free_growth`, `locked_in`, `annual_contribution_limit`, `lifetime_limit`,
    `minimum_withdrawal_rule`, `withholding_on_withdrawal`, `pension_credit_eligible`,
    `reporting_slip_type`, `active`
) VALUES
('RRSP', 'Registered Retirement Savings Plan', '', 1, 1, 1, 0, 0.00, 0.00, NULL, 1, 0, 'T4RSP', 1),
('TFSA', 'Tax-Free Savings Account', '', 0, 0, 1, 0, 0.00, 0.00, NULL, 0, 0, NULL, 1),
('RESP', 'Registered Education Savings Plan', '', 0, 1, 1, 0, 0.00, 50000.00, NULL, 0, 0, 'T4A', 1),
('RRIF', 'Registered Retirement Income Fund', '', 0, 1, 1, 0, 0.00, 0.00, 'cra_factor', 1, 1, 'T4RIF', 1),
('LIRA', 'Locked-In Retirement Account', '', 0, 1, 1, 1, 0.00, 0.00, NULL, 1, 0, 'T4RIF', 1),
('LRSP', 'Locked-In Retirement Savings Plan', '', 0, 1, 1, 1, 0.00, 0.00, NULL, 1, 0, 'T4RIF', 1),
('FHSA', 'First Home Savings Account', 'FHSP', 1, 0, 1, 0, 8000.00, 40000.00, NULL, 0, 0, 'T4FHSA', 1),
('RDSP', 'Registered Disability Savings Plan', 'DRSP', 0, 1, 1, 0, 0.00, 200000.00, NULL, 1, 0, 'T4A', 1),
('DPSP', 'Deferred Profit Sharing Plan', '', 0, 1, 1, 0, 0.00, 0.00, NULL, 1, 0, 'T4PSP', 1)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- GL account mapping: plan_type x role -> gl_account_code
CREATE TABLE IF NOT EXISTS `0_ksf_investment_gl_mapping` (
    `mapping_id` int(11) NOT NULL AUTO_INCREMENT,
    `plan_type` varchar(10) NOT NULL DEFAULT '',
    `role` varchar(40) NOT NULL DEFAULT '',
    `gl_account_code` varchar(15) NOT NULL DEFAULT '',
    PRIMARY KEY (`mapping_id`),
    UNIQUE KEY `plan_type_role` (`plan_type`, `role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Plans
CREATE TABLE IF NOT EXISTS `0_ksf_investment_plans` (
    `plan_id` int(11) NOT NULL AUTO_INCREMENT,
    `plan_type` varchar(10) NOT NULL DEFAULT '',
    `investor_id` int(11) DEFAULT NULL,
    `debtor_no` int(11) DEFAULT NULL,
    `account_number` varchar(40) NOT NULL DEFAULT '',
    `open_date` date DEFAULT NULL,
    `status` varchar(20) NOT NULL DEFAULT 'active',
    `track_securities` tinyint(1) NOT NULL DEFAULT '0',
    `allow_negative_balance` tinyint(1) NOT NULL DEFAULT '0',
    `death_date` date DEFAULT NULL,
    -- Beneficial owner of the account. A person may hold multiple accounts of
    -- the same type (e.g. a TFSA at several institutions); each plan row is one
    -- account with its own beneficiaries and, optionally, a successor holder.
    `beneficial_owner_name` varchar(100) NOT NULL DEFAULT '',
    -- Successor holder (spouse/common-law partner for TFSA/RRSP/RRIF). On the
    -- holder's death the successor becomes the new account holder: no deemed
    -- disposition and the successor's own contribution limits are unaffected.
    `has_successor_holder` tinyint(1) NOT NULL DEFAULT '0',
    `successor_holder_name` varchar(100) NOT NULL DEFAULT '',
    `successor_holder_investor_id` int(11) DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`plan_id`),
    KEY `plan_type` (`plan_type`),
    KEY `investor_id` (`investor_id`),
    KEY `debtor_no` (`debtor_no`),
    KEY `beneficial_owner` (`beneficial_owner_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Beneficiaries (per account). A beneficiary can be revocable or irrevocable.
-- A successor holder is distinct from a beneficiary: the successor steps into
-- the account rather than receiving a payout, so no deemed disposition arises.
CREATE TABLE IF NOT EXISTS `0_ksf_investment_beneficiaries` (
    `beneficiary_id` int(11) NOT NULL AUTO_INCREMENT,
    `plan_id` int(11) NOT NULL DEFAULT '0',
    `beneficiary_type` varchar(20) NOT NULL DEFAULT 'beneficiary', -- beneficiary | successor_holder
    `beneficiary_name` varchar(100) NOT NULL DEFAULT '',
    `relationship` varchar(40) NOT NULL DEFAULT '',
    `share` decimal(5,2) NOT NULL DEFAULT '0.00',
    `revocable` tinyint(1) NOT NULL DEFAULT '1', -- 1 = revocable, 0 = irrevocable/non-revocable
    `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`beneficiary_id`),
    KEY `plan_id` (`plan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Securities / assets
CREATE TABLE IF NOT EXISTS `0_ksf_investment_securities` (
    `security_id` int(11) NOT NULL AUTO_INCREMENT,
    `symbol` varchar(20) NOT NULL DEFAULT '',
    `fund_code` varchar(30) NOT NULL DEFAULT '',
    `name` varchar(100) NOT NULL DEFAULT '',
    `asset_class` varchar(30) NOT NULL DEFAULT 'stock',
    `identifier_type` varchar(20) NOT NULL DEFAULT 'symbol',
    `valuation_method` varchar(20) NOT NULL DEFAULT 'daily_market',
    `currency` char(3) NOT NULL DEFAULT 'CAD',
    `active` tinyint(1) NOT NULL DEFAULT '1',
    PRIMARY KEY (`security_id`),
    UNIQUE KEY `symbol` (`symbol`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Security daily prices (like exchange rates)
CREATE TABLE IF NOT EXISTS `0_ksf_investment_security_prices` (
    `price_id` int(11) NOT NULL AUTO_INCREMENT,
    `symbol` varchar(20) NOT NULL DEFAULT '',
    `date_` date NOT NULL DEFAULT '0000-00-00',
    `price` decimal(18,6) NOT NULL DEFAULT '0.000000',
    `source` varchar(40) NOT NULL DEFAULT 'manual',
    PRIMARY KEY (`price_id`),
    UNIQUE KEY `symbol_date` (`symbol`, `date_`),
    KEY `date_` (`date_`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Holdings
CREATE TABLE IF NOT EXISTS `0_ksf_investment_holdings` (
    `holding_id` int(11) NOT NULL AUTO_INCREMENT,
    `plan_id` int(11) NOT NULL DEFAULT '0',
    `security_id` int(11) NOT NULL DEFAULT '0',
    `quantity` decimal(18,6) NOT NULL DEFAULT '0.000000',
    `cost_basis_per_unit` decimal(18,6) NOT NULL DEFAULT '0.000000',
    `market_price` decimal(18,6) NOT NULL DEFAULT '0.000000',
    `market_value` decimal(18,6) NOT NULL DEFAULT '0.000000',
    `cost_basis` decimal(18,6) NOT NULL DEFAULT '0.000000',
    `unrealized_gain_loss` decimal(18,6) NOT NULL DEFAULT '0.000000',
    `last_reval_date` date DEFAULT NULL,
    PRIMARY KEY (`holding_id`),
    KEY `plan_id` (`plan_id`),
    KEY `security_id` (`security_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Investment transaction register (inv_trans): one row per investment
-- transaction (purchase, sale, transfer, dividend, split, reverse-split,
-- cancel, revaluation). Links back to the FA gl_trans counter via
-- gl_trans_type/gl_trans_no so the balanced double-entry lives in native FA
-- while investment-specific dimensions live here. Module-owned -> clean
-- backup/delete on deactivation/uninstall.
CREATE TABLE IF NOT EXISTS `0_ksf_investment_inv_trans` (
    `inv_trans_id` int(11) NOT NULL AUTO_INCREMENT,
    `plan_id` int(11) NOT NULL DEFAULT '0',
    `security_id` int(11) DEFAULT NULL,
    `symbol` varchar(20) NOT NULL DEFAULT '',
    `sub_type` varchar(30) NOT NULL DEFAULT '', -- purchase|sale|transfer|dividend|split|reverse_split|cancel|revaluation
    `quantity` decimal(18,6) NOT NULL DEFAULT '0.000000',
    `price` decimal(18,6) NOT NULL DEFAULT '0.000000',
    `amount` decimal(18,6) NOT NULL DEFAULT '0.000000',
    `gl_trans_type` smallint(6) NOT NULL DEFAULT '0',
    `gl_trans_no` int(11) NOT NULL DEFAULT '0',
    `trans_date` date NOT NULL DEFAULT '0000-00-00',
    `memo` varchar(255) NOT NULL DEFAULT '',
    PRIMARY KEY (`inv_trans_id`),
    KEY `plan_id` (`plan_id`),
    KEY `security_id` (`security_id`),
    KEY `gl_trans` (`gl_trans_type`, `gl_trans_no`),
    KEY `trans_date` (`trans_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Contributions
CREATE TABLE IF NOT EXISTS `0_ksf_investment_contributions` (
    `contribution_id` int(11) NOT NULL AUTO_INCREMENT,
    `plan_id` int(11) NOT NULL DEFAULT '0',
    `date_` date NOT NULL DEFAULT '0000-00-00',
    `gross` decimal(15,2) NOT NULL DEFAULT '0.00',
    `deductible` decimal(15,2) NOT NULL DEFAULT '0.00',
    `room_used` decimal(15,2) NOT NULL DEFAULT '0.00',
    `receipt_no` varchar(40) NOT NULL DEFAULT '',
    `tax_year` int(11) NOT NULL DEFAULT '0',
    `gl_trans_id` int(11) DEFAULT NULL,
    PRIMARY KEY (`contribution_id`),
    KEY `plan_id` (`plan_id`),
    KEY `tax_year` (`tax_year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Withdrawals
CREATE TABLE IF NOT EXISTS `0_ksf_investment_withdrawals` (
    `withdrawal_id` int(11) NOT NULL AUTO_INCREMENT,
    `plan_id` int(11) NOT NULL DEFAULT '0',
    `date_` date NOT NULL DEFAULT '0000-00-00',
    `gross` decimal(15,2) NOT NULL DEFAULT '0.00',
    `withholding` decimal(15,2) NOT NULL DEFAULT '0.00',
    `net` decimal(15,2) NOT NULL DEFAULT '0.00',
    `tax_year` int(11) NOT NULL DEFAULT '0',
    `minimum_required` decimal(15,2) NOT NULL DEFAULT '0.00',
    `gl_trans_id_a` int(11) DEFAULT NULL,
    `gl_trans_id_b` int(11) DEFAULT NULL,
    PRIMARY KEY (`withdrawal_id`),
    KEY `plan_id` (`plan_id`),
    KEY `tax_year` (`tax_year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tax year ledger
CREATE TABLE IF NOT EXISTS `0_ksf_investment_tax_years` (
    `tax_year_id` int(11) NOT NULL AUTO_INCREMENT,
    `investor_id` int(11) NOT NULL DEFAULT '0',
    `tax_year` int(11) NOT NULL DEFAULT '0',
    `book_net_income` decimal(15,2) NOT NULL DEFAULT '0.00',
    `deductions` decimal(15,2) NOT NULL DEFAULT '0.00',
    `taxable_withdrawals` decimal(15,2) NOT NULL DEFAULT '0.00',
    `grossed_up_dividends` decimal(15,2) NOT NULL DEFAULT '0.00',
    `capital_gains` decimal(15,2) NOT NULL DEFAULT '0.00',
    `taxable_income` decimal(15,2) NOT NULL DEFAULT '0.00',
    `estimated_tax` decimal(15,2) NOT NULL DEFAULT '0.00',
    `marginal_rate` decimal(5,4) NOT NULL DEFAULT '0.0000',
    `computed_at` timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`tax_year_id`),
    UNIQUE KEY `investor_year` (`investor_id`, `tax_year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tax adjustments
CREATE TABLE IF NOT EXISTS `0_ksf_investment_tax_adjustments` (
    `adjustment_id` int(11) NOT NULL AUTO_INCREMENT,
    `investor_id` int(11) NOT NULL DEFAULT '0',
    `tax_year` int(11) NOT NULL DEFAULT '0',
    `adjustment_type` varchar(40) NOT NULL DEFAULT '',
    `amount` decimal(15,2) NOT NULL DEFAULT '0.00',
    `description` varchar(255) NOT NULL DEFAULT '',
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`adjustment_id`),
    KEY `investor_year` (`investor_id`, `tax_year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Attachments (authorization forms, etc.)
CREATE TABLE IF NOT EXISTS `0_ksf_investment_attachments` (
    `attachment_id` int(11) NOT NULL AUTO_INCREMENT,
    `plan_id` int(11) NOT NULL DEFAULT '0',
    `document_reference` varchar(255) NOT NULL DEFAULT '',
    `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`attachment_id`),
    KEY `plan_id` (`plan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Plan owners / beneficial owners (household records). One owner may hold
-- multiple plans across types and institutions.
CREATE TABLE IF NOT EXISTS `0_ksf_investment_plan_owners` (
    `owner_id` int(11) NOT NULL AUTO_INCREMENT,
    `crm_person_id` int(11) DEFAULT NULL,
    `debtor_no` int(11) DEFAULT NULL,
    `owner_name` varchar(100) NOT NULL DEFAULT '',
    `email` varchar(100) NOT NULL DEFAULT '',
    `phone` varchar(40) NOT NULL DEFAULT '',
    `address` varchar(255) NOT NULL DEFAULT '',
    `tax_province` varchar(10) NOT NULL DEFAULT '',
    `date_of_birth` date DEFAULT NULL,
    `spouse_crm_person_id` int(11) DEFAULT NULL,
    `household_id` varchar(40) NOT NULL DEFAULT '',
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`owner_id`),
    UNIQUE KEY `crm_person_id` (`crm_person_id`),
    KEY `debtor_no` (`debtor_no`),
    KEY `household_id` (`household_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Income / distribution transactions (dividends, interest, capital gains
-- distributions, return of capital). Records the taxable income generated
-- within an account and posts it to the appropriate income GL account.
CREATE TABLE IF NOT EXISTS `0_ksf_investment_income_distributions` (
    `distribution_id` int(11) NOT NULL AUTO_INCREMENT,
    `plan_id` int(11) NOT NULL DEFAULT '0',
    `security_id` int(11) DEFAULT NULL,
    `symbol` varchar(20) NOT NULL DEFAULT '',
    `sub_type` varchar(30) NOT NULL DEFAULT '', -- dividend|interest|capital_gain_distribution|return_of_capital|foreign_dividend
    `gross_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
    `withholding_tax` decimal(15,2) NOT NULL DEFAULT '0.00',
    `net_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
    `eligible_dividend` tinyint(1) NOT NULL DEFAULT '0', -- eligible vs non-eligible dividend flag
    `foreign_tax_paid` decimal(15,2) NOT NULL DEFAULT '0.00',
    `tax_year` int(11) NOT NULL DEFAULT '0',
    `reporting_slip` varchar(10) DEFAULT NULL, -- T5, T3, T4A, NR4, etc.
    `gl_trans_id` int(11) DEFAULT NULL,
    `distribution_date` date NOT NULL DEFAULT '0000-00-00',
    `reinvested` tinyint(1) NOT NULL DEFAULT '0', -- 1 = DRIP/reinvested, 0 = cash paid
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`distribution_id`),
    KEY `plan_id` (`plan_id`),
    KEY `security_id` (`security_id`),
    KEY `tax_year` (`tax_year`),
    KEY `distribution_date` (`distribution_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Fees on accounts (management, trailer, advisory, transaction, admin).
CREATE TABLE IF NOT EXISTS `0_ksf_investment_fees` (
    `fee_id` int(11) NOT NULL AUTO_INCREMENT,
    `plan_id` int(11) NOT NULL DEFAULT '0',
    `security_id` int(11) DEFAULT NULL,
    `sub_type` varchar(30) NOT NULL DEFAULT '', -- management|trailer|advisory|transaction|administration|transfer_out|dormancy
    `fee_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
    `tax_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
    `net_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
    `tax_deductible` tinyint(1) NOT NULL DEFAULT '0', -- non-registered fee deductibility flag
    `tax_year` int(11) NOT NULL DEFAULT '0',
    `gl_trans_id` int(11) DEFAULT NULL,
    `fee_date` date NOT NULL DEFAULT '0000-00-00',
    `billing_period_start` date DEFAULT NULL,
    `billing_period_end` date DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`fee_id`),
    KEY `plan_id` (`plan_id`),
    KEY `security_id` (`security_id`),
    KEY `tax_year` (`tax_year`),
    KEY `fee_date` (`fee_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Link plans and beneficiaries to CRM contact persons (household / client
-- linkage). These columns are added to existing tables via ALTER so the
-- installer is idempotent on both fresh and pre-existing installs.
ALTER TABLE `0_ksf_investment_plans`
    ADD COLUMN `crm_person_id` int(11) DEFAULT NULL AFTER `investor_id`,
    ADD COLUMN `owner_id` int(11) DEFAULT NULL AFTER `crm_person_id`,
    ADD KEY `crm_person_id` (`crm_person_id`),
    ADD KEY `owner_id` (`owner_id`);

ALTER TABLE `0_ksf_investment_beneficiaries`
    ADD COLUMN `crm_person_id` int(11) DEFAULT NULL AFTER `beneficiary_id`,
    ADD COLUMN `contact_id` int(11) DEFAULT NULL AFTER `crm_person_id`,
    ADD KEY `crm_person_id` (`crm_person_id`);

