-- phpMyAdmin / MariaDB SQL
-- Replaces/syncs `customer` with UniFood's `users` table schema
-- Database: `food_delivery_system`

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+08:00";

USE `food_delivery_system`;

-- Optional: remove old `customer` table if replacing it with `users`
-- DROP TABLE IF EXISTS `customer`;

DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_code` varchar(10) DEFAULT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL DEFAULT '',
  `full_name` varchar(150) NOT NULL,
  `role` varchar(30) NOT NULL DEFAULT 'Student',
  `matric_number` varchar(50) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `avatar_url` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Synced with UniFood PostgreSQL `users` + Friend's original `customer` rows
INSERT INTO `users` (
  `id`, `customer_code`, `username`, `email`, `password_hash`,
  `full_name`, `role`, `matric_number`, `phone`, `address`
) VALUES
(1,  'C04', 'student',          'student@university.edu', '', 'Ahmad Rayyan',                'Student', NULL,         '012-3456789', 'Kolej Kediaman Satria'),
(2,  NULL,  'albaek',           'albaek@unifood.edu',     '', 'AL Baek (AL Baek Cafe)',      'seller',  NULL,         '012-3456789', 'Engineering Campus'),
(3,  NULL,  'rider',            'rider@unifood.edu',      '', 'Muhammad Alif (UTeM Runner)','rider',   'B032110099', '013-8821945', 'Main Campus (UTeM)'),
(10, 'C05', 'uchihabossku_484', 'uchihabossku@gmail.com', '', 'Ahmad Faiz',                  'Student', NULL,         '016-2278914', 'Main Campus (UTeM)'),
(12, 'C06', 'anaksungai56_506', 'anaksungai56@gmail.com', '', 'Muhammad Asrul',              'Student', NULL,         '0162218914',  'Main Campus (UTeM)'),
(13, 'C07', 'puteridlin_457',   'puteridlin@gmail.com',   '', 'Sofea',                       'Student', NULL,         '016-2298914', 'Main Campus (UTeM)'),
(14, 'C08', 'admin',            'admin@unifood.edu',      '', 'Super Admin (UniFood)',       'admin',   NULL,         '010-0000001', 'UniFood HQ · UTeM'),
-- Friend's original 3 customers migrated into `users`
(15, 'C01', 'arya',             'arya@1.com',             '', 'Arya',                        'Student', NULL,         '0123695487',  'Kolej Kediaman Satria'),
(16, 'C02', 'aiman',            'aiman@12.com',           '', 'Aiman',                       'Student', NULL,         '0198765432',  'Taman Durian Tunggal'),
(17, 'C03', 'farah',            'farah@11.com',           '', 'Farah',                       'Student', NULL,         '0174567890',  'SU 5');

COMMIT;
