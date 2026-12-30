-- 02_production_houses.sql
-- Core table: production-house/company record and accountable owner.

USE `talentspread_db`;

CREATE TABLE IF NOT EXISTS `production_houses` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `owner_user_id` BIGINT UNSIGNED NOT NULL,
    `name` VARCHAR(200) NOT NULL,
    `slug` VARCHAR(200) NOT NULL,
    `description` TEXT NULL,
    `logo_url` VARCHAR(2048) NULL,
    `website_url` VARCHAR(2048) NULL,
    `email` VARCHAR(255) NULL,
    `phone` VARCHAR(30) NULL,
    `city` VARCHAR(120) NULL,
    `country` VARCHAR(120) NULL,
    `status` ENUM('pending', 'active', 'suspended', 'closed') NOT NULL DEFAULT 'pending',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_production_houses_slug` (`slug`),
    KEY `idx_production_houses_owner_user_id` (`owner_user_id`),
    KEY `idx_production_houses_status` (`status`),
    CONSTRAINT `fk_production_houses_owner_user_id`
        FOREIGN KEY (`owner_user_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
