-- 09_application_status_history.sql
-- Core table: append-only application status transition log.
-- application_id uses ON DELETE RESTRICT so status history is preserved.
-- Application creation and each status update must write their history row in
-- the same transaction (see README).

USE `talentspread_db`;

CREATE TABLE IF NOT EXISTS `application_status_history` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `application_id` BIGINT UNSIGNED NOT NULL,
    `from_status` ENUM('submitted', 'under_review', 'shortlisted', 'interview', 'approved', 'rejected', 'withdrawn') NULL,
    `to_status` ENUM('submitted', 'under_review', 'shortlisted', 'interview', 'approved', 'rejected', 'withdrawn') NOT NULL,
    `changed_by_user_id` BIGINT UNSIGNED NULL,
    `note` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_application_status_history_application_created` (`application_id`, `created_at`),
    KEY `idx_application_status_history_changed_by_user_id` (`changed_by_user_id`),
    CONSTRAINT `fk_application_status_history_application_id`
        FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_application_status_history_changed_by_user_id`
        FOREIGN KEY (`changed_by_user_id`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `chk_application_status_history_transition`
        CHECK (`from_status` IS NULL OR `from_status` <> `to_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
