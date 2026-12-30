-- TalentSpread Master Integration Migration (2026-12-28)
-- Additive and repeatable. Preserves all existing tables and user records.

USE `talentspread_db`;

-- 1. Owner-controlled hero media for Production Portal Home
CREATE TABLE IF NOT EXISTS `production_home_media` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `production_house_id` BIGINT UNSIGNED NOT NULL,
    `media_type` ENUM('image', 'video') NOT NULL,
    `title` VARCHAR(160) NULL,
    `url` VARCHAR(2048) NOT NULL,
    `duration_seconds` SMALLINT UNSIGNED NOT NULL DEFAULT 5,
    `transition_seconds` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_phm_house_sort` (`production_house_id`, `sort_order`),
    CONSTRAINT `fk_phm_production_house_id`
        FOREIGN KEY (`production_house_id`) REFERENCES `production_houses` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `chk_phm_duration` CHECK (`duration_seconds` BETWEEN 1 AND 300),
    CONSTRAINT `chk_phm_transition` CHECK (`transition_seconds` BETWEEN 0 AND 30),
    CONSTRAINT `chk_phm_is_active` CHECK (`is_active` IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Talent-to-talent 1:1 conversations (company accounts strictly excluded in PHP)
CREATE TABLE IF NOT EXISTS `talent_conversations` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_one_id` BIGINT UNSIGNED NOT NULL,
    `user_two_id` BIGINT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_talent_conversations_pair` (`user_one_id`, `user_two_id`),
    KEY `idx_tc_user_one` (`user_one_id`),
    KEY `idx_tc_user_two` (`user_two_id`),
    CONSTRAINT `fk_tc_user_one`
        FOREIGN KEY (`user_one_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_tc_user_two`
        FOREIGN KEY (`user_two_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Talent-to-talent messages
CREATE TABLE IF NOT EXISTS `talent_messages` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `conversation_id` BIGINT UNSIGNED NOT NULL,
    `sender_user_id` BIGINT UNSIGNED NOT NULL,
    `body` TEXT NOT NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `read_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_tm_conversation_created` (`conversation_id`, `created_at`),
    KEY `idx_tm_sender` (`sender_user_id`),
    CONSTRAINT `fk_tm_conversation_id`
        FOREIGN KEY (`conversation_id`) REFERENCES `talent_conversations` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_tm_sender_user_id`
        FOREIGN KEY (`sender_user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `chk_tm_is_read` CHECK (`is_read` IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Opt-in phone contact sharing for talent applications (reuses users.phone)
SET @col_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'talent_profiles'
      AND COLUMN_NAME = 'share_phone_with_applied'
);
SET @alter_sql := IF(
    @col_exists = 0,
    'ALTER TABLE `talent_profiles` ADD COLUMN `share_phone_with_applied` TINYINT(1) NOT NULL DEFAULT 0 AFTER `avatar_url`',
    'SELECT 1'
);
PREPARE stmt_share_phone FROM @alter_sql;
EXECUTE stmt_share_phone;
DEALLOCATE PREPARE stmt_share_phone;
