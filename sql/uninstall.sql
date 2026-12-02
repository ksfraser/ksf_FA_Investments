-- ksf_FA_Investments uninstall.sql
-- DESTRUCTIVE: uncomment only when the data is knowingly being discarded.
-- Deactivation is routinely temporary; FA preserves data by default.
-- 0_ prefix resolved to TB_PREF by db_import() at runtime.

-- 0_ksf_investment_settings
-- DROP TABLE IF EXISTS `0_ksf_investment_settings`;

-- 0_ksf_investment_plan_types
-- DROP TABLE IF EXISTS `0_ksf_investment_plan_types`;

-- 0_ksf_investment_gl_mapping
-- DROP TABLE IF EXISTS `0_ksf_investment_gl_mapping`;

-- 0_ksf_investment_plans
-- DROP TABLE IF EXISTS `0_ksf_investment_plans`;

-- 0_ksf_investment_beneficiaries
-- DROP TABLE IF EXISTS `0_ksf_investment_beneficiaries`;

-- 0_ksf_investment_securities
-- DROP TABLE IF EXISTS `0_ksf_investment_securities`;

-- 0_ksf_investment_security_prices
-- DROP TABLE IF EXISTS `0_ksf_investment_security_prices`;

-- 0_ksf_investment_holdings
-- DROP TABLE IF EXISTS `0_ksf_investment_holdings`;

-- 0_ksf_investment_inv_trans
-- DROP TABLE IF EXISTS `0_ksf_investment_inv_trans`;

-- 0_ksf_investment_contributions
-- DROP TABLE IF EXISTS `0_ksf_investment_contributions`;

-- 0_ksf_investment_withdrawals
-- DROP TABLE IF EXISTS `0_ksf_investment_withdrawals`;

-- 0_ksf_investment_tax_years
-- DROP TABLE IF EXISTS `0_ksf_investment_tax_years`;

-- 0_ksf_investment_tax_adjustments
-- DROP TABLE IF EXISTS `0_ksf_investment_tax_adjustments`;

-- 0_ksf_investment_attachments
-- DROP TABLE IF EXISTS `0_ksf_investment_attachments`;

-- 0_ksf_investment_plan_owners
-- DROP TABLE IF EXISTS `0_ksf_investment_plan_owners`;

-- 0_ksf_investment_income_distributions
-- DROP TABLE IF EXISTS `0_ksf_investment_income_distributions`;

-- 0_ksf_investment_fees
-- DROP TABLE IF EXISTS `0_ksf_investment_fees`;

-- Remove CRM contact link columns (re-add only when re-installing cleanly)
-- ALTER TABLE `0_ksf_investment_plans` DROP COLUMN `crm_person_id`, DROP COLUMN `owner_id`;
-- ALTER TABLE `0_ksf_investment_beneficiaries` DROP COLUMN `crm_person_id`, DROP COLUMN `contact_id`;
