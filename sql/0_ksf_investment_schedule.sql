-- ksf_FA_Investments: investment schedule rows
-- 0_ksf_investment_schedule

CREATE TABLE IF NOT EXISTS `0_ksf_investment_schedule` (
    `id`                INT(11) NOT NULL AUTO_INCREMENT,
    `investment_id`     INT(11) NOT NULL,
    `payment_number`    INT(11) NOT NULL DEFAULT 0,
    `payment_date`      DATE    NOT NULL,
    `beginning_balance` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `payment_amount`    DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `principal_payment` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `interest_payment`  DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `ending_balance`    DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `posted_to_gl`      TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `investment_id` (`investment_id`),
    KEY `payment_date` (`payment_date`),
    KEY `posted_to_gl` (`posted_to_gl`),
    CONSTRAINT `fk_investment_schedule_investment` FOREIGN KEY (`investment_id`)
        REFERENCES `0_ksf_investment_loans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
