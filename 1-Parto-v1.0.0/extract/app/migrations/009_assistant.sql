CREATE TABLE IF NOT EXISTS `assistant_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `visitor_hash` CHAR(64) NOT NULL,
  `county_slug` VARCHAR(100) NULL,
  `question` VARCHAR(300) NOT NULL,
  `intent` VARCHAR(40) NOT NULL DEFAULT 'status',
  `answer` TEXT NOT NULL,
  `verdict` VARCHAR(10) NOT NULL DEFAULT 'info',
  `mode` VARCHAR(10) NOT NULL DEFAULT 'rules',
  `tools` JSON NULL,
  `latency_ms` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_assistant_created` (`created_at`),
  KEY `idx_assistant_visitor` (`visitor_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
