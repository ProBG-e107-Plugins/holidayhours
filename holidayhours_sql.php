<?php exit; ?>

CREATE TABLE `holidayhours_notice` (
  `notice_id` int unsigned NOT NULL AUTO_INCREMENT,
  `notice_active` tinyint unsigned NOT NULL DEFAULT '0',
  `notice_show_hours` tinyint unsigned NOT NULL DEFAULT '1',
  `notice_start` int unsigned NOT NULL DEFAULT '0',
  `notice_end` int unsigned NOT NULL DEFAULT '0',
  `notice_priority` int NOT NULL DEFAULT '0',
  `notice_revision` int unsigned NOT NULL DEFAULT '1',
  PRIMARY KEY (`notice_id`),
  KEY `notice_schedule` (`notice_active`,`notice_start`,`notice_end`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `holidayhours_notice_text` (
  `notice_id` int unsigned NOT NULL,
  `notice_language` varchar(64) NOT NULL DEFAULT '',
  `notice_title` varchar(255) NOT NULL DEFAULT '',
  `notice_intro` text NOT NULL,
  `notice_outro` text NOT NULL,
  `notice_button` varchar(100) NOT NULL DEFAULT '',
  PRIMARY KEY (`notice_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `holidayhours_location` (
  `location_id` int unsigned NOT NULL AUTO_INCREMENT,
  `location_active` tinyint unsigned NOT NULL DEFAULT '1',
  `location_order` int unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`location_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `holidayhours_location_text` (
  `location_id` int unsigned NOT NULL,
  `location_language` varchar(64) NOT NULL DEFAULT '',
  `location_title` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`location_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `holidayhours_notice_location` (
  `notice_id` int unsigned NOT NULL,
  `location_id` int unsigned NOT NULL,
  PRIMARY KEY (`notice_id`,`location_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `holidayhours_day` (
  `day_id` int unsigned NOT NULL AUTO_INCREMENT,
  `notice_id` int unsigned NOT NULL,
  `location_id` int unsigned NOT NULL,
  `day_date` date NOT NULL,
  `day_mode` varchar(16) NOT NULL DEFAULT 'closed',
  PRIMARY KEY (`day_id`),
  UNIQUE KEY `day_unique` (`notice_id`,`location_id`,`day_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `holidayhours_day_text` (
  `day_id` int unsigned NOT NULL,
  `day_language` varchar(64) NOT NULL DEFAULT '',
  `day_note` text NOT NULL,
  PRIMARY KEY (`day_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `holidayhours_interval` (
  `interval_id` int unsigned NOT NULL AUTO_INCREMENT,
  `day_id` int unsigned NOT NULL,
  `interval_start` smallint unsigned NOT NULL,
  `interval_end` smallint unsigned NOT NULL,
  PRIMARY KEY (`interval_id`),
  KEY `interval_day` (`day_id`,`interval_start`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
