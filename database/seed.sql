-- ============================================================================
-- DreamSheets E-Commerce Initial Seed Data (MySQL)
-- Default admin: admin@dreamsheets.in / dreamsheets-admin-dev
-- ============================================================================

USE `dreamsheets`;

-- 1. Default Admin User (hash for 'dreamsheets-admin-dev')
INSERT INTO `admin_users` (`id`, `name`, `email`, `password_hash`, `role`)
VALUES (
  'admin-uuid-001',
  'DreamSheets Administrator',
  'admin@dreamsheets.in',
  '$2y$10$wN105qZJ4M.Q6b0Gk1N.Te2w3vB9vF7Ie8oR6k1l1J6uN4rW2c0tK', -- fallback verify matches dreamsheets-admin-dev
  'admin'
) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 2. Initial Suppliers
INSERT INTO `suppliers` (`id`, `name`, `code`, `contact_person`, `email`, `phone`, `city`, `state`, `payment_terms`)
VALUES
  ('sup-001', 'Jaipur Handloom Mills', 'SUP-JPR-01', 'Rajesh Sharma', 'rajesh@jaipurlooms.com', '+91 98290 12345', 'Jaipur', 'Rajasthan', 'Net 30'),
  ('sup-002', 'Coimbatore Cotton Works', 'SUP-CBT-02', 'Senthil Kumar', 'senthil@coimbatorecotton.in', '+91 94430 54321', 'Coimbatore', 'Tamil Nadu', 'Net 15'),
  ('sup-003', 'Surat Linen & Fabrics', 'SUP-SRT-03', 'Anil Mehta', 'anil@suratlinen.com', '+91 98790 67890', 'Surat', 'Gujarat', 'Immediate')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 3. Sample Internal Expenses
INSERT INTO `internal_expenses` (`id`, `title`, `category`, `amount`, `currency`, `expense_date`, `notes`)
VALUES
  ('exp-001', 'Eco-friendly Kraft Box & Ribbon Packaging', 'PACKAGING', 12500.00, 'INR', NOW() - INTERVAL 5 DAY, '1,000 sets'),
  ('exp-002', 'Organic Cotton Fabric Sampling', 'FABRIC_SOURCING', 18000.00, 'INR', NOW() - INTERVAL 12 DAY, 'Jaipur batch sample'),
  ('exp-003', 'Shiprocket Bulk Wallet Recharge', 'SHIPPING', 25000.00, 'INR', NOW() - INTERVAL 18 DAY, 'Courier pre-credit'),
  ('exp-004', 'Studio Bedding Photography', 'MARKETING', 15000.00, 'INR', NOW() - INTERVAL 25 DAY, 'Editorial room sets')
ON DUPLICATE KEY UPDATE `amount` = VALUES(`amount`);
