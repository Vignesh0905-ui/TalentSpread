-- 15_company_settings.sql
-- Subscription-related table: one settings row per production house.

USE `talentspread_db`;

CREATE TABLE IF NOT EXISTS `company_settings` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `production_house_id` BIGINT UNSIGNED NOT NULL,
    `timezone` VARCHAR(64) NOT NULL DEFAULT 'UTC',
    `locale` VARCHAR(20) NOT NULL DEFAULT 'en',
    `currency` CHAR(3) NULL,
    `billing_email` VARCHAR(255) NULL,
    `notification_preferences` JSON NULL,
    `branding` JSON NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_company_settings_production_house_id` (`production_house_id`),
    CONSTRAINT `fk_company_settings_production_house_id`
        FOREIGN KEY (`production_house_id`) REFERENCES `production_houses` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `chk_company_settings_timezone`
        CHECK (CHAR_LENGTH(`timezone`) > 0),
    CONSTRAINT `chk_company_settings_locale`
        CHECK (CHAR_LENGTH(`locale`) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
