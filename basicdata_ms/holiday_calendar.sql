CREATE TABLE IF NOT EXISTS `holiday_calendar` (
  `calendar_date` date NOT NULL,
  `calendar_year` smallint(5) unsigned NOT NULL,
  `is_workday` tinyint(1) NOT NULL DEFAULT 0,
  `weekday_name` varchar(10) NOT NULL DEFAULT '',
  `description` text NOT NULL,
  `source_file` varchar(255) NOT NULL DEFAULT '',
  `imported_by` varchar(50) NOT NULL DEFAULT '',
  `last_modify` datetime NOT NULL,
  PRIMARY KEY (`calendar_date`),
  KEY `idx_holiday_calendar_year` (`calendar_year`),
  KEY `idx_holiday_calendar_workday` (`calendar_year`,`is_workday`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
