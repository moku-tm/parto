CREATE TABLE IF NOT EXISTS `counties` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(50) NOT NULL,
  `name_fa` VARCHAR(100) NOT NULL,
  `lat` DECIMAL(9,6) NOT NULL,
  `lng` DECIMAL(9,6) NOT NULL,
  `population` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_counties_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(190) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `name` VARCHAR(100) NOT NULL DEFAULT '',
  `role` ENUM('user','admin') NOT NULL DEFAULT 'user',
  `county_id` INT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_county` (`county_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `grid_readings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `county_id` INT UNSIGNED NOT NULL,
  `ts` DATETIME NOT NULL,
  `load_mw` DECIMAL(10,2) NOT NULL,
  `capacity_mw` DECIMAL(10,2) NOT NULL,
  `source` VARCHAR(30) NOT NULL DEFAULT 'simulated',
  PRIMARY KEY (`id`),
  KEY `idx_grid_county_ts` (`county_id`, `ts`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `gas_readings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `county_id` INT UNSIGNED NOT NULL,
  `ts` DATETIME NOT NULL,
  `pressure_index` DECIMAL(5,2) NOT NULL,
  `source` VARCHAR(30) NOT NULL DEFAULT 'simulated',
  PRIMARY KEY (`id`),
  KEY `idx_gas_county_ts` (`county_id`, `ts`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `weather_cache` (
  `county_id` INT UNSIGNED NOT NULL,
  `fetched_at` DATETIME NOT NULL,
  `payload` JSON NOT NULL,
  PRIMARY KEY (`county_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `air_cache` (
  `county_id` INT UNSIGNED NOT NULL,
  `fetched_at` DATETIME NOT NULL,
  `payload` JSON NOT NULL,
  PRIMARY KEY (`county_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `alerts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `county_id` INT UNSIGNED NULL,
  `level` ENUM('green','yellow','orange','red') NOT NULL DEFAULT 'yellow',
  `title` VARCHAR(190) NOT NULL,
  `body` TEXT NULL,
  `starts_at` DATETIME NOT NULL,
  `ends_at` DATETIME NULL,
  `created_by` INT UNSIGNED NULL,
  PRIMARY KEY (`id`),
  KEY `idx_alerts_county` (`county_id`),
  KEY `idx_alerts_window` (`starts_at`, `ends_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `support_clicks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `alert_id` INT UNSIGNED NOT NULL,
  `county_id` INT UNSIGNED NULL,
  `session_hash` CHAR(64) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_support_alert_session` (`alert_id`, `session_hash`),
  KEY `idx_support_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `surveys` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `county_id` INT UNSIGNED NULL,
  `answers` JSON NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_surveys_county` (`county_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `page_views` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `path` VARCHAR(190) NOT NULL,
  `session_hash` CHAR(64) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_views_created` (`created_at`),
  KEY `idx_views_session` (`session_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `settings` (
  `key` VARCHAR(100) NOT NULL,
  `value` TEXT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `counties` (`slug`, `name_fa`, `lat`, `lng`, `population`) VALUES
('karaj',       'کرج',      35.840000, 50.940000, 1973470),
('fardis',      'فردیس',    35.725000, 50.985000,  260000),
('nazarabad',   'نظرآباد',  35.952000, 50.607000,  150000),
('savojbolagh', 'ساوجبلاغ', 35.962000, 50.677000,  280000),
('eshtehard',   'اشتهارد',  35.725000, 50.366000,   45000),
('taleqan',     'طالقان',   36.172000, 50.766000,   26000);

INSERT IGNORE INTO `settings` (`key`, `value`) VALUES
('site_name', 'پرتو'),
('data_source', 'simulated'),
('demo_mode', '1');

CREATE TABLE IF NOT EXISTS `support_taps` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `county_slug` VARCHAR(40) NOT NULL,
  `visitor_hash` CHAR(64) NOT NULL,
  `day` DATE NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_support_visitor_county_day` (`visitor_hash`, `county_slug`, `day`),
  KEY `idx_support_county_day` (`county_slug`, `day`),
  KEY `idx_support_taps_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
