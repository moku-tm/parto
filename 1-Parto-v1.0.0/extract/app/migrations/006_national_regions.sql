ALTER TABLE `counties`
  ADD COLUMN `neshan_id` INT UNSIGNED NULL AFTER `slug`,
  ADD COLUMN `synced_at` DATETIME NULL,
  ADD UNIQUE KEY `uq_counties_neshan` (`neshan_id`);
