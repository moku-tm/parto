ALTER TABLE `counties`
  ADD COLUMN `parent_id` INT UNSIGNED NULL AFTER `neshan_id`,
  ADD COLUMN `part_id` INT UNSIGNED NULL AFTER `parent_id`,
  ADD UNIQUE KEY `uq_counties_part` (`part_id`),
  ADD KEY `idx_counties_parent` (`parent_id`);
