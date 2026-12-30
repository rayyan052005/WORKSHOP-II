-- phpMyAdmin SQL Dump (Synchronized with UniFood PostgreSQL System)
-- Target Server: MariaDB 10.11 / MySQL 8+ (phpMyAdmin)
-- Database: `food_delivery_system`

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+08:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

CREATE DATABASE IF NOT EXISTS `food_delivery_system`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;
USE `food_delivery_system`;

-- Drop existing tables cleanly (child tables first)
DROP TABLE IF EXISTS `food`;
DROP TABLE IF EXISTS `customer`;
DROP TABLE IF EXISTS `sellers`;

-- --------------------------------------------------------
-- 1. Table structure for `sellers` (Synced with UniFood stalls)
-- --------------------------------------------------------
CREATE TABLE `sellers` (
  `seller_id` int(11) NOT NULL AUTO_INCREMENT,
  `stall_name` varchar(150) NOT NULL,
  `owner_name` varchar(150) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `campus_location` varchar(150) DEFAULT 'Main Campus',
  `is_open` tinyint(1) NOT NULL DEFAULT 1,
  `operating_hours` varchar(100) DEFAULT '7:30 AM - 6:30 PM',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`seller_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `sellers` (`seller_id`, `stall_name`, `owner_name`, `email`, `phone`, `campus_location`, `is_open`, `operating_hours`) VALUES
(1, 'Cafe Abang Mirul Gemok', 'Cafe Abang Mirul Gemuk', 'seller@unifood.edu', '012-3456789', 'Main Campus', 1, '7:30 AM - 6:30 PM'),
(2, 'AL Baek Cafe', 'AL Baek', 'albaek@unifood.edu', '012-3456789', 'Engineering Campus', 1, '7:30 AM - 6:30 PM');

-- --------------------------------------------------------
-- 2. Table structure for `customer` (Synced with UniFood `users`)
-- --------------------------------------------------------
CREATE TABLE `customer` (
  `customer_id` varchar(10) NOT NULL,
  `unifood_user_id` int(11) DEFAULT NULL,
  `username` varchar(100) DEFAULT NULL,
  `customer_name` varchar(100) NOT NULL,
  `customer_email` varchar(100) NOT NULL,
  `customer_phone` varchar(30) NOT NULL DEFAULT '',
  `customer_address` text NOT NULL,
  `role` varchar(30) NOT NULL DEFAULT 'Student',
  `matric_number` varchar(50) DEFAULT NULL,
  `avatar_url` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`customer_id`),
  UNIQUE KEY `customer_email` (`customer_email`),
  UNIQUE KEY `unifood_user_id` (`unifood_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `customer` (`customer_id`, `unifood_user_id`, `username`, `customer_name`, `customer_email`, `customer_phone`, `customer_address`, `role`, `matric_number`) VALUES
-- Friend's original customers
('C01', NULL, 'arya', 'Arya', 'arya@1.com', '0123695487', 'Kolej Kediaman Satria', 'Student', NULL),
('C02', NULL, 'aiman', 'Aiman', 'aiman@12.com', '0198765432', 'Taman Durian Tunggal', 'Student', NULL),
('C03', NULL, 'farah', 'Farah', 'farah@11.com', '0174567890', 'SU 5', 'Student', NULL),
-- Synced from UniFood PostgreSQL `users` table
('C04', 1,  'student',          'Ahmad Rayyan',    'student@university.edu', '012-3456789', 'Kolej Kediaman Satria', 'Student', NULL),
('C05', 10, 'uchihabossku_484', 'Ahmad Faiz',      'uchihabossku@gmail.com', '016-2278914', 'Main Campus (UTeM)',    'Student', NULL),
('C06', 12, 'anaksungai56_506', 'Muhammad Asrul',  'anaksungai56@gmail.com', '0162218914',  'Main Campus (UTeM)',    'Student', NULL),
('C07', 13, 'puteridlin_457',   'Sofea',           'puteridlin@gmail.com',   '016-2298914', 'Main Campus (UTeM)',    'Student', NULL),
('C08', 14, 'admin',            'Super Admin (UniFood)', 'admin@unifood.edu','010-0000001', 'UniFood HQ · UTeM',     'admin',   NULL);

-- --------------------------------------------------------
-- 3. Table structure for `food` (Synced with UniFood `menu_items`)
-- --------------------------------------------------------
CREATE TABLE `food` (
  `food_id` varchar(10) NOT NULL,
  `unifood_menu_id` int(11) DEFAULT NULL,
  `seller_id` int(11) NOT NULL DEFAULT 1,
  `food_name` varchar(150) NOT NULL,
  `category` varchar(50) NOT NULL DEFAULT 'local',
  `food_description` text DEFAULT NULL,
  `food_price` decimal(10,2) NOT NULL,
  `food_stock` int(11) NOT NULL DEFAULT 50,
  `prep_mins` int(11) NOT NULL DEFAULT 8,
  `badge` varchar(50) DEFAULT 'SPECIAL',
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `image_url` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`food_id`),
  UNIQUE KEY `unifood_menu_id` (`unifood_menu_id`),
  KEY `idx_food_seller` (`seller_id`),
  CONSTRAINT `fk_food_seller` FOREIGN KEY (`seller_id`) REFERENCES `sellers` (`seller_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `food` (`food_id`, `unifood_menu_id`, `seller_id`, `food_name`, `category`, `food_description`, `food_price`, `food_stock`, `prep_mins`, `badge`, `is_available`, `image_url`) VALUES
-- Synced from UniFood PostgreSQL `menu_items` table
('F01', 1, 1, 'Nasi Lemak Ayam Berempah',      'local',   'Fragrant coconut rice, house sambal, crispy spiced chicken & anchovies.', 8.50,  50, 8,  'CAMPUS FAVORITE', 1, NULL),
('F02', 2, 1, 'Wok-Hei Penang Char Kuey Teow', 'local',   'Smoky flat rice noodles stir-fried with prawns, chives, bean sprouts & egg.', 7.90, 50, 7, 'HOT FROM WOK', 1, NULL),
('F03', 3, 1, 'Crispy Kaya Butter Toast & Eggs','snacks', 'Charcoal-toasted bread with pandan kaya, cold butter slab & two soft-boiled eggs.', 5.20, 50, 5, 'QUICK BITE', 1, 'uploads/dish_3_1795696741.jpg'),
('F04', 4, 2, 'Teriyaki Chicken Harvest Bowl', 'healthy', 'Warm brown rice, charred broccoli, edamame, soft egg & sesame glaze.', 11.90, 50, 10, 'FEEL-GOOD FOOD', 1, NULL),
('F05', 5, 2, 'Crispy Chicken Melt Burger',    'western', 'Toasted brioche bun, cheddar melt, crispy thigh cutlet, spicy mayo & fries.', 9.80, 50, 9, 'BESTSELLER', 1, NULL),
('F06', 6, 2, 'Oat Milk Dirty Matcha Latte',   'drinks',  'Whisked Uji matcha layered over creamy oat milk and a double espresso shot.', 6.90, 50, 4, 'STUDY FUEL', 1, NULL),
('F07', 7, 1, 'Crispy Ayam Gunting Spicy XXL', 'snacks',  'Super crispy XXL fried chicken with spicy pepper seasoning', 8.90, 45, 6, 'SPECIAL', 1, 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?w=500'),
('F08', 8, 1, 'Nasi Putih Ayam Buttermilk',    'local',   'Creamy buttermilk chicken served with warm white rice—comfort food at its best.', 7.00, 50, 8, 'NEW ITEM', 1, 'uploads/dish_8_1795451714.jpg'),
-- Friend's original food items preserved
('F09', NULL, 1, 'Nasi Lemak Ayam Goreng',     'local',   'Fragrant coconut rice with fried chicken, sambal, egg, and peanuts', 8.50, 25, 8, 'SPECIAL', 1, NULL),
('F10', NULL, 1, 'Mee Goreng Mamak',           'local',   'Stir-fried yellow noodles with tofu, egg, bean sprouts, and spicy sauce', 7.00, 15, 7, 'SPECIAL', 1, NULL),
('F11', NULL, 2, 'Briyani',                    'local',   'Spiced basmati rice served with tender chicken curry', 12.00, 10, 10, 'SPECIAL', 1, NULL);

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
