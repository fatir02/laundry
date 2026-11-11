-- MySQL dump 10.13  Distrib 8.0.30, for Win64 (x86_64)
--
-- Host: localhost    Database: laundry_db
-- ------------------------------------------------------
-- Server version	8.0.30

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `customers` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customers`
--

LOCK TABLES `customers` WRITE;
/*!40000 ALTER TABLE `customers` DISABLE KEYS */;
INSERT INTO `customers` VALUES (1,'Budi Santoso','081234567890','Jl. Melati No. 12, Kel. Sukamaju, RT 02/05','2026-09-14 03:04:54'),(2,'Siti Rahmawati','085712345678','Komplek Griya Indah Blok C3 No. 8','2026-09-14 03:04:54'),(3,'Rian Hidayat','089698765432','Kost Putra Andalan Kamar 104, Jl. Kartini','2026-09-14 03:04:54'),(4,'Dewi Lestari','082188889999','Jl. Diponegoro No. 45, Purwokerto','2026-09-14 03:04:54'),(5,'Mega Safitri','081999888777','Jl. Cendrawasih No. 88','2026-09-14 03:05:07'),(6,'fattir','08263123628','maelatri','2026-09-14 03:22:02'),(7,'Caca','0812345678910','jl mawar no  1','2026-09-14 03:46:55'),(8,'Pak Slamet','081399001122','Jl. MT Haryono','2026-09-14 17:34:44'),(9,'m','089514482750','padamara','2026-09-16 03:00:47'),(10,'PENTEST_XSS_<svg onload=alert(1)>','081234567899','Pentest Addr','2026-09-16 05:51:05'),(11,'fattir','08263123628','padamara','2026-09-16 14:49:25'),(12,'Ahmad Fauzi','081298765432','Karangsentul Padamara','2026-10-14 10:47:38'),(13,'fattir','02398238743','jnsdjnasd','2026-11-10 21:46:11'),(14,'fattir','23y233','dadda','2026-11-10 23:14:08');
/*!40000 ALTER TABLE `customers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `orders` (
  `id` int NOT NULL AUTO_INCREMENT,
  `invoice_code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_id` int NOT NULL,
  `service_id` int NOT NULL,
  `is_express` tinyint(1) DEFAULT '0',
  `weight` decimal(10,2) NOT NULL DEFAULT '1.00',
  `piece_count` int DEFAULT '0',
  `laundry_status` enum('Sedang Diproses','Siap Diambil','Siap Diantar','Selesai') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Sedang Diproses',
  `pickup_method` enum('Ambil Sendiri','Diantar Kurir') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Ambil Sendiri',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `estimated_finish_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_code` (`invoice_code`),
  KEY `fk_orders_customer` (`customer_id`),
  KEY `fk_orders_service` (`service_id`),
  CONSTRAINT `fk_orders_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_orders_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orders`
--

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
INSERT INTO `orders` VALUES (1,'LND07690260522016',1,1,0,3.50,0,'Selesai','Ambil Sendiri','Pakaian kantor tolong disetrika rapi, deterjen wangi lavender.','2026-09-13 15:04:54','2026-09-16 03:04:54'),(2,'LND082109260522017',2,2,1,2.00,0,'Siap Diantar','Diantar Kurir','Tolong hubungi via WA sebelum kurir jalan.','2026-09-13 07:04:54','2026-09-15 03:04:54'),(3,'LND091501260522018',3,3,0,4.20,0,'Siap Diambil','Ambil Sendiri','Kaos dan celana jeans.','2026-09-12 15:04:54','2026-09-15 03:04:54'),(4,'LND063308260522015',4,1,0,5.00,0,'Siap Diambil','Ambil Sendiri','Sudah diambil oleh pelanggan pada tanggal 13.','2026-09-11 03:04:54','2026-09-13 03:04:54'),(5,'LND46012609142547',5,2,1,4.50,0,'Siap Diantar','Diantar Kurir','Parfum ocean fresh','2026-09-14 03:05:07','2026-09-15 03:05:07'),(6,'LND98302609143912',6,1,0,5.00,0,'Siap Diambil','Ambil Sendiri','baju putih','2026-09-14 03:22:02','2026-09-17 03:22:02'),(7,'LND13262609146747',7,5,0,1.00,0,'Selesai','Diantar Kurir',NULL,'2026-09-14 03:46:55','2026-09-17 03:46:55'),(8,'KLND2609142568',8,1,0,5.00,18,'Siap Diambil','Ambil Sendiri','Pakaian kantor','2026-09-14 17:34:44','2026-09-17 17:34:44'),(9,'KLND2609164932',9,3,0,5.00,5,'Selesai','Ambil Sendiri',NULL,'2026-09-16 03:00:47','2026-09-18 03:00:47'),(11,'KLND2609161436',11,1,0,6.00,40,'Sedang Diproses','Diantar Kurir','bju putih pisah','2026-09-16 14:49:25','2026-09-19 14:49:25'),(13,'KLND2611109765',13,7,1,1.00,12,'Sedang Diproses','Ambil Sendiri','halo','2026-11-10 21:46:11','2026-11-11 14:46:11'),(14,'KLND2611104011',14,3,0,1.00,5,'Sedang Diproses','Ambil Sendiri','bju putih pisah','2026-11-10 23:14:08','2026-11-12 16:14:08');
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `services`
--

DROP TABLE IF EXISTS `services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `services` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price_per_unit` int NOT NULL,
  `price_per_kg` int DEFAULT '6000',
  `unit_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'kg',
  `estimated_days` int NOT NULL DEFAULT '3',
  `is_express` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `services`
--

LOCK TABLES `services` WRITE;
/*!40000 ALTER TABLE `services` DISABLE KEYS */;
INSERT INTO `services` VALUES (1,'CL Reguler 3 Hari',7000,7000,'kg',3,0),(2,'CL Kilat / Express 1 Hari',12000,12000,'kg',1,1),(3,'Cuci Kering Lipat 2 Hari',6000,6000,'kg',2,0),(4,'Setrika Saja 2 Hari',5000,5000,'kg',2,0),(5,'Bedcover / Selimut',25000,25000,'kg',3,0),(6,'Cuci Setrika Reguler (2-3 Hari)',6000,6000,'kg',3,0),(7,'Cuci Setrika Kilat / Express (1 Hari)',10000,10000,'kg',1,1),(8,'Cuci Kering Lipat (2 Hari)',5000,5000,'kg',2,0),(9,'Setrika Saja (1-2 Hari)',4000,4000,'kg',2,0),(10,'Cuci Bed Cover / Selimut',25000,25000,'pcs',3,0),(11,'Cuci Karpet',35000,35000,'pcs',4,0),(12,'Cuci Sepatu / Helm',20000,20000,'pasang',2,0),(13,'Cuci Jas / Satuan',30000,30000,'pcs',2,0),(14,'Cuci Setrika Super Express (Same Day / 6-8 Jam)',15000,15000,'kg',0,1);
/*!40000 ALTER TABLE `services` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transactions`
--

DROP TABLE IF EXISTS `transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transactions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_id` int NOT NULL,
  `invoice_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_amount` int NOT NULL DEFAULT '0',
  `payment_method` enum('Tunai','QRIS') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Tunai',
  `payment_status` enum('Belum Bayar','Sudah Bayar') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Belum Bayar',
  `paid_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_transactions_order` (`order_id`),
  UNIQUE KEY `uq_transactions_invoice` (`invoice_code`),
  KEY `idx_transactions_payment_status` (`payment_status`),
  KEY `idx_transactions_payment_method` (`payment_method`),
  CONSTRAINT `fk_transactions_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transactions`
--

LOCK TABLES `transactions` WRITE;
/*!40000 ALTER TABLE `transactions` DISABLE KEYS */;
INSERT INTO `transactions` VALUES (1,1,'LND07690260522016',24500,'Tunai','Belum Bayar',NULL,'2026-09-13 15:04:54','2026-11-10 21:59:38'),(2,2,'LND082109260522017',24000,'Tunai','Sudah Bayar','2026-09-13 07:04:54','2026-09-13 07:04:54','2026-11-10 21:59:38'),(3,3,'LND091501260522018',25200,'Tunai','Sudah Bayar','2026-09-12 15:04:54','2026-09-12 15:04:54','2026-11-10 21:59:38'),(4,4,'LND063308260522015',35000,'Tunai','Belum Bayar',NULL,'2026-09-11 03:04:54','2026-11-10 21:59:38'),(5,5,'LND46012609142547',54000,'Tunai','Belum Bayar',NULL,'2026-09-14 03:05:07','2026-11-10 21:59:38'),(6,6,'LND98302609143912',35000,'Tunai','Sudah Bayar','2026-09-14 03:22:02','2026-09-14 03:22:02','2026-11-10 21:59:38'),(7,7,'LND13262609146747',25000,'Tunai','Sudah Bayar','2026-09-14 03:46:55','2026-09-14 03:46:55','2026-11-10 21:59:38'),(8,8,'KLND2609142568',35000,'Tunai','Sudah Bayar','2026-09-14 17:34:44','2026-09-14 17:34:44','2026-11-10 21:59:38'),(9,9,'KLND2609164932',30000,'Tunai','Sudah Bayar','2026-09-16 03:00:47','2026-09-16 03:00:47','2026-11-10 21:59:38'),(10,11,'KLND2609161436',42000,'Tunai','Sudah Bayar','2026-09-16 14:49:25','2026-09-16 14:49:25','2026-11-10 21:59:38'),(11,13,'KLND2611109765',10000,'Tunai','Sudah Bayar','2026-11-10 16:13:06','2026-11-10 21:46:11','2026-11-10 23:13:06'),(12,14,'KLND2611104011',6000,'QRIS','Belum Bayar',NULL,'2026-11-10 23:14:08','2026-11-10 23:14:08');
/*!40000 ALTER TABLE `transactions` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-10 23:47:30
