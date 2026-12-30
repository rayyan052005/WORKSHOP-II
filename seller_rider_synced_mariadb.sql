-- phpMyAdmin / MariaDB SQL Dump (Synchronized with UniFood System)
-- Target Server: MariaDB 10.11+ / MySQL 8+ (phpMyAdmin)
-- Tables: `seller`, `rider`

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+08:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

CREATE DATABASE IF NOT EXISTS `unifood_partners`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;
USE `unifood_partners`;

DROP TABLE IF EXISTS `rider`;
DROP TABLE IF EXISTS `seller`;

-- --------------------------------------------------------
-- 1. Table structure for `seller` (Synced with UniFood `sellers`)
-- --------------------------------------------------------
CREATE TABLE `seller` (
  `seller_id` varchar(10) NOT NULL,
  `unifood_seller_id` int(11) DEFAULT NULL,
  `stall_name` varchar(150) NOT NULL,
  `owner_name` varchar(150) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL DEFAULT '',
  `phone` varchar(30) DEFAULT NULL,
  `campus_location` varchar(150) DEFAULT 'Main Campus',
  `is_open` tinyint(1) NOT NULL DEFAULT 1,
  `operating_hours` varchar(100) DEFAULT '7:30 AM - 6:30 PM',
  `avatar_url` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`seller_id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `unifood_seller_id` (`unifood_seller_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `seller` (
  `seller_id`, `unifood_seller_id`, `stall_name`, `owner_name`, `email`,
  `password_hash`, `phone`, `campus_location`, `is_open`, `operating_hours`, `avatar_url`
) VALUES
('S01', 1, 'Cafe Abang Mirul Gemok', 'Cafe Abang Mirul Gemuk', 'seller@unifood.edu', '', '012-3456789', 'Main Campus',        1, '7:30 AM - 6:30 PM', NULL),
('S02', 2, 'AL Baek Cafe',           'AL Baek',                'albaek@unifood.edu', '', '012-3456789', 'Engineering Campus', 1, '7:30 AM - 6:30 PM', NULL);

-- --------------------------------------------------------
-- 2. Table structure for `rider` (Synced with UniFood `riders`)
-- --------------------------------------------------------
CREATE TABLE `rider` (
  `rider_id` varchar(10) NOT NULL,
  `unifood_rider_id` int(11) DEFAULT NULL,
  `unifood_user_id` int(11) DEFAULT NULL,
  `rider_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL DEFAULT '',
  `phone` varchar(30) DEFAULT NULL,
  `vehicle_type` varchar(50) DEFAULT 'Motorcycle (Honda EX5)',
  `vehicle_plate` varchar(20) DEFAULT 'MCL 4821',
  `is_online` tinyint(1) NOT NULL DEFAULT 1,
  `current_zone` varchar(100) DEFAULT 'Main Campus (UTeM)',
  `total_delivered` int(11) NOT NULL DEFAULT 0,
  `earnings_today` decimal(10,2) NOT NULL DEFAULT 0.00,
  `rating` decimal(3,2) NOT NULL DEFAULT 5.00,
  `avatar_url` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`rider_id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `unifood_rider_id` (`unifood_rider_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `rider` (
  `rider_id`, `unifood_rider_id`, `unifood_user_id`, `rider_name`, `email`,
  `password_hash`, `phone`, `vehicle_type`, `vehicle_plate`, `is_online`,
  `current_zone`, `total_delivered`, `earnings_today`, `rating`, `avatar_url`
) VALUES
('R01', 1, 3, 'Muhammad Alif', 'rider@unifood.edu', '', '013-8821945', 'Motorcycle (Honda EX5)', 'MCL 4821', 1, 'Main Campus (UTeM)', 3, 6.00, 4.90, 'uploads/rider_1_1795632021.jpg');

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
