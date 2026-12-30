-- 12_plan_features.sql
-- Subscription table: features belonging to each plan.
-- No feature rows are inserted.

USE `talentspread_db`;

CREATE TABLE IF NOT EXISTS `plan_features` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `plan_id` BIGINT UNSIGNED NOT NULL,
    `feature_key` VARCHAR(100) NOT NULL,
    `feature_label` VARCHAR(150) NOT NULL,
    `feature_type` ENUM('boolean', 'limit', 'text') NOT NULL DEFAULT 'boolean',
    `feature_value` VARCHAR(255) NULL,
    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_plan_features_plan_key` (`plan_id`, `feature_key`),
    KEY `idx_plan_features_plan_sort` (`plan_id`, `sort_order`),
    CONSTRAINT `fk_plan_features_plan_id`
        FOREIGN KEY (`plan_id`) REFERENCES `subscription_plans` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
