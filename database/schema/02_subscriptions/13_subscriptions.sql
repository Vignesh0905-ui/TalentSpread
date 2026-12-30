-- 13_subscriptions.sql
-- Subscription table: production-house subscription periods.
-- At most one current subscription (status trialing or active) is allowed per
-- production house. This is enforced by the virtual generated column
-- current_house_id and its unique index. Other statuses generate NULL, which
-- allows any number of historical canceled/expired/past_due rows.
-- production_house_id uses ON DELETE RESTRICT: close or suspend a production
-- house instead of hard-deleting it when subscription records exist.

USE `talentspread_db`;

CREATE TABLE IF NOT EXISTS `subscriptions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `production_house_id` BIGINT UNSIGNED NOT NULL,
    `plan_id` BIGINT UNSIGNED NOT NULL,
    `status` ENUM('trialing', 'active', 'past_due', 'canceled', 'expired') NOT NULL DEFAULT 'trialing',
    `starts_at` DATETIME NOT NULL,
    `ends_at` DATETIME NULL,
    `trial_ends_at` DATETIME NULL,
    `canceled_at` DATETIME NULL,
    `auto_renew` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `current_house_id` BIGINT UNSIGNED GENERATED ALWAYS AS (
        CASE WHEN `status` IN ('trialing', 'active') THEN `production_house_id` ELSE NULL END
    ) VIRTUAL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_subscriptions_current_house` (`current_house_id`),
    KEY `idx_subscriptions_house_status` (`production_house_id`, `status`),
    KEY `idx_subscriptions_plan_id` (`plan_id`),
    KEY `idx_subscriptions_ends_at` (`ends_at`),
    CONSTRAINT `fk_subscriptions_production_house_id`
        FOREIGN KEY (`production_house_id`) REFERENCES `production_houses` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_subscriptions_plan_id`
        FOREIGN KEY (`plan_id`) REFERENCES `subscription_plans` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `chk_subscriptions_dates`
        CHECK (`ends_at` IS NULL OR `ends_at` > `starts_at`),
    CONSTRAINT `chk_subscriptions_trial_dates`
        CHECK (`trial_ends_at` IS NULL OR `trial_ends_at` >= `starts_at`),
    CONSTRAINT `chk_subscriptions_canceled_at`
        CHECK (`canceled_at` IS NULL OR `canceled_at` >= `starts_at`),
    CONSTRAINT `chk_subscriptions_auto_renew`
        CHECK (`auto_renew` IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
