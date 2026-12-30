-- phpMyAdmin / MariaDB SQL (Synchronized with UniFood PostgreSQL)
-- Tables: `promos`, `promo_items`

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+08:00";

/*!40101 SET NAMES utf8mb4 */;

DROP TABLE IF EXISTS `promo_items`;
DROP TABLE IF EXISTS `promos`;

-- --------------------------------------------------------
-- 1. Table structure for `promos`
-- --------------------------------------------------------
CREATE TABLE `promos` (
  `promo_id` varchar(20) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `promo_name` varchar(100) NOT NULL,
  `discount_value` decimal(6,2) NOT NULL DEFAULT 0.00,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`promo_id`),
  KEY `idx_promos_seller` (`seller_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- 2. Table structure for `promo_items`
-- --------------------------------------------------------
CREATE TABLE `promo_items` (
  `promo_id` varchar(20) NOT NULL,
  `menu_item_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`promo_id`, `menu_item_id`),
  KEY `idx_promo_items_menu` (`menu_item_id`),
  CONSTRAINT `fk_promo_items_promo` FOREIGN KEY (`promo_id`)
    REFERENCES `promos` (`promo_id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- 3. Synchronized Data from UniFood PostgreSQL
--    seller_id: 1 = Cafe Abang Mirul Gemok, 2 = AL Baek Cafe
--    menu_item_id: 1 = Nasi Lemak Ayam Berempah, 8 = Nasi Putih Ayam Buttermilk,
--                  4 = Teriyaki Chicken Harvest Bowl, 5 = Crispy Chicken Melt Burger
-- --------------------------------------------------------
INSERT INTO `promos` (
  `promo_id`, `seller_id`, `promo_name`, `discount_value`, `start_date`, `end_date`, `is_active`
) VALUES
('MIRUL2',  1, 'Mirul Signature Dishes RM2 Off', 2.00, '2026-12-13', '2027-12-13', 1),
('ALBAEK3', 2, 'AL Baek Combo RM3 Off',          3.00, '2026-12-13', '2027-12-13', 1);

INSERT INTO `promo_items` (`promo_id`, `menu_item_id`) VALUES
('MIRUL2',  1),
('MIRUL2',  8),
('ALBAEK3', 4),
('ALBAEK3', 5);

COMMIT;
