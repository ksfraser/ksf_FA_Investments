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

-- ACB (Adjusted Cost Base) tracking per security per plan - tracks the cost
-- base of each security holding for capital gains/losses calculation on
-- disposition. Each buy/sell/transfer creates an ACB transaction row.
CREATE TABLE IF NOT EXISTS `0_ksf_investment_acb_transactions` (
    `acb_transaction_id` int(11) NOT NULL AUTO_INCREMENT,
    `plan_id` int(11) NOT NULL DEFAULT '0',
    `security_id` int(11) NOT NULL DEFAULT '0',
    `symbol` varchar(20) NOT NULL DEFAULT '',
    `sub_type` varchar(30) NOT NULL DEFAULT '',
    `quantity` decimal(18,6) NOT NULL DEFAULT '0.000000',
    `price_per_unit` decimal(18,6) NOT NULL DEFAULT '0.000000',
    `total_cost` decimal(18,6) NOT NULL DEFAULT '0.000000',
    `acb_per_unit_after` decimal(18,6) NOT NULL DEFAULT '0.000000',
    `total_acb_after` decimal(18,6) NOT NULL DEFAULT '0.000000',
    `capital_gain_loss` decimal(18,6) NOT NULL DEFAULT '0.000000',
    `superficial_loss` decimal(18,6) NOT NULL DEFAULT '0.000000',
    `gl_trans_id` int(11) DEFAULT NULL,
    `transaction_date` date NOT NULL DEFAULT '0000-00-00',
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`acb_transaction_id`),
    KEY `plan_id` (`plan_id`),
    KEY `security_id` (`security_id`),
    KEY `symbol` (`symbol`),
    KEY `transaction_date` (`transaction_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- GICs / T-Bills / Guaranteed Investment Accounts - term deposits with fixed
-- term, interest rate, compounding frequency, maturity date, early withdrawal
-- penalties, and renewal rules.
CREATE TABLE IF NOT EXISTS `0_ksf_investment_guaranteed_investments` (
    `gi_id` int(11) NOT NULL AUTO_INCREMENT,
    `plan_id` int(11) NOT NULL DEFAULT '0',
    `institution` varchar(100) NOT NULL DEFAULT '',
    `investment_type` varchar(30) NOT NULL DEFAULT '',
    `principal_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
    `interest_rate` decimal(6,4) NOT NULL DEFAULT '0.0000',
    `compounding_frequency` varchar(20) NOT NULL DEFAULT '',
    `term_months` int(11) NOT NULL DEFAULT '0',
    `issue_date` date NOT NULL DEFAULT '0000-00-00',
    `maturity_date` date NOT NULL DEFAULT '0000-00-00',
    `early_withdrawal_penalty_pct` decimal(6,4) NOT NULL DEFAULT '0.0000',
    `auto_renew` tinyint(1) NOT NULL DEFAULT '0',
    `redeemable` tinyint(1) NOT NULL DEFAULT '0',
    `current_value` decimal(15,2) NOT NULL DEFAULT '0.00',
    `status` varchar(20) NOT NULL DEFAULT '',
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`gi_id`),
    KEY `plan_id` (`plan_id`),
    KEY `maturity_date` (`maturity_date`),
    KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Bonds - coupon, maturity, yield-to-maturity, credit rating, face value.
CREATE TABLE IF NOT EXISTS `0_ksf_investment_bonds` (
    `bond_id` int(11) NOT NULL AUTO_INCREMENT,
    `plan_id` int(11) NOT NULL DEFAULT '0',
    `security_id` int(11) DEFAULT NULL,
    `issuer` varchar(100) NOT NULL DEFAULT '',
    `issuer_type` varchar(30) NOT NULL DEFAULT '',
    `face_value` decimal(15,2) NOT NULL DEFAULT '0.00',
    `coupon_rate` decimal(6,4) NOT NULL DEFAULT '0.0000',
    `coupon_frequency` varchar(20) NOT NULL DEFAULT '',
    `issue_date` date NOT NULL DEFAULT '0000-00-00',
    `maturity_date` date NOT NULL DEFAULT '0000-00-00',
    `yield_to_maturity` decimal(6,4) NOT NULL DEFAULT '0.0000',
    `credit_rating` varchar(10) NOT NULL DEFAULT '',
    `credit_agency` varchar(30) NOT NULL DEFAULT '',
    `current_market_value` decimal(15,2) NOT NULL DEFAULT '0.00',
    `acquired_price` decimal(15,2) NOT NULL DEFAULT '0.00',
    `status` varchar(20) NOT NULL DEFAULT '',
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`bond_id`),
    KEY `plan_id` (`plan_id`),
    KEY `security_id` (`security_id`),
    KEY `maturity_date` (`maturity_date`),
    KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Real estate (personal, not landlord/rental) - address, type, purchase price,
