-- ksf_FA_Investments: investment events (extra / skip / lump-sum payments)
-- 0_ksf_investment_loan_events

CREATE TABLE IF NOT EXISTS `0_ksf_investment_loan_events` (
    `id`          INT(11) NOT NULL AUTO_INCREMENT,
    `investment_id`     INT(11) NOT NULL,
    `event_type`  VARCHAR(16) NOT NULL DEFAULT 'extra',
    `event_date`  DATE    NOT NULL,
    `amount`      DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `notes`       TEXT,
    `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `investment_id` (`investment_id`),
    KEY `event_date` (`event_date`),
    CONSTRAINT `fk_investment_events_investment` FOREIGN KEY (`investment_id`)
        REFERENCES `0_ksf_investment_loans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
