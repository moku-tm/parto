ALTER TABLE `users` ADD COLUMN `doc_status` VARCHAR(12) NOT NULL DEFAULT 'none';
ALTER TABLE `users` ADD COLUMN `doc_type` VARCHAR(30) NULL;
ALTER TABLE `users` ADD COLUMN `doc_path` VARCHAR(255) NULL;
ALTER TABLE `users` ADD COLUMN `doc_deadline` DATETIME NULL;
ALTER TABLE `users` ADD COLUMN `doc_submitted_at` DATETIME NULL;
ALTER TABLE `users` ADD COLUMN `doc_note` VARCHAR(255) NULL;

UPDATE `users` SET `doc_deadline` = DATE_ADD(NOW(), INTERVAL 1 DAY)
WHERE `role` <> 'admin' AND `job` <> 'citizen' AND `doc_deadline` IS NULL;
