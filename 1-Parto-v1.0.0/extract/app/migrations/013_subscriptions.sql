ALTER TABLE `users` ADD COLUMN `job` VARCHAR(30) NOT NULL DEFAULT 'citizen' AFTER `role`, ADD COLUMN `trial_ends_at` DATETIME NULL, ADD COLUMN `sub_ends_at` DATETIME NULL;

UPDATE `users` SET `trial_ends_at` = DATE_ADD(NOW(), INTERVAL 3 DAY) WHERE `trial_ends_at` IS NULL;

CREATE TABLE IF NOT EXISTS `plans` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(80) NOT NULL,
  `tagline` VARCHAR(160) NOT NULL DEFAULT '',
  `days` SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  `price` INT UNSIGNED NOT NULL DEFAULT 100000,
  `features` TEXT NULL,
  `is_active` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `is_featured` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `sort` SMALLINT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_plans_active` (`is_active`, `sort`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `plans` (`title`, `tagline`, `days`, `price`, `features`, `is_active`, `is_featured`, `sort`)
SELECT 'اشتراک یک‌ماهه', 'دسترسی کامل به همهٔ بخش‌های پرتو', 30, 100000,
'وضعیت لحظه‌ای برق و گاز ۳۱ استان\nپیش‌بینی بار و بهترین زمان مصرف\nهشدارها و گزارش‌های تحلیلی\nنقشه و جزئیات شهرستان‌ها', 1, 1, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `plans`);

CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `plan_id` INT UNSIGNED NULL,
  `plan_title` VARCHAR(80) NOT NULL DEFAULT '',
  `days` SMALLINT UNSIGNED NOT NULL,
  `amount` INT UNSIGNED NOT NULL,
  `authority` VARCHAR(64) NULL,
  `status` VARCHAR(10) NOT NULL DEFAULT 'pending',
  `ref_id` VARCHAR(40) NULL,
  `card_pan` VARCHAR(30) NULL,
  `message` VARCHAR(190) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `paid_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payments_authority` (`authority`),
  KEY `idx_payments_user` (`user_id`, `created_at`),
  KEY `idx_payments_status` (`status`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `assistant_usage` (
  `user_id` INT UNSIGNED NOT NULL,
  `day` DATE NOT NULL,
  `used` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`user_id`, `day`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
