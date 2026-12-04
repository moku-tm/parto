UPDATE `counties` SET `lat` = 35.835500, `lng` = 50.991500, `population` = 1973470 WHERE `slug` = 'karaj';
UPDATE `counties` SET `lat` = 35.724300, `lng` = 50.983400, `population` = 271829 WHERE `slug` = 'fardis';
UPDATE `counties` SET `lat` = 35.952100, `lng` = 50.607500, `population` = 152437 WHERE `slug` = 'nazarabad';
UPDATE `counties` SET `lat` = 35.961700, `lng` = 50.680000, `population` = 259973 WHERE `slug` = 'savojbolagh';
UPDATE `counties` SET `lat` = 35.725500, `lng` = 50.366200, `population` = 37876 WHERE `slug` = 'eshtehard';
UPDATE `counties` SET `lat` = 36.173000, `lng` = 50.766000, `population` = 16815 WHERE `slug` = 'taleqan';

CREATE TABLE IF NOT EXISTS `national_peaks` (
  `day` DATE NOT NULL,
  `peak_mw` INT UNSIGNED NOT NULL,
  `peak_time` TIME NULL,
  `day_peak_mw` INT UNSIGNED NULL,
  `day_peak_time` TIME NULL,
  `source` VARCHAR(190) NOT NULL DEFAULT 'igmc.ir',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`day`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `national_peaks` (`day`, `peak_mw`, `peak_time`, `day_peak_mw`, `day_peak_time`, `source`) VALUES
('2026-11-20', 42949, '18:41:00', 39012, '12:04:00', 'igmc.ir');

CREATE TABLE IF NOT EXISTS `survey_responses` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `visitor_hash` CHAR(64) NOT NULL,
  `county_slug` VARCHAR(40) NULL,
  `outage` VARCHAR(20) NOT NULL,
  `shift` VARCHAR(20) NOT NULL,
  `feature` VARCHAR(20) NOT NULL,
  `recommend` TINYINT UNSIGNED NOT NULL,
  `idea` VARCHAR(500) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_survey_visitor` (`visitor_hash`),
  KEY `idx_survey_created` (`created_at`),
  KEY `idx_survey_county` (`county_slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `settings` (`key`, `value`) VALUES
('neshan_web_key', ''),
('neshan_service_key', '');
