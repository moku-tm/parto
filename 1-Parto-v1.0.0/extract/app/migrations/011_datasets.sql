CREATE TABLE IF NOT EXISTS `datasets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kind` ENUM('peaks','weather','normals','model') NOT NULL,
  `file_name` VARCHAR(190) NOT NULL,
  `source` VARCHAR(190) NOT NULL,
  `fetched_at` DATE NOT NULL,
  `rows_added` INT UNSIGNED NOT NULL DEFAULT 0,
  `rows_updated` INT UNSIGNED NOT NULL DEFAULT 0,
  `rows_skipped` INT UNSIGNED NOT NULL DEFAULT 0,
  `meta` JSON NULL,
  `user_id` INT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_datasets_kind` (`kind`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `weather_hourly` (
  `province_id` INT UNSIGNED NOT NULL,
  `ts` DATETIME NOT NULL,
  `temp_c` DECIMAL(4,1) NOT NULL,
  `humidity` TINYINT UNSIGNED NULL,
  `wind_kmh` DECIMAL(5,1) NULL,
  `dataset_id` INT UNSIGNED NULL,
  PRIMARY KEY (`province_id`, `ts`),
  KEY `idx_weather_hourly_ts` (`ts`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `climate_normals` (
  `province_id` INT UNSIGNED NOT NULL,
  `month` TINYINT UNSIGNED NOT NULL,
  `temp_mean` DECIMAL(4,1) NOT NULL,
  `temp_min` DECIMAL(4,1) NULL,
  `temp_max` DECIMAL(4,1) NULL,
  `period` VARCHAR(20) NOT NULL DEFAULT '',
  `dataset_id` INT UNSIGNED NULL,
  PRIMARY KEY (`province_id`, `month`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `load_models` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `scope` VARCHAR(40) NOT NULL,
  `intercept` DOUBLE NOT NULL,
  `coef_temp` DOUBLE NOT NULL,
  `coef_cdd` DOUBLE NULL,
  `coef_hdd` DOUBLE NULL,
  `r2` DECIMAL(5,4) NULL,
  `n_obs` INT UNSIGNED NULL,
  `fit_from` DATE NOT NULL,
  `fit_to` DATE NOT NULL,
  `dataset_id` INT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_load_models_fit` (`scope`, `fit_from`, `fit_to`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `national_peaks` ADD COLUMN `dataset_id` INT UNSIGNED NULL;
