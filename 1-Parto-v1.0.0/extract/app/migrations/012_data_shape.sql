ALTER TABLE `weather_hourly` ADD COLUMN `city` VARCHAR(100) NOT NULL DEFAULT '' AFTER `province_id`;

ALTER TABLE `weather_hourly` DROP PRIMARY KEY, ADD PRIMARY KEY (`province_id`, `city`, `ts`);

ALTER TABLE `climate_normals` ADD COLUMN `city` VARCHAR(100) NOT NULL DEFAULT '' AFTER `province_id`, ADD COLUMN `hour` TINYINT UNSIGNED NULL AFTER `month`, ADD COLUMN `hour_key` TINYINT UNSIGNED NOT NULL DEFAULT 24 AFTER `hour`;

ALTER TABLE `climate_normals` DROP PRIMARY KEY, ADD PRIMARY KEY (`province_id`, `city`, `month`, `hour_key`);

ALTER TABLE `load_models` ADD COLUMN `coefficients` JSON NULL, ADD COLUMN `metrics` JSON NULL, ADD COLUMN `base_temp` DECIMAL(4,1) NULL, ADD COLUMN `is_active` TINYINT UNSIGNED NOT NULL DEFAULT 0, ADD KEY `idx_load_models_active` (`scope`, `is_active`);

ALTER TABLE `load_models` MODIFY `coef_temp` DOUBLE NULL;