-- appraisal cycle, property tax, mortgage balance, insurance.
CREATE TABLE IF NOT EXISTS `0_ksf_investment_real_estate` (
    `re_id` int(11) NOT NULL AUTO_INCREMENT,
    `plan_id` int(11) DEFAULT NULL,
    `owner_id` int(11) DEFAULT NULL,
    `property_type` varchar(30) NOT NULL DEFAULT '',
    `address` varchar(255) NOT NULL DEFAULT '',
    `city` varchar(100) NOT NULL DEFAULT '',
    `province` varchar(10) NOT NULL DEFAULT '',
    `postal_code` varchar(10) NOT NULL DEFAULT '',
    `purchase_date` date NOT NULL DEFAULT '0000-00-00',
    `purchase_price` decimal(15,2) NOT NULL DEFAULT '0.00',
    `current_appraised_value` decimal(15,2) NOT NULL DEFAULT '0.00',
    `last_appraisal_date` date DEFAULT NULL,
    `next_appraisal_date` date DEFAULT NULL,
    `mortgage_balance` decimal(15,2) NOT NULL DEFAULT '0.00',
    `annual_property_tax` decimal(10,2) NOT NULL DEFAULT '0.00',
    `annual_insurance` decimal(10,2) NOT NULL DEFAULT '0.00',
    `status` varchar(20) NOT NULL DEFAULT '',
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`re_id`),
    KEY `plan_id` (`plan_id`),
    KEY `owner_id` (`owner_id`),
    KEY `province` (`province`),
    KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Precious metals - physical vs paper, weight, purity, storage location,
-- spot price vs premium.
CREATE TABLE IF NOT EXISTS `0_ksf_investment_precious_metals` (
    `pm_id` int(11) NOT NULL AUTO_INCREMENT,
    `plan_id` int(11) DEFAULT NULL,
    `metal_type` varchar(30) NOT NULL DEFAULT '',
    `holding_type` varchar(30) NOT NULL DEFAULT '',
    `weight_oz` decimal(18,6) NOT NULL DEFAULT '0.000000',
    `purity` decimal(6,4) NOT NULL DEFAULT '0.0000',
    `purchase_price_per_oz` decimal(15,2) NOT NULL DEFAULT '0.00',
    `current_spot_price_per_oz` decimal(15,2) NOT NULL DEFAULT '0.00',
    `storage_location` varchar(100) NOT NULL DEFAULT '',
    `storage_fee_annual` decimal(10,2) NOT NULL DEFAULT '0.00',
    `insurance_annual` decimal(10,2) NOT NULL DEFAULT '0.00',
    `acquired_date` date NOT NULL DEFAULT '0000-00-00',
    `status` varchar(20) NOT NULL DEFAULT '',
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`pm_id`),
    KEY `plan_id` (`plan_id`),
    KEY `metal_type` (`metal_type`),
    KEY `holding_type` (`holding_type`),
    KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Segregated funds - insurance guarantees (maturity guarantee %, death benefit
-- guarantee %), reset features, insurance wrapper.
CREATE TABLE IF NOT EXISTS `0_ksf_investment_segregated_funds` (
    `sf_id` int(11) NOT NULL AUTO_INCREMENT,
    `plan_id` int(11) NOT NULL DEFAULT '0',
    `security_id` int(11) DEFAULT NULL,
    `fund_name` varchar(100) NOT NULL DEFAULT '',
    `insurance_company` varchar(100) NOT NULL DEFAULT '',
    `contract_number` varchar(50) NOT NULL DEFAULT '',
    `maturity_guarantee_pct` decimal(6,4) NOT NULL DEFAULT '0.0000',
    `death_benefit_guarantee_pct` decimal(6,4) NOT NULL DEFAULT '0.0000',
    `reset_feature` tinyint(1) NOT NULL DEFAULT '0',
    `last_reset_date` date DEFAULT NULL,
    `next_reset_date` date DEFAULT NULL,
    `maturity_date` date DEFAULT NULL,
    `annuitant_age` int(11) DEFAULT NULL,
    `beneficiary_on_death` tinyint(1) NOT NULL DEFAULT '0',
    `current_value` decimal(15,2) NOT NULL DEFAULT '0.00',
    `guaranteed_value` decimal(15,2) NOT NULL DEFAULT '0.00',
    `status` varchar(20) NOT NULL DEFAULT '',
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`sf_id`),
    KEY `plan_id` (`plan_id`),
    KEY `security_id` (`security_id`),
    KEY `maturity_date` (`maturity_date`),
    KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Annuities - payout schedule, life-contingent vs period certain, commencement
-- date, beneficiary options.
CREATE TABLE IF NOT EXISTS `0_ksf_investment_annuities` (
    `annuity_id` int(11) NOT NULL AUTO_INCREMENT,
    `plan_id` int(11) DEFAULT NULL,
    `annuitant_crm_person_id` int(11) DEFAULT NULL,
    `issuer` varchar(100) NOT NULL DEFAULT '',
    `contract_number` varchar(50) NOT NULL DEFAULT '',
    `annuity_type` varchar(30) NOT NULL DEFAULT '',
    `purchase_price` decimal(15,2) NOT NULL DEFAULT '0.00',
    `monthly_payout` decimal(10,2) NOT NULL DEFAULT '0.00',
    `payout_frequency` varchar(20) NOT NULL DEFAULT '',
    `commencement_date` date NOT NULL DEFAULT '0000-00-00',
    `deferral_period_months` int(11) NOT NULL DEFAULT '0',
    `period_certain_years` int(11) DEFAULT NULL,
    `guarantee_period_years` int(11) DEFAULT NULL,
    `beneficiary_on_death` tinyint(1) NOT NULL DEFAULT '0',
    `spousal_continuation` tinyint(1) NOT NULL DEFAULT '0',
    `current_value` decimal(15,2) NOT NULL DEFAULT '0.00',
    `status` varchar(20) NOT NULL DEFAULT '',
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`annuity_id`),
    KEY `plan_id` (`plan_id`),
    KEY `annuitant_crm_person_id` (`annuitant_crm_person_id`),
    KEY `commencement_date` (`commencement_date`),
    KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Options - call/put, strike price, expiry, underlying security.
