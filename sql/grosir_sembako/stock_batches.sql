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

-- Dumping structure for table grosir_sembako.stock_batches
CREATE TABLE IF NOT EXISTS `stock_batches` (
  `id` int NOT NULL AUTO_INCREMENT,
  `product_id` int NOT NULL,
  `batch_code` varchar(50) NOT NULL COMMENT 'Kode batch otomatis, e.g. BATCH-20260311-0001',
  `quantity_in` int NOT NULL COMMENT 'Jumlah stok saat masuk',
  `quantity_remaining` int NOT NULL COMMENT 'Sisa stok batch ini (FIFO)',
  `expired_date` date NOT NULL COMMENT 'Tanggal kadaluarsa batch ini',
  `days_until_expired` int DEFAULT NULL COMMENT 'Cache: hari sampai kadaluarsa (dihitung otomatis)',
  `expiry_alert_threshold` int DEFAULT '7' COMMENT 'Berapa hari sebelum expired mulai tampil alert',
  `purchase_price` decimal(15,2) DEFAULT '0.00',
  `description` varchar(255) DEFAULT NULL,
  `user_id` int DEFAULT NULL,
  `mutation_id` int DEFAULT NULL COMMENT 'Referensi ke stock_mutations.id',
  `status` enum('active','depleted','expired') DEFAULT 'active',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_product_expired` (`product_id`,`expired_date`),
  KEY `idx_product_status` (`product_id`,`status`),
  KEY `idx_expired_date` (`expired_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Tabel batch stok untuk sistem FIFO berdasarkan expired date';

-- Dumping data for table grosir_sembako.stock_batches: ~3 rows (approximately)
INSERT INTO `stock_batches` (`id`, `product_id`, `batch_code`, `quantity_in`, `quantity_remaining`, `expired_date`, `days_until_expired`, `expiry_alert_threshold`, `purchase_price`, `description`, `user_id`, `mutation_id`, `status`, `created_at`) VALUES
	(1, 6, 'BCH-20260319-0071', 20, 20, '2026-03-21', NULL, 7, 2000.00, NULL, NULL, NULL, 'active', '2026-03-19 11:10:34'),
	(2, 10, 'BCH-20260319-0073', 15, 0, '2026-04-03', NULL, 7, 2000.00, NULL, NULL, NULL, 'depleted', '2026-03-19 11:44:21'),
	(3, 10, 'BCH-20260319-0077', 20, 19, '2026-04-01', NULL, 7, 2000.00, NULL, NULL, NULL, 'active', '2026-03-19 11:59:56');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
