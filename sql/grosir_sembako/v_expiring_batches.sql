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

-- Dumping structure for view grosir_sembako.v_expiring_batches
-- Removing temporary table and create final VIEW structure
DROP TABLE IF EXISTS `v_expiring_batches`;
CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `v_expiring_batches` AS select `sb`.`id` AS `id`,`sb`.`product_id` AS `product_id`,`p`.`name` AS `product_name`,`p`.`barcode` AS `barcode`,`p`.`category` AS `category`,`sb`.`batch_code` AS `batch_code`,`sb`.`quantity_in` AS `quantity_in`,`sb`.`quantity_remaining` AS `quantity_remaining`,`sb`.`expired_date` AS `expired_date`,(to_days(`sb`.`expired_date`) - to_days(curdate())) AS `days_until_expired`,`sb`.`expiry_alert_threshold` AS `expiry_alert_threshold`,`sb`.`purchase_price` AS `purchase_price`,`sb`.`description` AS `description`,`sb`.`status` AS `status`,`sb`.`created_at` AS `created_at`,(case when ((to_days(`sb`.`expired_date`) - to_days(curdate())) < 0) then 'expired' when ((to_days(`sb`.`expired_date`) - to_days(curdate())) = 0) then 'expires_today' when ((to_days(`sb`.`expired_date`) - to_days(curdate())) <= `sb`.`expiry_alert_threshold`) then 'expiring_soon' else 'ok' end) AS `expiry_status` from (`stock_batches` `sb` join `products` `p` on((`sb`.`product_id` = `p`.`id`))) where ((`sb`.`status` = 'active') and (`sb`.`quantity_remaining` > 0)) order by `sb`.`expired_date`,`sb`.`id`;

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
