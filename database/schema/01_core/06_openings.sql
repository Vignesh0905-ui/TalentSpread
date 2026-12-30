-- 06_openings.sql
-- Core table: production-house job/role openings.
-- budget_min/budget_max require currency when either amount is present.
-- created_by_user_id is nullable. When set, PHP must verify that it belongs to an
-- active production_members row for the same production house.

USE `talentspread_db`;

CREATE TABLE IF NOT EXISTS `openings` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `production_house_id` BIGINT UNSIGNED NOT NULL,
    `created_by_user_id` BIGINT UNSIGNED NULL,
    `title` VARCHAR(200) NOT NULL,
    `slug` VARCHAR(200) NOT NULL,
    `description` TEXT NOT NULL,
    `category` VARCHAR(120) NULL,
    `employment_type` ENUM('full_time', 'part_time', 'contract', 'freelance', 'internship') NOT NULL DEFAULT 'contract',
    `work_mode` ENUM('on_site', 'remote', 'hybrid') NOT NULL DEFAULT 'on_site',
    `location_city` VARCHAR(120) NULL,
    `location_country` VARCHAR(120) NULL,
    `positions_available` INT UNSIGNED NOT NULL DEFAULT 1,
    `budget_min` DECIMAL(12,2) NULL,
    `budget_max` DECIMAL(12,2) NULL,
    `currency` CHAR(3) NULL,
    `status` ENUM('draft', 'open', 'closed', 'archived') NOT NULL DEFAULT 'draft',
    `published_at` DATETIME NULL,
    `closes_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_openings_house_slug` (`production_house_id`, `slug`),
    KEY `idx_openings_house_status` (`production_house_id`, `status`),
    KEY `idx_openings_status_published` (`status`, `published_at`),
    KEY `idx_openings_closes_at` (`closes_at`),
    KEY `idx_openings_created_by_user_id` (`created_by_user_id`),
    CONSTRAINT `fk_openings_production_house_id`
        FOREIGN KEY (`production_house_id`) REFERENCES `production_houses` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_openings_created_by_user_id`
        FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `chk_openings_positions_available`
        CHECK (`positions_available` >= 1),
    CONSTRAINT `chk_openings_budget_range`
        CHECK (`budget_min` IS NULL OR `budget_max` IS NULL OR `budget_min` <= `budget_max`),
    CONSTRAINT `chk_openings_budget_nonnegative`
        CHECK ((`budget_min` IS NULL OR `budget_min` >= 0) AND (`budget_max` IS NULL OR `budget_max` >= 0)),
    CONSTRAINT `chk_openings_currency_required`
        CHECK ((`budget_min` IS NULL AND `budget_max` IS NULL) OR `currency` IS NOT NULL),
    CONSTRAINT `chk_openings_dates`
        CHECK (`closes_at` IS NULL OR `published_at` IS NULL OR `closes_at` >= `published_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
