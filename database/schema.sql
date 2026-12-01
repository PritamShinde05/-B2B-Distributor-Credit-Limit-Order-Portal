-- Multi-Tier B2B Distributor & Credit-Limit Order Portal
-- MySQL 8.0 Schema (InnoDB, utf8mb4, DECIMAL(12,2) for all monetary columns)

CREATE DATABASE IF NOT EXISTS `distributor_portal_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `distributor_portal_db`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `login_attempts`;
DROP TABLE IF EXISTS `credit_limit_logs`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `order_status_history`;
DROP TABLE IF EXISTS `invoices`;
DROP TABLE IF EXISTS `payment_ledgers`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `tier_pricing`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `retailers`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Users (4 internal roles: admin, sales_rep, credit_manager, warehouse)
CREATE TABLE `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'sales_rep', 'credit_manager', 'warehouse') NOT NULL,
  `status` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1=Active, 0=Inactive',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_users_email` (`email`),
  KEY `idx_users_role_status` (`role`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Retailers (B2B shop accounts managed by sales reps; no retailer login in v1)
CREATE TABLE `retailers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `shop_name` VARCHAR(180) NOT NULL,
  `gst_number` CHAR(15) NOT NULL,
  `tier` ENUM('gold', 'silver', 'bronze') NOT NULL DEFAULT 'bronze',
  `credit_limit` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `current_exposure` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `assigned_sales_rep_id` BIGINT UNSIGNED NOT NULL,
  `address` VARCHAR(255) NOT NULL,
  `state` VARCHAR(80) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_retailers_gst` (`gst_number`),
  KEY `idx_retailers_rep` (`assigned_sales_rep_id`),
  KEY `idx_retailers_tier` (`tier`),
  CONSTRAINT `fk_retailers_rep` FOREIGN KEY (`assigned_sales_rep_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Products
CREATE TABLE `products` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sku` VARCHAR(64) NOT NULL,
  `name` VARCHAR(180) NOT NULL,
  `base_price` DECIMAL(12,2) NOT NULL,
  `tax_rate_pct` DECIMAL(5,2) NOT NULL COMMENT 'GST %: 5.00, 12.00, 18.00, 28.00',
  `stock_qty` INT UNSIGNED NOT NULL DEFAULT 0,
  `hsn_code` VARCHAR(16) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_products_sku` (`sku`),
  KEY `idx_products_name` (`name`),
  KEY `idx_products_stock` (`stock_qty`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tier Pricing & Quantity Slabs
CREATE TABLE `tier_pricing` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `tier` ENUM('gold', 'silver', 'bronze') NOT NULL,
  `discounted_price` DECIMAL(12,2) NOT NULL,
  `min_qty` INT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_product_tier_qty` (`product_id`, `tier`, `min_qty`),
  CONSTRAINT `fk_tier_pricing_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Orders
CREATE TABLE `orders` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_number` VARCHAR(40) NOT NULL,
  `retailer_id` BIGINT UNSIGNED NOT NULL,
  `sales_rep_id` BIGINT UNSIGNED NOT NULL,
  `subtotal` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `tax_total` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `grand_total` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `paid_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('DRAFT', 'CONFIRMED', 'CREDIT_HOLD', 'REJECTED', 'DISPATCHED', 'DELIVERED/INVOICED', 'PAID', 'CANCELLED') NOT NULL DEFAULT 'DRAFT',
  `override_approved_by` BIGINT UNSIGNED NULL,
  `override_reason` VARCHAR(500) NULL,
  `override_approved_at` DATETIME NULL,
  `hold_reason` VARCHAR(500) NULL,
  `reject_reason` VARCHAR(500) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_orders_number` (`order_number`),
  KEY `idx_orders_retailer_status` (`retailer_id`, `status`),
  KEY `idx_orders_status_created` (`status`, `created_at`),
  KEY `idx_orders_rep_created` (`sales_rep_id`, `created_at`),
  KEY `idx_orders_override_by` (`override_approved_by`),
  CONSTRAINT `fk_orders_retailer` FOREIGN KEY (`retailer_id`) REFERENCES `retailers` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_orders_rep` FOREIGN KEY (`sales_rep_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_orders_override_user` FOREIGN KEY (`override_approved_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Order Line Items
CREATE TABLE `order_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `qty` INT UNSIGNED NOT NULL,
  `applied_unit_price` DECIMAL(12,2) NOT NULL,
  `tax_rate_pct` DECIMAL(5,2) NOT NULL,
  `line_taxable` DECIMAL(12,2) NOT NULL,
  `line_tax` DECIMAL(12,2) NOT NULL,
  `line_total` DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_order_items_order` (`order_id`),
  KEY `idx_order_items_product` (`product_id`),
  CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Payment Ledgers (Immutable DEBIT / CREDIT statement entries)
CREATE TABLE `payment_ledgers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `retailer_id` BIGINT UNSIGNED NOT NULL,
  `order_id` BIGINT UNSIGNED NULL,
  `transaction_type` ENUM('DEBIT', 'CREDIT') NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `payment_mode` VARCHAR(32) NULL,
  `reference_no` VARCHAR(100) NULL,
  `notes` VARCHAR(255) NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ledgers_retailer_created` (`retailer_id`, `created_at`),
  KEY `idx_ledgers_order` (`order_id`),
  CONSTRAINT `fk_ledgers_retailer` FOREIGN KEY (`retailer_id`) REFERENCES `retailers` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_ledgers_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_ledgers_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. GST Invoices
CREATE TABLE `invoices` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_number` VARCHAR(50) NOT NULL,
  `financial_year` VARCHAR(15) NOT NULL,
  `seq_no` INT UNSIGNED NOT NULL,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `invoice_date` DATE NOT NULL,
  `taxable_total` DECIMAL(12,2) NOT NULL,
  `cgst` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `sgst` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `igst` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `grand_total` DECIMAL(12,2) NOT NULL,
  `pdf_path` VARCHAR(255) NOT NULL,
  `generated_by` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_invoices_number` (`invoice_number`),
  UNIQUE KEY `uniq_invoices_order` (`order_id`),
  UNIQUE KEY `uniq_invoices_fy_seq` (`financial_year`, `seq_no`),
  CONSTRAINT `fk_invoices_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_invoices_user` FOREIGN KEY (`generated_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Order Status History
CREATE TABLE `order_status_history` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `old_status` VARCHAR(32) NULL,
  `new_status` VARCHAR(32) NOT NULL,
  `changed_by` BIGINT UNSIGNED NOT NULL,
  `note` VARCHAR(500) NULL,
  `changed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_osh_order_time` (`order_id`, `changed_at`),
  CONSTRAINT `fk_osh_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_osh_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Notifications
CREATE TABLE `notifications` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `message` VARCHAR(500) NOT NULL,
  `link` VARCHAR(255) NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user_read` (`user_id`, `is_read`, `created_at`),
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Credit Limit Change Logs
CREATE TABLE `credit_limit_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `retailer_id` BIGINT UNSIGNED NOT NULL,
  `old_limit` DECIMAL(12,2) NOT NULL,
  `new_limit` DECIMAL(12,2) NOT NULL,
  `changed_by` BIGINT UNSIGNED NOT NULL,
  `reason` VARCHAR(255) NULL,
  `changed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cll_retailer_time` (`retailer_id`, `changed_at`),
  CONSTRAINT `fk_cll_retailer` FOREIGN KEY (`retailer_id`) REFERENCES `retailers` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_cll_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Login Rate Limiting (5 failed attempts per 15 minutes)
CREATE TABLE `login_attempts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(190) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `attempted_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_la_email_ip_time` (`email`, `ip_address`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
