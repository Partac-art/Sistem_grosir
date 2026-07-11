-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               8.0.30 - MySQL Community Server - GPL
-- Server OS:                    Win64
-- HeidiSQL Version:             12.1.0.6537
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

-- Dumping structure for table grosir_sembako.users
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `user_type` varchar(20) NOT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  KEY `idx_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table grosir_sembako.users: ~4 rows (approximately)
INSERT INTO `users` (`id`, `username`, `password`, `full_name`, `user_type`, `is_active`, `created_at`) VALUES
	(1, 'admin', '$2y$10$jRIdp8CX1yk1//lpeiDmBeHV63e9sL/q7iQuVKiWDGoQzz7dqPmwq', 'bapak matondang', 'admin', 1, '2025-12-24 14:59:48'),
	(2, 'inventory', '$2y$10$nJMYa6QKvO7I8SJ9RgDZ1u6KzVfXbLdHjWcPqYrT3N4B5C6D7E8F9G', 'Staff Inventory', 'inventory', 1, '2025-12-24 14:59:48'),
	(3, 'kasir', '$2y$10$nJMYa6QKvO7I8SJ9RgDZ1u6KzVfXbLdHjWcPqYrT3N4B5C6D7E8F9G', 'steven', 'cashier', 1, '2025-12-24 14:59:48'),
	(4, 'partac', '$2y$10$ktAgZCTAN9BaAZxnHjVfyu2CSE4bowDge58IADwO1XNZIZB92Ie7G', 'muhammad reza', 'cashier', 1, '2025-12-25 05:23:15');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
