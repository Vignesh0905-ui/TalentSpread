-- 05_portfolio_media.sql
-- Core table: talent portfolio items.
-- At most one item per talent profile may have is_primary = 1. This is enforced
-- by the generated column primary_talent_profile_id and its unique index.
-- To change the primary item, clear the old primary and set the new one inside
-- one transaction.

USE `talentspread_db`;

CREATE TABLE IF NOT EXISTS `portfolio_media` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `talent_profile_id` BIGINT UNSIGNED NOT NULL,
    `media_type` ENUM('image', 'video', 'audio', 'document', 'link') NOT NULL,
    `title` VARCHAR(200) NOT NULL,
    `description` TEXT NULL,
    `url` VARCHAR(2048) NOT NULL,
    `thumbnail_url` VARCHAR(2048) NULL,
    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
    `is_primary` BOOLEAN NOT NULL DEFAULT FALSE,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `primary_talent_profile_id` BIGINT UNSIGNED GENERATED ALWAYS AS (
        CASE WHEN `is_primary` = 1 THEN `talent_profile_id` ELSE NULL END
    ) VIRTUAL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_portfolio_media_primary_talent_profile` (`primary_talent_profile_id`),
    KEY `idx_portfolio_media_profile_sort` (`talent_profile_id`, `sort_order`),
    KEY `idx_portfolio_media_type` (`media_type`),
    CONSTRAINT `fk_portfolio_media_talent_profile_id`
        FOREIGN KEY (`talent_profile_id`) REFERENCES `talent_profiles` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `chk_portfolio_media_is_primary`
        CHECK (`is_primary` IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
