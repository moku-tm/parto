CREATE TABLE IF NOT EXISTS `subregions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `province_id` INT UNSIGNED NOT NULL,
  `neshan_id` INT UNSIGNED NOT NULL,
  `slug` VARCHAR(100) NOT NULL,
  `name_fa` VARCHAR(100) NOT NULL,
  `lat` DECIMAL(9,6) NOT NULL,
  `lng` DECIMAL(9,6) NOT NULL,
  `population` INT UNSIGNED NOT NULL DEFAULT 0,
  `synced_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_subregions_neshan` (`neshan_id`),
  KEY `idx_subregions_province` (`province_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
