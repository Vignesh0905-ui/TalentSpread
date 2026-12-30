-- 03_production_members.sql
-- Core table: user membership and member_role inside a production house.
-- Exactly one primary owner per production house is maintained by PHP:
-- production_houses.owner_user_id and the matching production_members row with
-- member_role = 'owner' must be created/changed in one transaction.
-- At most one member_role = 'owner' row per production house is enforced by the
-- generated column owner_production_house_id and its unique index.

USE `talentspread_db`;

CREATE TABLE IF NOT EXISTS `production_members` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `production_house_id` BIGINT UNSIGNED NOT NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `member_role` ENUM('owner', 'admin', 'recruiter', 'member') NOT NULL DEFAULT 'member',
    `status` ENUM('invited', 'active', 'suspended', 'removed') NOT NULL DEFAULT 'invited',
    `joined_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `owner_production_house_id` BIGINT UNSIGNED GENERATED ALWAYS AS (
        CASE WHEN `member_role` = 'owner' THEN `production_house_id` ELSE NULL END
    ) VIRTUAL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_production_members_house_user` (`production_house_id`, `user_id`),
    UNIQUE KEY `uq_production_members_owner_house` (`owner_production_house_id`),
    KEY `idx_production_members_user_id` (`user_id`),
    KEY `idx_production_members_house_role` (`production_house_id`, `member_role`),
    CONSTRAINT `fk_production_members_production_house_id`
        FOREIGN KEY (`production_house_id`) REFERENCES `production_houses` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_production_members_user_id`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
