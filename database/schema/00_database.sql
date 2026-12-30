-- TalentSpread database creation
-- MySQL 8.4 / InnoDB / utf8mb4
-- Note: if talentspread_db already exists, IF NOT EXISTS leaves its existing
-- character set and collation unchanged. Verify or alter it separately.
-- This file creates the database only. It does not create any tables.

CREATE DATABASE IF NOT EXISTS `talentspread_db`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_0900_ai_ci;

USE `talentspread_db`;
