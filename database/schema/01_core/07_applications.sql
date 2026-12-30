-- 07_applications.sql
-- Core table: talent applications to openings.
-- Active statuses: submitted, under_review, shortlisted, interview, approved.
-- rejected and withdrawn are preserved terminal statuses that release the active
-- slot and allow reapplication to the same opening.
-- One active application per (opening_id, talent_profile_id) is enforced by the
-- generated column active_application_marker and uq_applications_active_opening_talent.
-- expected_rate requires currency when present.

USE `talentspread_db`;

CREATE TABLE IF NOT EXISTS `applications` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `opening_id` BIGINT UNSIGNED NOT NULL,
    `talent_profile_id` BIGINT UNSIGNED NOT NULL,
    `status` ENUM('submitted', 'under_review', 'shortlisted', 'interview', 'approved', 'rejected', 'withdrawn') NOT NULL DEFAULT 'submitted',
    `cover_letter` TEXT NULL,
    `expected_rate` DECIMAL(12,2) NULL,
    `currency` CHAR(3) NULL,
    `applied_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `reviewed_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `active_application_marker` TINYINT UNSIGNED GENERATED ALWAYS AS (
        CASE
            WHEN `status` IN ('submitted', 'under_review', 'shortlisted', 'interview', 'approved') THEN 1
            ELSE NULL
        END
    ) VIRTUAL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_applications_active_opening_talent` (`opening_id`, `talent_profile_id`, `active_application_marker`),
    KEY `idx_applications_opening_status` (`opening_id`, `status`),
    KEY `idx_applications_talent_status` (`talent_profile_id`, `status`),
    KEY `idx_applications_applied_at` (`applied_at`),
    CONSTRAINT `fk_applications_opening_id`
        FOREIGN KEY (`opening_id`) REFERENCES `openings` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_applications_talent_profile_id`
        FOREIGN KEY (`talent_profile_id`) REFERENCES `talent_profiles` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `chk_applications_expected_rate_nonnegative`
        CHECK (`expected_rate` IS NULL OR `expected_rate` >= 0),
    CONSTRAINT `chk_applications_currency_required`
        CHECK (`expected_rate` IS NULL OR `currency` IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
