-- ============================================================
-- KARTIKA LAUNDRY - Migrasi 3 tabel -> 4 tabel
-- Tabel: customers, services, orders, transactions
-- Jalankan sekali pada database laundry_db yang sudah ada.
-- ============================================================

USE `laundry_db`;

CREATE TABLE IF NOT EXISTS `transactions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_id` int NOT NULL,
  `invoice_code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_amount` int NOT NULL DEFAULT '0',
  `payment_method` enum('Tunai','Transfer Bank','QRIS','E-Wallet') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Tunai',
  `payment_status` enum('Belum Bayar','Sudah Bayar') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Belum Bayar',
  `paid_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_transactions_order` (`order_id`),
  UNIQUE KEY `uq_transactions_invoice` (`invoice_code`),
  KEY `idx_transactions_payment_status` (`payment_status`),
  KEY `idx_transactions_payment_method` (`payment_method`),
  CONSTRAINT `fk_transactions_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `transactions` (`order_id`, `invoice_code`, `total_amount`, `payment_method`, `payment_status`, `paid_at`, `created_at`)
SELECT
  o.`id`,
  o.`invoice_code`,
  o.`total_price`,
  'Tunai',
  CASE WHEN o.`payment_status` = 'Lunas' THEN 'Sudah Bayar' ELSE 'Belum Bayar' END,
  CASE WHEN o.`payment_status` = 'Lunas' THEN o.`created_at` ELSE NULL END,
  o.`created_at`
FROM `orders` o
WHERE NOT EXISTS (
  SELECT 1 FROM `transactions` t WHERE t.`order_id` = o.`id`
);

ALTER TABLE `orders`
  DROP COLUMN `payment_status`,
  DROP COLUMN `total_price`;
