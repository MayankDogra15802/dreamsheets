-- ============================================================================
-- DreamSheets E-Commerce Database Schema (MySQL 8.0+)
-- Character Set: utf8mb4 / Collation: utf8mb4_unicode_ci
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `dreamsheets`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `dreamsheets`;

-- 1. Suppliers Table
CREATE TABLE IF NOT EXISTS `suppliers` (
  `id` VARCHAR(36) NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `code` VARCHAR(50) NOT NULL UNIQUE,
  `contact_person` VARCHAR(100) NULL,
  `email` VARCHAR(150) NULL,
  `phone` VARCHAR(30) NULL,
  `address` TEXT NULL,
  `city` VARCHAR(80) NULL,
  `state` VARCHAR(80) NULL,
  `gst_number` VARCHAR(30) NULL,
  `payment_terms` VARCHAR(100) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `notes` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_supplier_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Supplier Products Table
CREATE TABLE IF NOT EXISTS `supplier_products` (
  `id` VARCHAR(36) NOT NULL,
  `supplier_id` VARCHAR(36) NOT NULL,
  `shopify_product_id` VARCHAR(100) NOT NULL,
  `shopify_variant_id` VARCHAR(100) NULL,
  `sku` VARCHAR(60) NOT NULL,
  `supplier_sku` VARCHAR(60) NULL,
  `fabric_type` VARCHAR(100) NULL,
  `cost_price` DECIMAL(12, 2) NOT NULL,
  `currency` VARCHAR(10) NOT NULL DEFAULT 'INR',
  `min_order_qty` INT NOT NULL DEFAULT 1,
  `lead_time_days` INT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_supplier_sku` (`supplier_id`, `sku`),
  INDEX `idx_sp_shopify_product` (`shopify_product_id`),
  INDEX `idx_sp_shopify_variant` (`shopify_variant_id`),
  CONSTRAINT `fk_sp_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Purchase Orders Table
CREATE TABLE IF NOT EXISTS `purchase_orders` (
  `id` VARCHAR(36) NOT NULL,
  `po_number` VARCHAR(50) NOT NULL UNIQUE,
  `supplier_id` VARCHAR(36) NOT NULL,
  `status` ENUM('DRAFT', 'ORDERED', 'PARTIALLY_RECEIVED', 'RECEIVED', 'CANCELLED') NOT NULL DEFAULT 'DRAFT',
  `order_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expected_date` DATETIME NULL,
  `received_date` DATETIME NULL,
  `total_amount` DECIMAL(12, 2) NOT NULL,
  `currency` VARCHAR(10) NOT NULL DEFAULT 'INR',
  `notes` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_po_supplier` (`supplier_id`),
  INDEX `idx_po_status` (`status`),
  CONSTRAINT `fk_po_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Purchase Order Items Table
CREATE TABLE IF NOT EXISTS `purchase_order_items` (
  `id` VARCHAR(36) NOT NULL,
  `purchase_order_id` VARCHAR(36) NOT NULL,
  `supplier_product_id` VARCHAR(36) NULL,
  `shopify_product_id` VARCHAR(100) NOT NULL,
  `shopify_variant_id` VARCHAR(100) NULL,
  `sku` VARCHAR(60) NOT NULL,
  `product_title` VARCHAR(255) NOT NULL,
  `quantity_ordered` INT NOT NULL,
  `quantity_received` INT NOT NULL DEFAULT 0,
  `unit_cost` DECIMAL(12, 2) NOT NULL,
  `total_cost` DECIMAL(12, 2) NOT NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_poi_po` (`purchase_order_id`),
  INDEX `idx_poi_sku` (`sku`),
  CONSTRAINT `fk_poi_po` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Stock Batches Table
CREATE TABLE IF NOT EXISTS `stock_batches` (
  `id` VARCHAR(36) NOT NULL,
  `batch_number` VARCHAR(50) NOT NULL UNIQUE,
  `purchase_order_id` VARCHAR(36) NULL,
  `shopify_product_id` VARCHAR(100) NOT NULL,
  `shopify_variant_id` VARCHAR(100) NULL,
  `sku` VARCHAR(60) NOT NULL,
  `quantity_initial` INT NOT NULL,
  `quantity_remaining` INT NOT NULL,
  `unit_cost` DECIMAL(12, 2) NOT NULL,
  `received_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `warehouse_location` VARCHAR(100) NULL,
  `notes` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_batch_sku` (`sku`),
  INDEX `idx_batch_shopify_variant` (`shopify_variant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Internal Expenses Table
CREATE TABLE IF NOT EXISTS `internal_expenses` (
  `id` VARCHAR(36) NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `category` ENUM('FABRIC_SOURCING', 'PACKAGING', 'SHIPPING', 'MARKETING', 'RENT_UTILITIES', 'SOFTWARE', 'SALARIES', 'OTHER') NOT NULL DEFAULT 'OTHER',
  `amount` DECIMAL(12, 2) NOT NULL,
  `currency` VARCHAR(10) NOT NULL DEFAULT 'INR',
  `expense_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `reference` VARCHAR(100) NULL,
  `notes` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_expense_category` (`category`),
  INDEX `idx_expense_date` (`expense_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Order Costs Table
CREATE TABLE IF NOT EXISTS `order_costs` (
  `id` VARCHAR(36) NOT NULL,
  `shopify_order_id` VARCHAR(100) NOT NULL UNIQUE,
  `shopify_order_number` VARCHAR(50) NOT NULL,
  `order_total` DECIMAL(12, 2) NOT NULL,
  `cogs_amount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `packaging_cost` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `shipping_cost` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `payment_gateway_fee` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `cod_handling_fee` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `estimated_profit` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `currency` VARCHAR(10) NOT NULL DEFAULT 'INR',
  `notes` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_oc_order_number` (`shopify_order_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Shipment Records Table (Shiprocket)
CREATE TABLE IF NOT EXISTS `shipment_records` (
  `id` VARCHAR(36) NOT NULL,
  `shopify_order_id` VARCHAR(100) NOT NULL UNIQUE,
  `shopify_order_number` VARCHAR(50) NOT NULL,
  `shopify_fulfillment_id` VARCHAR(100) NULL,
  `shiprocket_order_id` VARCHAR(100) NULL,
  `shiprocket_shipment_id` VARCHAR(100) NULL,
  `awb_code` VARCHAR(80) NULL,
  `courier_name` VARCHAR(120) NULL,
  `courier_company_id` INT NULL,
  `status` ENUM('PENDING', 'CREATED', 'AWB_ASSIGNED', 'PICKUP_SCHEDULED', 'IN_TRANSIT', 'OUT_FOR_DELIVERY', 'DELIVERED', 'CANCELLED', 'RTO_INITIATED', 'RTO_DELIVERED', 'FAILED') NOT NULL DEFAULT 'PENDING',
  `is_cod` TINYINT(1) NOT NULL DEFAULT 0,
  `cod_amount` DECIMAL(12, 2) NULL,
  `weight_kg` DECIMAL(6, 2) NULL,
  `label_url` TEXT NULL,
  `manifest_url` TEXT NULL,
  `tracking_url` TEXT NULL,
  `pickup_scheduled_at` DATETIME NULL,
  `shipped_at` DATETIME NULL,
  `delivered_at` DATETIME NULL,
  `destination_country` VARCHAR(10) NOT NULL DEFAULT 'IN',
  `error_message` TEXT NULL,
  `retry_count` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_ship_order_number` (`shopify_order_number`),
  INDEX `idx_ship_awb` (`awb_code`),
  INDEX `idx_ship_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Shipment Events Table
CREATE TABLE IF NOT EXISTS `shipment_events` (
  `id` VARCHAR(36) NOT NULL,
  `shipment_record_id` VARCHAR(36) NOT NULL,
  `status` VARCHAR(80) NOT NULL,
  `activity` TEXT NULL,
  `location` VARCHAR(120) NULL,
  `event_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `raw_payload` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_se_record` (`shipment_record_id`),
  CONSTRAINT `fk_se_shipment` FOREIGN KEY (`shipment_record_id`) REFERENCES `shipment_records` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Payment Reconciliations Table
CREATE TABLE IF NOT EXISTS `payment_reconciliations` (
  `id` VARCHAR(36) NOT NULL,
  `shopify_order_id` VARCHAR(100) NOT NULL UNIQUE,
  `shopify_order_number` VARCHAR(50) NOT NULL,
  `payment_method` VARCHAR(30) NOT NULL,
  `gateway_name` VARCHAR(80) NULL,
  `expected_amount` DECIMAL(12, 2) NOT NULL,
  `received_amount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `gateway_fee` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `settlement_ref` VARCHAR(100) NULL,
  `settled_at` DATETIME NULL,
  `status` ENUM('PENDING', 'MATCHED', 'DISCREPANCY', 'SETTLED') NOT NULL DEFAULT 'PENDING',
  `notes` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_pr_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Webhook Events Table
CREATE TABLE IF NOT EXISTS `webhook_events` (
  `id` VARCHAR(36) NOT NULL,
  `source` VARCHAR(30) NOT NULL,
  `topic` VARCHAR(100) NOT NULL,
  `external_id` VARCHAR(150) NOT NULL,
  `shopify_order_id` VARCHAR(100) NULL,
  `status` ENUM('RECEIVED', 'PROCESSING', 'PROCESSED', 'FAILED', 'SKIPPED_DUPLICATE') NOT NULL DEFAULT 'RECEIVED',
  `attempts` INT NOT NULL DEFAULT 0,
  `last_error` TEXT NULL,
  `payload` JSON NOT NULL,
  `processed_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_webhook_source_external` (`source`, `external_id`),
  INDEX `idx_we_topic` (`topic`),
  INDEX `idx_we_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Customer Wishlist Table
CREATE TABLE IF NOT EXISTS `customer_wishlists` (
  `id` VARCHAR(36) NOT NULL,
  `customer_email` VARCHAR(150) NOT NULL,
  `shopify_product_id` VARCHAR(100) NOT NULL,
  `product_handle` VARCHAR(150) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_wishlist_customer_product` (`customer_email`, `shopify_product_id`),
  INDEX `idx_wl_customer` (`customer_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Newsletter Subscribers Table
CREATE TABLE IF NOT EXISTS `newsletter_subscribers` (
  `id` VARCHAR(36) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `source` VARCHAR(50) NOT NULL DEFAULT 'website',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Admin Users Table
CREATE TABLE IF NOT EXISTS `admin_users` (
  `id` VARCHAR(36) NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` VARCHAR(30) NOT NULL DEFAULT 'staff',
  `totp_secret` VARCHAR(64) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. Customer Saved For Later Table
CREATE TABLE IF NOT EXISTS `customer_saved_for_later` (
  `id` VARCHAR(64) NOT NULL,
  `customer_email` VARCHAR(150) NULL,
  `session_id` VARCHAR(100) NULL,
  `variant_id` VARCHAR(100) NOT NULL,
  `product_id` VARCHAR(100) NULL,
  `handle` VARCHAR(150) NULL,
  `title` VARCHAR(255) NOT NULL,
  `variant_title` VARCHAR(100) NULL,
  `price` DECIMAL(12, 2) NOT NULL,
  `compare_at_price` DECIMAL(12, 2) NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `image_url` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_sfl_email` (`customer_email`),
  INDEX `idx_sfl_session` (`session_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. Customers Table (Google OAuth + Password Auth)
CREATE TABLE IF NOT EXISTS `customers` (
  `id` VARCHAR(64) NOT NULL,
  `first_name` VARCHAR(100) NOT NULL,
  `last_name` VARCHAR(100) NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `phone` VARCHAR(30) NOT NULL DEFAULT '',
  `google_sub` VARCHAR(150) NULL,
  `avatar_url` TEXT NULL,
  `auth_provider` VARCHAR(30) NOT NULL DEFAULT 'google',
  `password_hash` VARCHAR(255) NULL,
  `address` TEXT NULL,
  `city` VARCHAR(80) NULL,
  `state` VARCHAR(80) NULL,
  `pin` VARCHAR(20) NULL,
  `last_login_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_cust_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. Orders Table (In-House Prepaid Orders)
CREATE TABLE IF NOT EXISTS `orders` (
  `id` VARCHAR(64) NOT NULL,
  `order_number` VARCHAR(64) NOT NULL UNIQUE,
  `customer_name` VARCHAR(150) NOT NULL,
  `customer_email` VARCHAR(150) NOT NULL,
  `customer_phone` VARCHAR(30) NOT NULL,
  `address` TEXT NOT NULL,
  `apartment` VARCHAR(150) NULL,
  `city` VARCHAR(80) NOT NULL,
  `state` VARCHAR(80) NOT NULL,
  `pin` VARCHAR(20) NOT NULL,
  `country` VARCHAR(60) NOT NULL DEFAULT 'India',
  `shipping_method` VARCHAR(150) NOT NULL,
  `shipping_cost` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `payment_method` VARCHAR(100) NOT NULL,
  `payment_status` VARCHAR(30) NOT NULL DEFAULT 'PAID',
  `total_amount` DECIMAL(12, 2) NOT NULL,
  `delivery_estimate` VARCHAR(150) NULL,
  `status` VARCHAR(40) NOT NULL DEFAULT 'Confirmed',
  `items_json` LONGTEXT NOT NULL,
  `pricing_json` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `delivered_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_ord_email` (`customer_email`),
  INDEX `idx_ord_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 18. Dynamic Coupons Table
CREATE TABLE IF NOT EXISTS `coupons` (
  `id` VARCHAR(64) NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `code` VARCHAR(50) NOT NULL UNIQUE,
  `discount_type` VARCHAR(20) NOT NULL DEFAULT 'percent',
  `discount_value` DECIMAL(12, 2) NOT NULL,
  `min_order_amount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `max_discount` DECIMAL(12, 2) NULL,
  `start_date` DATETIME NULL,
  `expiry_date` DATETIME NULL,
  `usage_limit` INT NULL,
  `used_count` INT NOT NULL DEFAULT 0,
  `per_user_limit` INT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_cpn_code_status` (`code`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 19. Coupon Redemptions Table
CREATE TABLE IF NOT EXISTS `coupon_redemptions` (
  `id` VARCHAR(64) NOT NULL,
  `coupon_code` VARCHAR(50) NOT NULL,
  `customer_email` VARCHAR(150) NOT NULL,
  `customer_phone` VARCHAR(30) NULL,
  `order_id` VARCHAR(64) NOT NULL,
  `discount_amount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `redeemed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_cr_code_email` (`coupon_code`, `customer_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 20. Announcement Ribbons Table
CREATE TABLE IF NOT EXISTS `announcement_ribbons` (
  `id` VARCHAR(64) NOT NULL,
  `message` VARCHAR(255) NOT NULL,
  `coupon_code` VARCHAR(50) NULL DEFAULT '',
  `bg_color` VARCHAR(16) NOT NULL DEFAULT '#E6EEF4',
  `sort_order` INT NOT NULL DEFAULT 0,
  `status` VARCHAR(20) NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 21. Security & Rate Limiting Tables
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` VARCHAR(64) NOT NULL,
  `ip_address` VARCHAR(64) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `attempted_at` DATETIME NOT NULL,
  `success` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  INDEX `idx_la_ip_email` (`ip_address`, `email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `login_logs` (
  `id` VARCHAR(64) NOT NULL,
  `user_type` VARCHAR(40) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `ip_address` VARCHAR(64) NOT NULL,
  `user_agent` VARCHAR(255) NULL,
  `status` VARCHAR(30) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` VARCHAR(64) NOT NULL,
  `admin_email` VARCHAR(150) NOT NULL,
  `admin_role` VARCHAR(30) NOT NULL,
  `action` VARCHAR(80) NOT NULL,
  `target` VARCHAR(150) NULL,
  `details` TEXT NULL,
  `ip_address` VARCHAR(64) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` VARCHAR(64) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `token_hash` VARCHAR(128) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_pr_token` (`token_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `email_rate_limits` (
  `id` VARCHAR(64) NOT NULL,
  `email_type` VARCHAR(50) NOT NULL,
  `recipient_email` VARCHAR(150) NOT NULL,
  `ip_address` VARCHAR(64) NOT NULL,
  `sent_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_erl_type_email` (`email_type`, `recipient_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 22. Admin-Controlled Site Settings
CREATE TABLE IF NOT EXISTS `site_settings` (
  `setting_key` VARCHAR(80) NOT NULL,
  `setting_value` TEXT NOT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `site_settings` (`setting_key`, `setting_value`) VALUES
  ('platform_fee', '0'),
  ('free_shipping_threshold', '0'),
  ('standard_shipping_fee', '40'),
  ('faridabad_express_fee', '79'),
  ('promo_1_discount', 'Flat 30% Discount'),
  ('promo_2_discount', 'Flat 25% Discount');

-- 23. PIN-Code-Wise Shipping Zones
CREATE TABLE IF NOT EXISTS `shipping_zones` (
  `id` VARCHAR(64) NOT NULL,
  `zone_name` VARCHAR(120) NOT NULL,
  `pin_prefixes` TEXT NOT NULL,
  `standard_fee` DECIMAL(12, 2) NOT NULL DEFAULT 40.00,
  `express_fee` DECIMAL(12, 2) NOT NULL DEFAULT 99.00,
  `standard_eta` VARCHAR(180) NOT NULL DEFAULT '3–5 business days',
  `express_eta` VARCHAR(180) NOT NULL DEFAULT '1–2 business days',
  `priority` INT NOT NULL DEFAULT 100,
  `status` VARCHAR(20) NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_sz_priority_status` (`priority`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `shipping_zones`
  (`id`, `zone_name`, `pin_prefixes`, `standard_fee`, `express_fee`, `standard_eta`, `express_eta`, `priority`, `status`)
VALUES
  ('zone-faridabad', 'Faridabad Local Hub', '121', 40.00, 79.00, 'Tomorrow, between 10 AM – 6 PM (Direct Doorstep Delivery)', 'Today, within 2–4 hours (Direct Doorstep Delivery)', 10, 'active'),
  ('zone-ncr', 'Delhi NCR', '110,122,201', 40.00, 89.00, '1–2 business days', 'Next business day', 20, 'active'),
  ('zone-rest', 'Rest of India', '*', 40.00, 99.00, '3–5 business days', '1–2 business days', 999, 'active');

INSERT IGNORE INTO `coupons`
  (`id`, `name`, `code`, `discount_type`, `discount_value`, `min_order_amount`, `max_discount`, `per_user_limit`, `status`)
VALUES
  ('cpn-sleepwell', 'Sleepwell Special Discount', 'SLEEPWELL', 'flat', 79.00, 499.00, NULL, NULL, 'active'),
  ('cpn-dream30', 'Festival Bedding Offer', 'DREAM30', 'percent', 30.00, 999.00, 1000.00, NULL, 'active'),
  ('cpn-dream25', 'Seasonal Collection Offer', 'DREAM25', 'percent', 25.00, 799.00, 750.00, NULL, 'active'),
  ('cpn-flat100', 'Flat ₹100 Off', 'FLAT100', 'flat', 100.00, 999.00, NULL, NULL, 'active'),
  ('cpn-welcome10', 'New Customer Welcome', 'WELCOME10', 'percent', 10.00, 499.00, 500.00, 1, 'active');

INSERT IGNORE INTO `announcement_ribbons`
  (`id`, `message`, `coupon_code`, `bg_color`, `sort_order`, `status`)
VALUES
  ('rib-1', 'Get 10% off on your first order', 'WELCOME10', '#E6EEF4', 1, 'active'),
  ('rib-2', 'Get 30% off on orders above ₹999', 'DREAM30', '#E6EEF4', 2, 'active'),
  ('rib-3', 'Flat ₹100 off on luxury cotton bedsheets', 'FLAT100', '#E6EEF4', 3, 'active'),
  ('rib-4', 'Free Doorstep Delivery in Faridabad on orders above ₹999.', '', '#E6EEF4', 4, 'inactive');

-- 24. Dynamic Products Catalog & Customer Reviews
CREATE TABLE IF NOT EXISTS `products` (
  `id` VARCHAR(64) NOT NULL,
  `handle` VARCHAR(160) NOT NULL UNIQUE,
  `title` VARCHAR(255) NOT NULL,
  `category` VARCHAR(100) NOT NULL,
  `category_slug` VARCHAR(100) NOT NULL,
  `group_key` VARCHAR(120) NULL DEFAULT '',
  `fabric` VARCHAR(100) NOT NULL DEFAULT '100% Cotton',
  `size` VARCHAR(120) NOT NULL DEFAULT 'Double',
  `pattern` VARCHAR(100) NOT NULL DEFAULT 'Printed',
  `sub_type` VARCHAR(100) NOT NULL DEFAULT 'Flat',
  `colour` VARCHAR(60) NOT NULL DEFAULT 'Cream',
  `occasion` VARCHAR(80) NULL DEFAULT '',
  `purpose` VARCHAR(80) NULL DEFAULT '',
  `closure_type` VARCHAR(60) NULL DEFAULT '',
  `weight` VARCHAR(40) NULL DEFAULT '0.80 kg',
  `thread_count` VARCHAR(40) NULL DEFAULT '144 TC',
  `pack_contains` VARCHAR(255) NULL DEFAULT '1 Double Bedsheet with 2 Pillow Covers',
  `dimensions` VARCHAR(255) NULL DEFAULT 'Bedsheet: 2.54m x 2.24m | Pillow Covers: 69cm x 46cm',
  `wash_care` TEXT NULL,
  `manufacturing_details` TEXT NULL,
  `description` TEXT NULL,
  `price` DECIMAL(12, 2) NOT NULL,
  `compare_at_price` DECIMAL(12, 2) NULL,
  `image_url` TEXT NOT NULL,
  `color_variants_json` TEXT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_prod_cat_status` (`category_slug`, `status`),
  INDEX `idx_prod_group` (`group_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `category_pages` (
  `slug` VARCHAR(100) NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `parent_group` VARCHAR(80) NOT NULL DEFAULT 'Bedsheets',
  `description` TEXT NOT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_reviews` (
  `id` VARCHAR(64) NOT NULL,
  `product_id` VARCHAR(64) NOT NULL,
  `reviewer_name` VARCHAR(120) NOT NULL,
  `rating` INT NOT NULL DEFAULT 5,
  `review_title` VARCHAR(180) NOT NULL,
  `review_text` TEXT NOT NULL,
  `review_date` VARCHAR(40) NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_pr_prod_status` (`product_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
