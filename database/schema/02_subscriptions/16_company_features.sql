-- 16_company_features.sql
-- Subscription-related table: effective feature entitlements per company.
-- One current entitlement per (production_house_id, feature_key). When a feature
-- changes, update the existing row; historical entitlement versioning is not in
-- current scope. effective_from and effective_to are optional validity bounds for
-- that single current row, not a history mechanism.
-- No feature rows are inserted.
--
-- PHP service-layer validation (performed in the same transaction as every
-- INSERT or UPDATE of company_features):
--   1. subscription_id must reference a subscriptions row whose production_house_id
--      equals company_features.production_house_id.
--   2. plan_feature_id must reference a plan_features row whose plan_id equals the
--      referenced subscription's plan_id.
--   3. The referenced plan_features.feature_key must equal company_features.feature_key.
--   4. When source = 'plan', both subscription_id and plan_feature_id must be present.
--   5. feature values and numeric limits must be parsed and validated according to
--      plan_features.feature_type (see README.md).
-- If validation or the write fails, the transaction must roll back.

USE `talentspread_db`;

CREATE TABLE IF NOT EXISTS `company_features` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `production_house_id` BIGINT UNSIGNED NOT NULL,
    `subscription_id` BIGINT UNSIGNED NULL,
    `plan_feature_id` BIGINT UNSIGNED NULL,
    `feature_key` VARCHAR(100) NOT NULL,
    `is_enabled` BOOLEAN NOT NULL DEFAULT TRUE,
    `limit_value` INT UNSIGNED NULL,
    `source` ENUM('plan', 'addon', 'override', 'trial') NOT NULL DEFAULT 'plan',
    `effective_from` DATETIME NULL,
    `effective_to` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_company_features_house_key` (`production_house_id`, `feature_key`),
    KEY `idx_company_features_subscription_id` (`subscription_id`),
    KEY `idx_company_features_plan_feature_id` (`plan_feature_id`),
    KEY `idx_company_features_house_enabled` (`production_house_id`, `is_enabled`),
    CONSTRAINT `fk_company_features_production_house_id`
        FOREIGN KEY (`production_house_id`) REFERENCES `production_houses` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_company_features_subscription_id`
        FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_company_features_plan_feature_id`
        FOREIGN KEY (`plan_feature_id`) REFERENCES `plan_features` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `chk_company_features_is_enabled`
        CHECK (`is_enabled` IN (0, 1)),
    CONSTRAINT `chk_company_features_effective_dates`
        CHECK (`effective_to` IS NULL OR `effective_from` IS NULL OR `effective_to` > `effective_from`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
