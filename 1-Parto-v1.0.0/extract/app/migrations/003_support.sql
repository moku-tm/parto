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
