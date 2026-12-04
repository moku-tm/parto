CREATE TABLE IF NOT EXISTS `user_locations` (
  `user_id` INT UNSIGNED NOT NULL,
  `province_id` INT UNSIGNED NOT NULL,
  `city` VARCHAR(100) NOT NULL DEFAULT '',
  `source` VARCHAR(8) NOT NULL DEFAULT 'ip',
  `lat` DECIMAL(9,6) NULL,
  `lng` DECIMAL(9,6) NULL,
  `located_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  KEY `idx_user_locations_province` (`province_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
