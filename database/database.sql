-- =====================================================================
--  Weather Forecast  -  MySQL / MariaDB schema
--  Import this file once (phpMyAdmin -> Import, or: mysql -u root < database.sql)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `weather_forecast`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `weather_forecast`;

-- ---------------------------------------------------------------------
-- Registered users (passwords are stored ONLY as password_hash() hashes)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`          VARCHAR(100)  NOT NULL,
  `email`         VARCHAR(190)  NOT NULL,
  `password_hash` VARCHAR(255)  NOT NULL,
  `location`      VARCHAR(150)  NOT NULL DEFAULT '',
  `city_name`     VARCHAR(100)  NOT NULL DEFAULT 'Lucknow',
  `city_admin`    VARCHAR(100)  NOT NULL DEFAULT 'Uttar Pradesh',
  `city_country`  VARCHAR(100)  NOT NULL DEFAULT 'India',
  `city_lat`      DECIMAL(9,6)  NOT NULL DEFAULT 26.846700,
  `city_lon`      DECIMAL(9,6)  NOT NULL DEFAULT 80.946200,
  `temp_unit`     ENUM('C','F')      NOT NULL DEFAULT 'C',
  `wind_unit`     ENUM('kmh','mph')  NOT NULL DEFAULT 'kmh',
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_login`    DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Every city a user searches / opens (one row per search)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `search_history` (
  `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`       INT UNSIGNED NOT NULL,
  `query_text`    VARCHAR(150)  NOT NULL DEFAULT '',
  `city_name`     VARCHAR(100)  NOT NULL,
  `admin`         VARCHAR(100)  NOT NULL DEFAULT '',
  `country`       VARCHAR(100)  NOT NULL DEFAULT '',
  `lat`           DECIMAL(9,6)  NOT NULL,
  `lon`           DECIMAL(9,6)  NOT NULL,
  `temperature_c` DECIMAL(4,1)  NULL DEFAULT NULL,   -- weather snapshot at search time
  `weather`       VARCHAR(40)   NULL DEFAULT NULL,   -- e.g. "Partly Cloudy"
  `searched_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sh_user_time` (`user_id`, `searched_at`),
  CONSTRAINT `fk_sh_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Favorite cities
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `favorites` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `place_key`  CHAR(40)     NOT NULL,            -- sha1(name|lat|lon) -> prevents duplicates
  `city_name`  VARCHAR(100) NOT NULL,
  `admin`      VARCHAR(100) NOT NULL DEFAULT '',
  `country`    VARCHAR(100) NOT NULL DEFAULT '',
  `lat`        DECIMAL(9,6) NOT NULL,
  `lon`        DECIMAL(9,6) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fav_user_place` (`user_id`, `place_key`),
  CONSTRAINT `fk_fav_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Notification switches (Notifications page)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notification_settings` (
  `user_id`       INT UNSIGNED NOT NULL,
  `rain_alert`    TINYINT(1) NOT NULL DEFAULT 1,
  `temp_alert`    TINYINT(1) NOT NULL DEFAULT 1,
  `severe_alert`  TINYINT(1) NOT NULL DEFAULT 1,
  `daily_summary` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`user_id`),
  CONSTRAINT `fk_ns_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Contact Us messages (About page)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NULL DEFAULT NULL,
  `name`       VARCHAR(100) NOT NULL,
  `email`      VARCHAR(190) NOT NULL,
  `subject`    VARCHAR(60)  NOT NULL,
  `message`    TEXT         NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_cm_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Forgot-password tokens (only the SHA-256 of the token is stored)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `password_resets` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `token_hash` CHAR(64)     NOT NULL,
  `expires_at` DATETIME     NOT NULL,
  `used`       TINYINT(1)   NOT NULL DEFAULT 0,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pr_token` (`token_hash`),
  CONSTRAINT `fk_pr_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Failed login attempts (simple brute-force protection)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email`        VARCHAR(190) NOT NULL,
  `ip`           VARCHAR(45)  NOT NULL,
  `attempted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_la_email` (`email`, `attempted_at`),
  KEY `idx_la_ip` (`ip`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
