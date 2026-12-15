-- Online Crime Reporting System: database schema (MySQL 8 / MariaDB 10.6+)
-- Import this file first, then database/seed.sql for demo data.

CREATE DATABASE IF NOT EXISTS `ocrs` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `ocrs`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `report_updates`;
DROP TABLE IF EXISTS `reports`;
DROP TABLE IF EXISTS `officers`;
SET FOREIGN_KEY_CHECKS = 1;

-- Police officers and administrators who handle reports.
CREATE TABLE `officers` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `first_name`    VARCHAR(60)  NOT NULL,
  `last_name`     VARCHAR(60)  NOT NULL,
  `email`         VARCHAR(120) NOT NULL,
  `phone`         VARCHAR(20)  NOT NULL,
  `badge_no`      VARCHAR(20)  NOT NULL,
  `station`       VARCHAR(100) NOT NULL,
  `division`      VARCHAR(20)  NOT NULL,
  `gender`        VARCHAR(10)  NOT NULL,
  `blood_group`   VARCHAR(3)   NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role`          VARCHAR(10)  NOT NULL DEFAULT 'officer',   -- admin | officer
  `is_active`     TINYINT(1)   NOT NULL DEFAULT 0,           -- new sign-ups wait for approval
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_login_at` DATETIME     NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_officers_email` (`email`),
  UNIQUE KEY `uq_officers_badge` (`badge_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reports filed by citizens. One table for every category.
CREATE TABLE `reports` (
  `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reference_code`      CHAR(12)     NOT NULL,                 -- e.g. OCR-7K2M9QXA, given to the reporter
  `category`            VARCHAR(20)  NOT NULL,                 -- see includes/constants.php
  `title`               VARCHAR(150) NOT NULL,
  `description`         TEXT         NOT NULL,
  `incident_date`       DATE         NOT NULL,
  `division`            VARCHAR(20)  NOT NULL,
  `location`            VARCHAR(255) NOT NULL,
  `is_anonymous`        TINYINT(1)   NOT NULL DEFAULT 0,
  `reporter_name`       VARCHAR(120) NULL,
  `reporter_gender`     VARCHAR(10)  NULL,
  `reporter_phone`      VARCHAR(20)  NULL,
  `reporter_email`      VARCHAR(120) NULL,
  `reporter_nid`        VARCHAR(20)  NULL,
  `status`              VARCHAR(15)  NOT NULL DEFAULT 'pending', -- pending | in_progress | resolved | rejected
  `assigned_officer_id` INT UNSIGNED NULL,
  `created_at`          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `closed_at`           DATETIME     NULL,                     -- set when resolved or rejected
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reports_reference` (`reference_code`),
  KEY `ix_reports_created` (`created_at`),
  KEY `ix_reports_status` (`status`),
  KEY `ix_reports_category` (`category`),
  KEY `ix_reports_division` (`division`),
  CONSTRAINT `fk_reports_officer` FOREIGN KEY (`assigned_officer_id`) REFERENCES `officers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Timeline of status changes and notes on each report.
CREATE TABLE `report_updates` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `report_id`   INT UNSIGNED NOT NULL,
  `officer_id`  INT UNSIGNED NULL,
  `status`      VARCHAR(15)  NOT NULL,
  `note`        TEXT         NULL,
  `is_public`   TINYINT(1)   NOT NULL DEFAULT 1,               -- shown to the reporter on the tracking page
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_updates_report` (`report_id`, `created_at`),
  CONSTRAINT `fk_updates_report`  FOREIGN KEY (`report_id`)  REFERENCES `reports` (`id`)  ON DELETE CASCADE,
  CONSTRAINT `fk_updates_officer` FOREIGN KEY (`officer_id`) REFERENCES `officers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
