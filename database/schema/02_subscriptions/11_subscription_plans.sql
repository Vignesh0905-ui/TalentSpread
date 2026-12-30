-- 11_subscription_plans.sql
-- Subscription table: plan catalog.
-- price_amount requires currency when present.
-- No plan rows or prices are inserted.

USE `talentspread_db`;

CREATE TABLE IF NOT EXISTS `subscription_plans` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(80) NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `description` TEXT NULL,
    `billing_interval` ENUM('monthly', 'yearly', 'custom') NOT NULL DEFAULT 'monthly',
    `price_amount` DECIMAL(12,2) NULL,
    `currency` CHAR(3) NULL,
    `trial_days` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_subscription_plans_code` (`code`),
    KEY `idx_subscription_plans_active_sort` (`is_active`, `sort_order`),
    CONSTRAINT `chk_subscription_plans_price_nonnegative`
        CHECK (`price_amount` IS NULL OR `price_amount` >= 0),
    CONSTRAINT `chk_subscription_plans_currency_required`
        CHECK (`price_amount` IS NULL OR `currency` IS NOT NULL),
    CONSTRAINT `chk_subscription_plans_trial_days`
        CHECK (`trial_days` <= 365),
    CONSTRAINT `chk_subscription_plans_is_active`
        CHECK (`is_active` IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
