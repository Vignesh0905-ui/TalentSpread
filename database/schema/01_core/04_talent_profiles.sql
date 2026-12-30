-- 04_talent_profiles.sql
-- Core table: talent-specific profile, one per talent user.

USE `talentspread_db`;

CREATE TABLE IF NOT EXISTS `talent_profiles` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `headline` VARCHAR(200) NULL,
    `bio` TEXT NULL,
    `category` VARCHAR(120) NULL,
    `skills` JSON NULL,
    `experience_years` SMALLINT UNSIGNED NULL,
    `location_city` VARCHAR(120) NULL,
    `location_country` VARCHAR(120) NULL,
    `availability` ENUM('available', 'open_to_work', 'not_available') NOT NULL DEFAULT 'open_to_work',
    `showreel_url` VARCHAR(2048) NULL,
    `avatar_url` VARCHAR(2048) NULL,
    `status` ENUM('draft', 'active', 'hidden', 'suspended') NOT NULL DEFAULT 'draft',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_talent_profiles_user_id` (`user_id`),
    KEY `idx_talent_profiles_category` (`category`),
    KEY `idx_talent_profiles_location` (`location_country`, `location_city`),
    KEY `idx_talent_profiles_status` (`status`),
    CONSTRAINT `fk_talent_profiles_user_id`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
