-- ksf_FA_Investments: investment rate periods (variable rate support)
-- 0_ksf_investment_loan_rates

CREATE TABLE IF NOT EXISTS `0_ksf_investment_loan_rates` (
    `id`          INT(11) NOT NULL AUTO_INCREMENT,
    `investment_id`     INT(11) NOT NULL,
    `effective_date`  DATE    NOT NULL,
    `interest_rate`   DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `rate_type`   VARCHAR(16) NOT NULL DEFAULT 'variable',
    `notes`       TEXT,
    `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `investment_id` (`investment_id`),
    KEY `effective_date` (`effective_date`),
    CONSTRAINT `fk_investment_rates_investment` FOREIGN KEY (`investment_id`)
        REFERENCES `0_ksf_investment_loans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
