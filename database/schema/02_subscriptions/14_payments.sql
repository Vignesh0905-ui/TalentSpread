-- 14_payments.sql
-- Subscription table: payment records.
-- Full refunds only: partially_refunded is intentionally not a valid status.
-- paid_at is required for succeeded/refunded and must be NULL for pending/failed.
-- Payment queries must be scoped through subscriptions.production_house_id.
-- No payment data or prices are inserted.

USE `talentspread_db`;

CREATE TABLE IF NOT EXISTS `payments` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `subscription_id` BIGINT UNSIGNED NOT NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `currency` CHAR(3) NOT NULL,
    `status` ENUM('pending', 'succeeded', 'failed', 'refunded') NOT NULL DEFAULT 'pending',
    `payment_method` VARCHAR(80) NULL,
    `provider` VARCHAR(80) NULL,
    `provider_payment_id` VARCHAR(255) NULL,
    `paid_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_payments_provider_reference` (`provider`, `provider_payment_id`),
    KEY `idx_payments_subscription_status` (`subscription_id`, `status`),
    KEY `idx_payments_paid_at` (`paid_at`),
    CONSTRAINT `fk_payments_subscription_id`
        FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `chk_payments_amount_nonnegative`
        CHECK (`amount` >= 0),
    CONSTRAINT `chk_payments_provider_reference`
        CHECK (`provider_payment_id` IS NULL OR `provider` IS NOT NULL),
    CONSTRAINT `chk_payments_paid_at_status`
        CHECK (
            (`status` IN ('succeeded', 'refunded') AND `paid_at` IS NOT NULL)
            OR (`status` IN ('pending', 'failed') AND `paid_at` IS NULL)
        )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