CREATE TABLE IF NOT EXISTS `0_ksf_investment_options` (
    `option_id` int(11) NOT NULL AUTO_INCREMENT,
    `plan_id` int(11) NOT NULL DEFAULT '0',
    `underlying_security_id` int(11) DEFAULT NULL,
    `underlying_symbol` varchar(20) NOT NULL DEFAULT '',
    `option_type` varchar(10) NOT NULL DEFAULT '',
    `position_type` varchar(10) NOT NULL DEFAULT '',
    `strike_price` decimal(15,4) NOT NULL DEFAULT '0.0000',
    `contract_size` int(11) NOT NULL DEFAULT '100',
    `number_of_contracts` int(11) NOT NULL DEFAULT '0',
    `expiry_date` date NOT NULL DEFAULT '0000-00-00',
    `premium_paid_per_contract` decimal(10,4) NOT NULL DEFAULT '0.0000',
    `current_market_price_per_contract` decimal(10,4) NOT NULL DEFAULT '0.0000',
    `implied_volatility` decimal(6,4) NOT NULL DEFAULT '0.0000',
    `delta` decimal(6,4) NOT NULL DEFAULT '0.0000',
    `status` varchar(20) NOT NULL DEFAULT '',
    `opened_date` date NOT NULL DEFAULT '0000-00-00',
    `closed_date` date DEFAULT NULL,
    `realized_pnl` decimal(15,2) NOT NULL DEFAULT '0.00',
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`option_id`),
    KEY `plan_id` (`plan_id`),
    KEY `underlying_security_id` (`underlying_security_id`),
    KEY `expiry_date` (`expiry_date`),
    KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- HBP (Home Buyers' Plan) / LLP (Lifelong Learning Plan) tracking - RRSP
-- withdrawals used for home purchase or education, with repayment schedule.
CREATE TABLE IF NOT EXISTS `0_ksf_investment_hbp_llp` (
    `hl_id` int(11) NOT NULL AUTO_INCREMENT,
    `plan_id` int(11) NOT NULL DEFAULT '0',
    `owner_id` int(11) NOT NULL DEFAULT '0',
    `program_type` varchar(10) NOT NULL DEFAULT '',
    `withdrawal_date` date NOT NULL DEFAULT '0000-00-00',
    `withdrawal_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
    `total_eligible_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
    `repayment_start_year` int(11) NOT NULL DEFAULT '0',
    `repayment_period_years` int(11) NOT NULL DEFAULT '0',
    `annual_repayment_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
    `amount_repaid_to_date` decimal(15,2) NOT NULL DEFAULT '0.00',
    `amount_outstanding` decimal(15,2) NOT NULL DEFAULT '0.00',
    `next_repayment_due` date DEFAULT NULL,
    `status` varchar(20) NOT NULL DEFAULT '',
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`hl_id`),
    KEY `plan_id` (`plan_id`),
    KEY `owner_id` (`owner_id`),
    KEY `program_type` (`program_type`),
    KEY `next_repayment_due` (`next_repayment_due`),
    KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Death events / estate processing - deemed disposition at death, spousal
-- rollover, beneficiary payout processing.
CREATE TABLE IF NOT EXISTS `0_ksf_investment_death_events` (
    `event_id` int(11) NOT NULL AUTO_INCREMENT,
    `plan_id` int(11) NOT NULL DEFAULT '0',
    `owner_id` int(11) NOT NULL DEFAULT '0',
    `date_of_death` date NOT NULL DEFAULT '0000-00-00',
    `date_reported` date DEFAULT NULL,
    `deemed_disposition_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
    `capital_gain_on_death` decimal(15,2) NOT NULL DEFAULT '0.00',
    `spousal_rollover` tinyint(1) NOT NULL DEFAULT '0',
    `spouse_crm_person_id` int(11) DEFAULT NULL,
    `beneficiary_payout_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
    `estate_inclusion_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
    `taxes_withheld` decimal(15,2) NOT NULL DEFAULT '0.00',
    `final_tax_return_filed` tinyint(1) NOT NULL DEFAULT '0',
    `clearance_certificate_obtained` tinyint(1) NOT NULL DEFAULT '0',
    `status` varchar(20) NOT NULL DEFAULT '',
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`event_id`),
    KEY `plan_id` (`plan_id`),
    KEY `owner_id` (`owner_id`),
    KEY `date_of_death` (`date_of_death`),
    KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

