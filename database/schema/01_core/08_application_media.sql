-- 08_application_media.sql
-- Core table: media submitted with an application.
-- portfolio_media_id is optional. Every INSERT and UPDATE write path in PHP must
-- verify that the referenced portfolio item belongs to the talent profile that
-- owns the application. Snapshot fields (media_type, title, url, thumbnail_url)
-- preserve submitted media history.
-- application_id uses ON DELETE RESTRICT: applications should be withdrawn or
-- transitioned through statuses instead of hard-deleted.

USE `talentspread_db`;

CREATE TABLE IF NOT EXISTS `application_media` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `application_id` BIGINT UNSIGNED NOT NULL,
    `portfolio_media_id` BIGINT UNSIGNED NULL,
    `media_type` ENUM('image', 'video', 'audio', 'document', 'link') NOT NULL,
    `title` VARCHAR(200) NOT NULL,
    `url` VARCHAR(2048) NOT NULL,
    `thumbnail_url` VARCHAR(2048) NULL,
    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_application_media_application_sort` (`application_id`, `sort_order`),
    KEY `idx_application_media_portfolio_media_id` (`portfolio_media_id`),
    CONSTRAINT `fk_application_media_application_id`
        FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_application_media_portfolio_media_id`
        FOREIGN KEY (`portfolio_media_id`) REFERENCES `portfolio_media` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
