<?php
/**
 * DreamSheets - Database Initializer & Migrations (SQLite & MySQL compatible)
 * Creates the local relational database with full schema and seed data.
 */

$dbDir = __DIR__;
$dbFile = $dbDir . '/dreamsheets.sqlite';

echo "Initializing DreamSheets Database at: {$dbFile}\n";

try {
    $pdo = new PDO("sqlite:" . $dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    echo "Connected to SQLite database engine successfully.\n";

    // 1. Admin Users Table (supports Owner, Admin, Staff + optional 2FA TOTP)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS admin_users (
            id TEXT PRIMARY KEY,
            name TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            role TEXT NOT NULL DEFAULT 'staff',
            totp_secret TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");
    try { $pdo->exec("ALTER TABLE admin_users ADD COLUMN totp_secret TEXT"); } catch (\Throwable $e) {}

    // 2. Suppliers Table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS suppliers (
            id TEXT PRIMARY KEY,
            name TEXT NOT NULL,
            code TEXT NOT NULL UNIQUE,
            contact_person TEXT,
            email TEXT,
            phone TEXT,
            address TEXT,
            city TEXT,
            state TEXT,
            gst_number TEXT,
            payment_terms TEXT,
            is_active INTEGER NOT NULL DEFAULT 1,
            notes TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");

    // 3. Supplier Products Table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS supplier_products (
            id TEXT PRIMARY KEY,
            supplier_id TEXT NOT NULL,
            shopify_product_id TEXT NOT NULL,
            shopify_variant_id TEXT,
            sku TEXT NOT NULL,
            supplier_sku TEXT,
            fabric_type TEXT,
            cost_price REAL NOT NULL,
            currency TEXT NOT NULL DEFAULT 'INR',
            min_order_qty INTEGER NOT NULL DEFAULT 1,
            lead_time_days INTEGER,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (supplier_id) REFERENCES suppliers (id) ON DELETE CASCADE
        );
    ");

    // 4. Purchase Orders Table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS purchase_orders (
            id TEXT PRIMARY KEY,
            po_number TEXT NOT NULL UNIQUE,
            supplier_id TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT 'DRAFT',
            order_date DATETIME DEFAULT CURRENT_TIMESTAMP,
            expected_date DATETIME,
            received_date DATETIME,
            total_amount REAL NOT NULL,
            currency TEXT NOT NULL DEFAULT 'INR',
            notes TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (supplier_id) REFERENCES suppliers (id)
        );
    ");

    // 5. Purchase Order Items Table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS purchase_order_items (
            id TEXT PRIMARY KEY,
            purchase_order_id TEXT NOT NULL,
            supplier_product_id TEXT,
            shopify_product_id TEXT NOT NULL,
            shopify_variant_id TEXT,
            sku TEXT NOT NULL,
            product_title TEXT NOT NULL,
            quantity_ordered INTEGER NOT NULL,
            quantity_received INTEGER NOT NULL DEFAULT 0,
            unit_cost REAL NOT NULL,
            total_cost REAL NOT NULL,
            FOREIGN KEY (purchase_order_id) REFERENCES purchase_orders (id) ON DELETE CASCADE
        );
    ");

    // 6. Internal Expenses Table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS internal_expenses (
            id TEXT PRIMARY KEY,
            title TEXT NOT NULL,
            category TEXT NOT NULL DEFAULT 'OTHER',
            amount REAL NOT NULL,
            currency TEXT NOT NULL DEFAULT 'INR',
            expense_date DATETIME DEFAULT CURRENT_TIMESTAMP,
            reference TEXT,
            notes TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");

    // 7. Customers Table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS customers (
            id TEXT PRIMARY KEY,
            first_name TEXT NOT NULL,
            last_name TEXT,
            email TEXT NOT NULL UNIQUE,
            phone TEXT NOT NULL,
            address TEXT,
            city TEXT,
            state TEXT,
            pin TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");

    // 8. Orders Table (Custom In-House Orders)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS orders (
            id TEXT PRIMARY KEY,
            order_number TEXT NOT NULL UNIQUE,
            customer_name TEXT NOT NULL,
            customer_email TEXT NOT NULL,
            customer_phone TEXT NOT NULL,
            address TEXT NOT NULL,
            apartment TEXT,
            city TEXT NOT NULL,
            state TEXT NOT NULL,
            pin TEXT NOT NULL,
            country TEXT NOT NULL DEFAULT 'India',
            shipping_method TEXT NOT NULL,
            shipping_cost REAL NOT NULL DEFAULT 0,
            payment_method TEXT NOT NULL,
            payment_status TEXT NOT NULL DEFAULT 'PENDING',
            total_amount REAL NOT NULL,
            delivery_estimate TEXT,
            status TEXT NOT NULL DEFAULT 'Confirmed',
            items_json TEXT NOT NULL,
            pricing_json TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            delivered_at DATETIME
        );
    ");

    // 9. Order Costs Table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS order_costs (
            id TEXT PRIMARY KEY,
            shopify_order_id TEXT NOT NULL UNIQUE,
            shopify_order_number TEXT NOT NULL,
            order_total REAL NOT NULL,
            cogs_amount REAL NOT NULL DEFAULT 0.00,
            packaging_cost REAL NOT NULL DEFAULT 0.00,
            shipping_cost REAL NOT NULL DEFAULT 0.00,
            payment_gateway_fee REAL NOT NULL DEFAULT 0.00,
            cod_handling_fee REAL NOT NULL DEFAULT 0.00,
            estimated_profit REAL NOT NULL DEFAULT 0.00,
            currency TEXT NOT NULL DEFAULT 'INR',
            notes TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");

    // 10. Shipment Records Table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS shipment_records (
            id TEXT PRIMARY KEY,
            shopify_order_id TEXT NOT NULL UNIQUE,
            shopify_order_number TEXT NOT NULL,
            shopify_fulfillment_id TEXT,
            shiprocket_order_id TEXT,
            shiprocket_shipment_id TEXT,
            awb_code TEXT,
            courier_name TEXT,
            status TEXT NOT NULL DEFAULT 'PENDING',
            is_cod INTEGER NOT NULL DEFAULT 0,
            cod_amount REAL,
            weight_kg REAL,
            tracking_url TEXT,
            delivered_at DATETIME,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");

    // 11. Customer Wishlists Table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS customer_wishlists (
            id TEXT PRIMARY KEY,
            customer_email TEXT NOT NULL,
            shopify_product_id TEXT NOT NULL,
            product_handle TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE (customer_email, shopify_product_id)
        );
    ");

    // 12. Upgrade customers table for Google OAuth + Password Auth
    try { $pdo->exec("ALTER TABLE customers ADD COLUMN google_sub TEXT"); } catch (\Throwable $e) {}
    try { $pdo->exec("ALTER TABLE customers ADD COLUMN avatar_url TEXT"); } catch (\Throwable $e) {}
    try { $pdo->exec("ALTER TABLE customers ADD COLUMN auth_provider TEXT DEFAULT 'google'"); } catch (\Throwable $e) {}
    try { $pdo->exec("ALTER TABLE customers ADD COLUMN password_hash TEXT"); } catch (\Throwable $e) {}
    try { $pdo->exec("ALTER TABLE customers ADD COLUMN last_login_at DATETIME"); } catch (\Throwable $e) {}
    try { $pdo->exec("ALTER TABLE customers ADD COLUMN phone TEXT DEFAULT ''"); } catch (\Throwable $e) {}

    // 13. Login Attempts (Brute-Force Rate Limiting)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS login_attempts (
            id TEXT PRIMARY KEY,
            ip_address TEXT NOT NULL,
            email TEXT NOT NULL,
            attempted_at DATETIME NOT NULL,
            success INTEGER NOT NULL DEFAULT 0
        );
    ");

    // 14. Login Activity Logs
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS login_logs (
            id TEXT PRIMARY KEY,
            user_type TEXT NOT NULL,
            email TEXT NOT NULL,
            ip_address TEXT NOT NULL,
            user_agent TEXT,
            status TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");

    // 15. Admin Audit Logs
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS audit_logs (
            id TEXT PRIMARY KEY,
            admin_email TEXT NOT NULL,
            admin_role TEXT NOT NULL,
            action TEXT NOT NULL,
            target TEXT,
            details TEXT,
            ip_address TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");

    // 16. Password Resets (Single-use Expiring Tokens)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS password_resets (
            id TEXT PRIMARY KEY,
            email TEXT NOT NULL,
            token_hash TEXT NOT NULL,
            expires_at DATETIME NOT NULL,
            used INTEGER NOT NULL DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");

    // 17. Newsletter Subscribers
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS newsletter_subscribers (
            id TEXT PRIMARY KEY,
            email TEXT NOT NULL UNIQUE,
            source TEXT DEFAULT 'website',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");

    // 18. Email Rate Limits (Max 3 forgot_password & 3 order_confirmation per recipient/IP)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS email_rate_limits (
            id TEXT PRIMARY KEY,
            email_type TEXT NOT NULL,
            recipient_email TEXT NOT NULL,
            ip_address TEXT NOT NULL,
            sent_at DATETIME NOT NULL
        );
    ");

    // 19. Coupon Redemptions (Prevents multi-use abuse on single-use coupons like WELCOME10)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS coupon_redemptions (
            id TEXT PRIMARY KEY,
            coupon_code TEXT NOT NULL,
            customer_email TEXT NOT NULL,
            customer_phone TEXT,
            order_id TEXT NOT NULL,
            discount_amount REAL NOT NULL DEFAULT 0,
            redeemed_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");

    // 20. Dynamic Coupons Table (Admin-managed Promotion Engine)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS coupons (
            id TEXT PRIMARY KEY,
            name TEXT NOT NULL,
            code TEXT NOT NULL UNIQUE,
            discount_type TEXT NOT NULL DEFAULT 'percent',
            discount_value REAL NOT NULL,
            min_order_amount REAL NOT NULL DEFAULT 0,
            max_discount REAL DEFAULT NULL,
            start_date DATETIME DEFAULT NULL,
            expiry_date DATETIME DEFAULT NULL,
            usage_limit INTEGER DEFAULT NULL,
            used_count INTEGER NOT NULL DEFAULT 0,
            per_user_limit INTEGER DEFAULT NULL,
            status TEXT NOT NULL DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");

    // 21. Dynamic Announcement Ribbon Slides & Settings
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS announcement_ribbons (
            id TEXT PRIMARY KEY,
            message TEXT NOT NULL,
            coupon_code TEXT DEFAULT '',
            bg_color TEXT NOT NULL DEFAULT '#E6EEF4',
            sort_order INTEGER NOT NULL DEFAULT 0,
            status TEXT NOT NULL DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");

    // 22. Admin-Controlled Site Settings (Shipping fees, platform fee, promo texts)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS site_settings (
            setting_key TEXT PRIMARY KEY,
            setting_value TEXT NOT NULL,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");

    $seedSettings = [
        ['platform_fee', '0'],
        ['free_shipping_threshold', '0'],
        ['standard_shipping_fee', '40'],
        ['faridabad_express_fee', '79'],
        ['promo_1_discount', 'Flat 30% Discount'],
        ['promo_2_discount', 'Flat 25% Discount'],
    ];
    $stmtSet = $pdo->prepare("INSERT OR IGNORE INTO site_settings (setting_key, setting_value) VALUES (?, ?)");
    foreach ($seedSettings as $ss) {
        $stmtSet->execute($ss);
    }
    // Remove default platform fee so only delivery is charged
    $pdo->exec("UPDATE site_settings SET setting_value = '0' WHERE setting_key = 'platform_fee'");
    $pdo->exec("UPDATE site_settings SET setting_value = '0' WHERE setting_key = 'free_shipping_threshold' AND setting_value = '2500'");

    // Ensure default rib-4 free shipping banner is inactive unless admin activates it
    $pdo->exec("UPDATE announcement_ribbons SET status = 'inactive' WHERE id = 'rib-4'");

    // 23. PIN-Code-Wise Shipping Zones Table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS shipping_zones (
            id TEXT PRIMARY KEY,
            zone_name TEXT NOT NULL,
            pin_prefixes TEXT NOT NULL,
            standard_fee REAL NOT NULL DEFAULT 40.00,
            express_fee REAL NOT NULL DEFAULT 99.00,
            standard_eta TEXT NOT NULL DEFAULT '3–5 business days',
            express_eta TEXT NOT NULL DEFAULT '1–2 business days',
            priority INTEGER NOT NULL DEFAULT 100,
            status TEXT NOT NULL DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");

    $seedZones = [
        ['zone-faridabad', 'Faridabad Local Hub', '121', 40.00, 79.00, 'Tomorrow, between 10 AM – 6 PM (Direct Doorstep Delivery)', 'Today, within 2–4 hours (Direct Doorstep Delivery)', 10, 'active'],
        ['zone-ncr', 'Delhi NCR', '110,122,201', 40.00, 89.00, '1–2 business days', 'Next business day', 20, 'active'],
        ['zone-rest', 'Rest of India', '*', 40.00, 99.00, '3–5 business days', '1–2 business days', 999, 'active'],
    ];
    $stmtZone = $pdo->prepare("
        INSERT OR IGNORE INTO shipping_zones
        (id, zone_name, pin_prefixes, standard_fee, express_fee, standard_eta, express_eta, priority, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    foreach ($seedZones as $sz) {
        $stmtZone->execute($sz);
    }

    // 24. Dynamic Products Catalog & Customer Reviews Tables
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS products (
            id TEXT PRIMARY KEY,
            handle TEXT NOT NULL UNIQUE,
            title TEXT NOT NULL,
            category TEXT NOT NULL,
            category_slug TEXT NOT NULL,
            group_key TEXT DEFAULT '',
            fabric TEXT NOT NULL DEFAULT '100% Cotton',
            size TEXT NOT NULL DEFAULT 'Double',
            pattern TEXT NOT NULL DEFAULT 'Printed',
            sub_type TEXT NOT NULL DEFAULT 'Flat',
            colour TEXT NOT NULL DEFAULT 'Cream',
            occasion TEXT DEFAULT '',
            purpose TEXT DEFAULT '',
            closure_type TEXT DEFAULT '',
            weight TEXT DEFAULT '0.80 kg',
            thread_count TEXT DEFAULT '144 TC',
            pack_contains TEXT DEFAULT '1 Double Bedsheet with 2 Pillow Covers',
            dimensions TEXT DEFAULT 'Bedsheet: 2.54m x 2.24m | Pillow Covers: 69cm x 46cm',
            wash_care TEXT DEFAULT 'Machine wash cold on gentle cycle with mild detergent. Do not bleach.',
            manufacturing_details TEXT DEFAULT 'Manufactured & Packed by DreamSheets Home Furnishings, Faridabad, Haryana 121010, India.',
            description TEXT,
            price REAL NOT NULL,
            compare_at_price REAL DEFAULT NULL,
            image_url TEXT NOT NULL,
            color_variants_json TEXT DEFAULT '',
            status TEXT NOT NULL DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");
    try { $pdo->exec("ALTER TABLE products ADD COLUMN group_key TEXT DEFAULT ''"); } catch (\Throwable $e) {}
    try { $pdo->exec("ALTER TABLE products ADD COLUMN color_variants_json TEXT DEFAULT ''"); } catch (\Throwable $e) {}

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS category_pages (
            slug TEXT PRIMARY KEY,
            name TEXT NOT NULL,
            parent_group TEXT NOT NULL DEFAULT 'Bedsheets',
            description TEXT NOT NULL DEFAULT '',
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS product_reviews (
            id TEXT PRIMARY KEY,
            product_id TEXT NOT NULL,
            reviewer_name TEXT NOT NULL,
            rating INTEGER NOT NULL DEFAULT 5,
            review_title TEXT NOT NULL,
            review_text TEXT NOT NULL,
            review_date TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");

    // Seed initial products from DemoData if products table is empty
    $prodCount = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
    if ($prodCount === 0) {
        $seedProds = [
            ['demo-prod-bs1', 'floral-cotton-bedsheet', 'Floral Cotton Bedsheet', 'Double Bed', 'double-bed', 'Combed Cotton', 'Double,Queen,King', 'Floral', 'Flat', 'Cream', '1 Double Bedsheet with 2 Pillow Covers', 999, 1299, '/public/images/cat-bedsheet-sets.jpg'],
            ['demo-prod-bs2', 'solid-beige-cotton-sheet', 'Solid Beige Cotton Sheet', 'Double Bed', 'double-bed', 'Long-Staple Cotton', 'Double,Queen,King', 'Solid', 'Flat', 'Beige', '1 Double Bedsheet with 2 Pillow Covers', 1099, 1499, '/public/images/cat-duvet-covers.jpg'],
            ['demo-prod-bs3', 'pastel-striped-bedsheet', 'Pastel Striped Bedsheet', 'Double Bed', 'double-bed', 'Cotton Percale', 'Double,Queen,King', 'Striped', 'Fitted', 'Peach', '1 Fitted Double Bedsheet with 2 Pillow Covers', 1199, 1599, '/public/images/promo-linen-sheets.jpg'],
            ['demo-prod-bs4', 'premium-white-cotton-bedsheet', 'Premium White Cotton Bedsheet', 'Double Bed', 'double-bed', 'Egyptian Cotton', 'Double,Queen,King', 'Solid', 'Flat', 'White', '1 Double Bedsheet with 2 Pillow Covers', 1199, 1599, '/public/images/hero-bedroom.jpg'],
            ['demo-prod-bs5', 'printed-double-bedsheet-set', 'Printed Double Bedsheet Set', 'Double Bed', 'double-bed', '100% Cotton', 'Double,Queen,King', 'Printed', 'Flat', 'Blue', '1 Double Bedsheet with 2 Pillow Covers', 1299, 1699, '/public/images/cat-pillow-covers.jpg'],
            ['demo-prod-bs6', 'pure-cotton-single-bedsheet', 'Pure Cotton Single Bedsheet', 'Single Bedsheet', 'single-bedsheet', '100% Cotton', 'Single', 'Solid', 'Flat', 'Cream', '1 Single Bedsheet with 1 Pillow Cover', 899, 1199, '/public/images/cat-bedsheet-sets.jpg'],
            ['demo-prod-pc1', 'premium-cotton-pillowcase-set', 'Premium Cotton Pillowcase Set', 'Cushion & Pillow Cover', 'cushion-pillow-cover', 'Cotton Percale', 'Small,Medium,Large', 'Solid', 'Flaps', 'White', 'Set of 2 Pillow Covers', 599, 799, '/public/images/cat-pillow-covers.jpg'],
            ['demo-prod-pc2', 'satin-finish-pillowcases', 'Satin Finish Pillowcases', 'Cushion & Pillow Cover', 'cushion-pillow-cover', 'Cotton Sateen', 'Medium,Large', 'Solid', 'Chained', 'Cream', 'Set of 2 Cushion / Pillow Covers', 699, 899, '/public/images/cat-pillow.jpg'],
            ['demo-prod-pc3', 'printed-pillowcase-pair', 'Printed Pillowcase Pair', 'Cushion & Pillow Cover', 'cushion-pillow-cover', 'Pure Cotton', 'Small,Medium', 'Printed', 'Button', 'Beige', 'Set of 2 Printed Pillow Covers', 549, 749, '/public/images/cat-pillow-covers.jpg'],
            ['demo-prod-lb1', 'pure-cotton-top-sheet', 'Pure Cotton All-Season Top Sheet', 'Top Sheet', 'top-sheet', '100% Cotton', 'Double', 'Solid', 'Top Sheet', 'Beige', '1 Top Sheet with 2 Pillow Covers', 1399, 1799, '/public/images/promo-linen-sheets.jpg'],
            ['demo-prod-kb1', 'cartoon-printed-kids-bedsheet', 'Cartoon Printed Kids Bedsheet', 'Kids Bedsheet', 'kids-bedsheet', 'Organic Cotton', 'Single,Double', 'Kids Design', 'Flat', 'Blue', '1 Kids Bedsheet with 1 Pillow Cover', 849, 1099, '/public/images/cat-kids.jpg'],
            ['demo-prod-kb2', 'colourful-star-kids-bedsheet', 'Colourful Star Kids Bedding', 'Kids Bedsheet', 'kids-bedsheet', 'Soft Cotton', 'Single,Double', 'Kids Design', 'Fitted', 'Peach', '1 Fitted Kids Bedsheet with 1 Pillow Cover', 949, 1249, '/public/images/cat-kids.jpg'],
            ['demo-prod-kb3', 'cute-animal-print-bedsheet', 'Cute Animal Print Bedsheet', 'Kids Bedsheet', 'kids-bedsheet', 'Combed Cotton', 'Single,Double', 'Kids Design', 'Flat', 'Cream', '1 Kids Bedsheet with 1 Pillow Cover', 899, 1149, '/public/images/cat-bedsheet-sets.jpg'],
        ];
        $stmtP = $pdo->prepare("
            INSERT OR IGNORE INTO products
            (id, handle, title, category, category_slug, fabric, size, pattern, sub_type, colour, pack_contains, description, price, compare_at_price, image_url, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
        ");
        foreach ($seedProds as $sp) {
            $desc = "Crafted from breathable {$sp[5]} in a timeless {$sp[7]} design. Soft, skin-friendly, and tailored for everyday Indian homes.";
            $stmtP->execute([$sp[0], $sp[1], $sp[2], $sp[3], $sp[4], $sp[5], $sp[6], $sp[7], $sp[8], $sp[9], $sp[10], $desc, $sp[11], $sp[12], $sp[13]]);
        }
    }

    // Remove legacy Duvet Covers & Linen Bedding items if present and ensure all 12+ categories are cleanly seeded
    $pdo->exec("DELETE FROM products WHERE category_slug IN ('duvet-covers', 'linen-bedding') OR handle IN ('soft-beige-duvet-cover','white-luxury-duvet-set','floral-duvet-cover')");
    $pdo->exec("UPDATE products SET handle = 'pure-cotton-single-bedsheet', title = 'Pure Cotton Single Bedsheet', fabric = '100% Cotton', image_url = '/public/images/cat-bedsheet-sets.jpg' WHERE id = 'demo-prod-bs6'");
    $pdo->exec("UPDATE products SET handle = 'pure-cotton-top-sheet', title = 'Pure Cotton All-Season Top Sheet', fabric = '100% Cotton', image_url = '/public/images/promo-linen-sheets.jpg' WHERE id = 'demo-prod-lb1'");
    $pdo->exec("UPDATE products SET image_url = '/public/images/cat-towels.jpg' WHERE id = 'demo-prod-twl1'");
    $pdo->exec("UPDATE products SET image_url = '/public/images/cat-kids.jpg' WHERE id IN ('demo-prod-kb1', 'demo-prod-kb2')");
    $pdo->exec("UPDATE products SET image_url = '/public/images/cat-razai.jpg' WHERE id = 'demo-prod-qlt1'");
    $pdo->exec("UPDATE products SET image_url = '/public/images/cat-duvet.jpg' WHERE id = 'demo-prod-cmf1'");
    $pdo->exec("UPDATE products SET image_url = '/public/images/cat-pillow.jpg' WHERE id = 'demo-prod-pc2'");

    $stmtExtra = $pdo->prepare("
        INSERT OR IGNORE INTO products
        (id, handle, title, category, category_slug, group_key, fabric, size, pattern, sub_type, colour, occasion, purpose, closure_type, pack_contains, description, price, compare_at_price, image_url, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
    ");
    $extraProds = [
        ['demo-prod-sb2', 'fitted-glaze-cotton-single-sheet', 'Fitted Glaze Cotton Single Bedsheet', 'Single Bedsheet', 'single-bedsheet', 'single-cotton-set', 'Glaze Cotton', 'Single', 'Printed', 'Fitted', 'Beige', '', '', '', '1 Fitted Single Bedsheet with 1 Pillow Cover', 'All-around elasticated fitted single bedsheet crafted from smooth glaze cotton that stays neatly tucked.', 999, 1349, '/public/images/promo-luxury-sheets.jpg'],
        ['demo-prod-dw1', 'royal-handloom-cotton-dewan-set', 'Royal Handloom Cotton Dewan Set (8 Pc)', 'Dewan Set', 'dewan-set', 'dewan-royal', 'Cotton', 'Standard Dewan (6pc/8pc)', 'Ethnic', 'Dewan Set', 'Cream', 'Festive', '', '', '1 Diwan Sheet + 5 Cushion Covers + 2 Bolster Covers', 'Complete 8-piece pure cotton Dewan Set with coordinated cushion and bolster covers for refined living spaces.', 1899, 2499, '/public/images/cat-dewan-set.jpg'],
        ['demo-prod-dw2', 'geometric-glaze-cotton-dewan-set', 'Geometric Glaze Cotton Dewan Set', 'Dewan Set', 'dewan-set', 'dewan-royal', 'Glaze Cotton', 'Standard Dewan (6pc/8pc)', 'Geometric', 'Dewan Set', 'Beige', 'Everyday', '', '', '1 Diwan Sheet + 5 Cushion Covers + 2 Bolster Covers', 'Modern geometric printed glaze cotton Dewan Set designed for effortless sofa-cum-bed styling.', 1749, 2299, '/public/images/cat-dewan-set.jpg'],
        ['demo-prod-cmf1', 'cotton-reversible-comforter-beige', '100% Cotton Reversible Comforter – Soft Beige', 'Comforter', 'comforter', 'comforter-lumina', '100% Cotton', 'Double', 'Solid', 'Comforter', 'Beige', '', '', '', '1 Reversible Double Comforter', 'Experience cozy warmth and peaceful sleep with breathable 100% cotton reversible comforters.', 2699, 5299, '/public/images/cat-duvet.jpg'],
        ['demo-prod-cmf2', 'cotton-reversible-comforter-blue', '100% Cotton Reversible Comforter – Pastel Blue', 'Comforter', 'comforter', 'comforter-lumina', '100% Cotton', 'Single', 'Geometric', 'Comforter', 'Blue', '', '', '', '1 Reversible Single Comforter', 'Lightweight all-season reversible comforter in breathable 100% cotton shell.', 2499, 4999, '/public/images/promo-luxury-sheets.jpg'],
        ['demo-prod-dh1', 'reversible-cotton-dohar-cream', 'Reversible Triple-Layer Cotton Dohar – Sage Cream', 'Dohar / Blanket', 'dohar-blanket', 'dohar-allseason', 'Cotton', 'Single,Double', 'Floral', 'Cotton Dohar', 'Cream', '', '', '', '1 Reversible Triple-Layer Cotton Dohar', 'Breathable pure cotton 3-layer dohar with soft flannel core, ideal for AC rooms and mild evenings.', 1599, 2199, '/public/images/cat-dohar.jpg'],
        ['demo-prod-dh2', 'all-season-ac-blanket-beige', 'Ultra-Soft All-Season AC Blanket – Warm Beige', 'Dohar / Blanket', 'dohar-blanket', 'dohar-allseason', 'Microfibre', 'Single,Double', 'Solid', 'AC Blanket', 'Beige', '', '', '', '1 Single / Double AC Blanket', 'Plush brushed microfibre AC blanket offering lightweight warmth without bulk.', 1399, 1999, '/public/images/cat-duvet-covers.jpg'],
        ['demo-prod-dh3', 'lightweight-polyester-dohar-pastel', 'Printed Polyester Summer Dohar', 'Dohar / Blanket', 'dohar-blanket', '', 'Polyester', 'Single,Double', 'Printed', 'Polyester Dohar', 'Pink', '', '', '', '1 Lightweight Summer Dohar', 'Easy-care soft polyester dohar with subtle pastel prints for everyday AC comfort.', 1199, 1699, '/public/images/cat-dohar.jpg'],
        ['demo-prod-qlt1', 'jaipuri-cotton-quilt-razai', 'Jaipuri Pure Cotton Quilt / Razai', 'Quilts / Razai', 'quilts-razai', 'razai-heritage', 'Jaipuri Cotton', 'Double', 'Printed', 'Jaipuri Razai', 'White', '', '', '', '1 Double Jaipuri Cotton Razai', 'Handcrafted lightweight Jaipuri cotton razai for cozy winter and AC comfort.', 2199, 2999, '/public/images/cat-razai.jpg'],
        ['demo-prod-qlt2', 'hand-quilted-winter-razai-sage', 'Hand-Quilted Heavy Winter Razai – Sage', 'Quilts / Razai', 'quilts-razai', 'razai-heritage', 'Cotton', 'Single,Double', 'Solid', 'Heavy Quilt', 'Green', '', '', '', '1 Heavy Winter Quilted Razai', 'Cloud-soft double-stitched winter quilt engineered for deep warmth during chilly nights.', 2499, 3299, '/public/images/cat-razai.jpg'],
        ['demo-prod-ts2', 'single-cotton-top-sheet', 'Single Pure Cotton Layered Top Sheet', 'Top Sheet', 'top-sheet', '', 'Cotton', 'Single', 'Striped', 'Top Sheet', 'Cream', '', '', '', '1 Single Top Sheet', 'Crisp single-bed cotton top sheet finished with tailored hems for breathable layering.', 999, 1399, '/public/images/cat-bedsheet-sets.jpg'],
        ['demo-prod-pc4', 'festive-border-cushion-cover', 'Festive Zari Border Cushion Cover (Set of 2)', 'Cushion & Pillow Cover', 'cushion-pillow-cover', '', 'Silk Blend', 'Small,Medium,Large', 'Ethnic', 'Velcro', 'Cream', 'Festive', '', 'Velcro', 'Set of 2 Festive Cushion Covers', 'Celebrate Diwali and special gatherings with finely piped cushion covers featuring neat concealed Velcro closures.', 749, 999, '/public/images/cat-pillow-covers.jpg'],
        ['demo-prod-cp1', 'compressed-microfibre-pillow', 'Compressed Microfibre Sleeping Pillow (Pair)', 'Cushion & Pillow', 'cushion-pillow', '', 'Microfibre', 'Standard,Large', 'Solid', 'Compressed', 'White', '', '', '', '2 Vacuum-Compressed Sleeping Pillows', 'Vacuum-packed virgin microfibre pillows that expand in seconds to plush medium-firm loft for neck alignment.', 1199, 1699, '/public/images/cat-pillow.jpg'],
        ['demo-prod-cp2', 'expanded-cloud-cushion-filler', 'Expanded Cloud Hollowfibre Cushion Fillers (Set of 5)', 'Cushion & Pillow', 'cushion-pillow', '', 'Cotton Shell', 'Small,Medium', 'Solid', 'Expanded', 'White', '', '', '', 'Set of 5 Ready-Expanded Cushion Fillers', 'Pre-fluffed expanded hollowfibre cushion fillers wrapped in breathable cotton shells for instant sofa fullness.', 999, 1399, '/public/images/cat-pillow-covers.jpg'],
        ['demo-prod-twl1', 'cotton-bath-hand-towel-combo', '100% Cotton Bath & Hand Towel Combo Set', 'Towels & Napkins', 'towels-napkins', 'towel-set-1', '100% Cotton', 'Combo Set', 'Solid', 'Set / Combo (Small + Big)', 'Cream', '', 'Bathing', '', '2 Bath Towels + 2 Hand Towels', 'Ultra-absorbent combed cotton bath and hand towel combo set for daily comfort.', 899, 1499, '/public/images/cat-towels.jpg'],
        ['demo-prod-twl2', 'combed-cotton-hand-towels-4pc', 'Soft Combed Cotton Hand Towels (Pack of 4)', 'Towels & Napkins', 'towels-napkins', 'towel-set-1', '100% Cotton', 'Hand Towel', 'Solid', 'Hand', 'Beige', '', 'Hand', '', 'Set of 4 Hand Towels', 'Quick-dry 450 GSM combed cotton hand towels crafted for bathroom vanities and dining use.', 499, 699, '/public/images/cat-towels.jpg'],
        ['demo-prod-twl3', 'plush-bath-towel-sage', 'Plush 550 GSM Cotton Bath Towel', 'Towels & Napkins', 'towels-napkins', '', 'Terry Cotton', 'Bath Towel', 'Textured', 'Bathing', 'Green', '', 'Bathing', '', '1 Large 550 GSM Bath Towel', 'Spa-weight 550 GSM pure terry cotton bath sheet offering lush softness wash after wash.', 699, 999, '/public/images/cat-towels.jpg'],
        ['demo-prod-dm1', 'handwoven-geometric-doormat', 'Handwoven Geometric Cotton Doormat', 'Doormats', 'doormats', 'doormat-entry', 'Cotton', 'Standard,Large', 'Geometric', 'Anti-Slip', 'Beige', '', '', '', '1 Handwoven Anti-Slip Doormat', 'Textured woven cotton doormat with latex anti-slip backing for main entrances and bedrooms.', 499, 749, '/public/images/cat-doormats.jpg'],
        ['demo-prod-dm2', 'tufted-anti-slip-doormat', 'Tufted Anti-Slip Bath & Door Mat', 'Doormats', 'doormats', 'doormat-entry', 'Microfibre', 'Small,Standard', 'Solid', 'Tufted', 'Grey', '', '', '', '1 Soft Tufted Anti-Slip Mat', 'Super-absorbent tufted microfibre doormat that keeps doorways dry and clean.', 449, 649, '/public/images/cat-doormats.jpg'],
        ['demo-prod-cur1', 'pure-cotton-door-curtain-sage', 'Pure Cotton Eyelet Door Curtain (7 ft) – Sage', 'Curtains', 'curtains', 'curtain-sage', 'Cotton', '7 ft (Door),9 ft (Long Door)', 'Solid', 'Eyelet', 'Green', '', 'Living Room', '', 'Set of 2 Door Curtains (7 ft)', 'Breathable slub cotton door curtains with stainless steel eyelets for effortless drape.', 1499, 1999, '/public/images/cat-curtains.jpg'],
        ['demo-prod-cur2', 'blackout-window-curtain-cream', 'Room Darkening Window Curtain (5 ft) – Cream', 'Curtains', 'curtains', 'curtain-sage', 'Blackout', '5 ft (Window)', 'Solid', 'Pleated', 'Cream', '', 'Bedroom', '', 'Set of 2 Window Curtains (5 ft)', 'Triple-weave blackout window curtains that soften sunlight and keep bedrooms cool.', 1399, 1899, '/public/images/cat-curtains.jpg'],
    ];
    foreach ($extraProds as $ep) {
        $stmtExtra->execute($ep);
    }
    // Link Floral Cotton Bedsheet & Solid Beige Cotton Sheet under same group_key so Color-Design swatches show!
    $pdo->exec("UPDATE products SET group_key = 'bedsheet-cotton-classic' WHERE id IN ('demo-prod-bs1', 'demo-prod-bs2', 'demo-prod-bs3', 'demo-prod-bs4')");

    $revCount = (int)$pdo->query("SELECT COUNT(*) FROM product_reviews")->fetchColumn();
    if ($revCount === 0) {
        $stmtRev = $pdo->prepare("INSERT OR IGNORE INTO product_reviews (id, product_id, reviewer_name, rating, review_title, review_text, review_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'active')");
        $stmtRev->execute(['rev-001', 'demo-prod-bs1', 'Amit Namboodiri', 5, 'Soft cotton & vibrant print', 'Pure cotton comfort makes a noticeable difference in warm weather.', '12/01/2026']);
        $stmtRev->execute(['rev-002', 'demo-prod-bs1', 'Vandana Raje', 5, 'Suits every bedroom decor', 'Neutral yet stylish colour works beautifully with our room.', '11/28/2026']);
        $stmtRev->execute(['rev-003', 'demo-prod-bs4', 'Prakash Tiwari', 5, '100% cotton feels luxurious', 'Crisp weave, great stitching, and holds up well after washing.', '11/22/2026']);
    }

    // Seed initial coupons if empty
    $seedCoupons = [
        ['cpn-sleepwell', 'Sleepwell Special Discount', 'SLEEPWELL', 'flat', 79.00, 499.00, null, null, null, null, 0, null, 'active'],
        ['cpn-dream30', 'Festival Bedding Offer', 'DREAM30', 'percent', 30.00, 999.00, 1000.00, null, null, null, 0, null, 'active'],
        ['cpn-dream25', 'Seasonal Collection Offer', 'DREAM25', 'percent', 25.00, 799.00, 750.00, null, null, null, 0, null, 'active'],
        ['cpn-flat100', 'Flat ₹100 Off', 'FLAT100', 'flat', 100.00, 999.00, null, null, null, null, 0, null, 'active'],
        ['cpn-welcome10', 'New Customer Welcome', 'WELCOME10', 'percent', 10.00, 499.00, 500.00, null, null, null, 0, 1, 'active'],
    ];
    $stmtCpn = $pdo->prepare("
        INSERT OR IGNORE INTO coupons
        (id, name, code, discount_type, discount_value, min_order_amount, max_discount, start_date, expiry_date, usage_limit, used_count, per_user_limit, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    foreach ($seedCoupons as $sc) {
        $stmtCpn->execute($sc);
    }

    // Seed initial announcement ribbons if empty
    $ribCount = (int)$pdo->query("SELECT COUNT(*) FROM announcement_ribbons")->fetchColumn();
    if ($ribCount === 0) {
        $seedRibbons = [
            ['rib-1', 'Get 10% off on your first order', 'WELCOME10', '#E6EEF4', 1, 'active'],
            ['rib-2', 'Get 30% off on orders above ₹999', 'DREAM30', '#E6EEF4', 2, 'active'],
            ['rib-3', 'Flat ₹100 off on luxury cotton bedsheets', 'FLAT100', '#E6EEF4', 3, 'active'],
            ['rib-4', 'Free Doorstep Delivery in Faridabad on orders above ₹999.', '', '#E6EEF4', 4, 'active'],
        ];
        $stmtRib = $pdo->prepare("
            INSERT OR IGNORE INTO announcement_ribbons (id, message, coupon_code, bg_color, sort_order, status)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        foreach ($seedRibbons as $sr) {
            $stmtRib->execute($sr);
        }
    }

    echo "All relational & security database tables created/migrated successfully.\n";

    // Insert Default Owner Admin (role = owner)
    $stmt = $pdo->prepare("
        INSERT OR IGNORE INTO admin_users (id, name, email, password_hash, role)
        VALUES ('admin-uuid-001', 'DreamSheets Owner', 'admin@dreamsheets.in', :hash, 'owner')
    ");
    $stmt->execute([
        ':hash' => password_hash('dreamsheets-admin-dev', PASSWORD_DEFAULT)
    ]);
    $pdo->exec("UPDATE admin_users SET role = 'owner' WHERE id = 'admin-uuid-001' AND role = 'admin'");

    // Insert Sample Suppliers
    $suppliers = [
        ['sup-001', 'Jaipur Handloom Mills', 'SUP-JPR-01', 'Rajesh Sharma', 'rajesh@jaipurlooms.com', '+91 98290 12345', 'Jaipur', 'Rajasthan', 'Net 30'],
        ['sup-002', 'Coimbatore Cotton Works', 'SUP-CBT-02', 'Senthil Kumar', 'senthil@coimbatorecotton.in', '+91 94430 54321', 'Coimbatore', 'Tamil Nadu', 'Net 15'],
        ['sup-003', 'Surat Linen & Fabrics', 'SUP-SRT-03', 'Anil Mehta', 'anil@suratlinen.com', '+91 98790 67890', 'Surat', 'Gujarat', 'Immediate']
    ];
    $stmt = $pdo->prepare("
        INSERT OR IGNORE INTO suppliers (id, name, code, contact_person, email, phone, city, state, payment_terms)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    foreach ($suppliers as $s) {
        $stmt->execute($s);
    }

    // Insert Sample Expenses
    $expenses = [
        ['exp-001', 'Eco-friendly Kraft Box & Ribbon Packaging', 'PACKAGING', 12500.00, '1,000 sets'],
        ['exp-002', 'Organic Cotton Fabric Sampling', 'FABRIC_SOURCING', 18000.00, 'Jaipur batch sample'],
        ['exp-003', 'Shiprocket Bulk Wallet Recharge', 'SHIPPING', 25000.00, 'Courier pre-credit'],
        ['exp-004', 'Studio Bedding Photography', 'MARKETING', 15000.00, 'Editorial room sets']
    ];
    $stmt = $pdo->prepare("
        INSERT OR IGNORE INTO internal_expenses (id, title, category, amount, currency, notes)
        VALUES (?, ?, ?, ?, 'INR', ?)
    ");
    foreach ($expenses as $ex) {
        $stmt->execute($ex);
    }

    // Migrate any existing orders from data/orders.json into the DB
    $ordersJsonFile = dirname(__DIR__) . '/data/orders.json';
    if (file_exists($ordersJsonFile)) {
        $orders = json_decode(file_get_contents($ordersJsonFile), true);
        if (is_array($orders)) {
            $stmtOrder = $pdo->prepare("
                INSERT OR IGNORE INTO orders 
                (id, order_number, customer_name, customer_email, customer_phone, address, apartment, city, state, pin, country, shipping_method, shipping_cost, payment_method, payment_status, total_amount, delivery_estimate, status, items_json, pricing_json, created_at)
                VALUES (:id, :num, :c_name, :c_email, :c_phone, :addr, :apt, :city, :state, :pin, :country, :ship_m, :ship_c, :pay_m, :pay_s, :tot, :est, :status, :items, :pricing, :created)
            ");
            $stmtCost = $pdo->prepare("
                INSERT OR IGNORE INTO order_costs 
                (id, shopify_order_id, shopify_order_number, order_total, shipping_cost, currency, notes, created_at)
                VALUES (:id, :so_id, :so_num, :tot, :ship, 'INR', :notes, :created)
            ");
            foreach ($orders as $ord) {
                $c = $ord['customer'] ?? [];
                $tot = (float)($ord['pricing']['totalAmount'] ?? 0);
                $stmtOrder->execute([
                    ':id' => $ord['id'],
                    ':num' => $ord['orderNumber'] ?? $ord['id'],
                    ':c_name' => $c['fullName'] ?? ($c['firstName'] . ' ' . ($c['lastName'] ?? '')),
                    ':c_email' => $c['email'] ?? '',
                    ':c_phone' => $c['phone'] ?? '',
                    ':addr' => $c['address'] ?? '',
                    ':apt' => $c['apartment'] ?? '',
                    ':city' => $c['city'] ?? '',
                    ':state' => $c['state'] ?? '',
                    ':pin' => $c['pin'] ?? '',
                    ':country' => $c['country'] ?? 'India',
                    ':ship_m' => $ord['shippingMethod'] ?? 'Standard Delivery',
                    ':ship_c' => (float)($ord['shippingCost'] ?? 0),
                    ':pay_m' => $ord['paymentMethod'] ?? 'cod',
                    ':pay_s' => ($ord['paymentMethod'] ?? '') === 'cod' ? 'PENDING' : 'PAID',
                    ':tot' => $tot,
                    ':est' => $ord['deliveryEstimate'] ?? '',
                    ':status' => $ord['status'] ?? 'Confirmed',
                    ':items' => json_encode($ord['items'] ?? []),
                    ':pricing' => json_encode($ord['pricing'] ?? []),
                    ':created' => $ord['createdAt'] ?? date('Y-m-d H:i:s')
                ]);

                $stmtCost->execute([
                    ':id' => 'cost_' . substr(md5($ord['id']), 0, 16),
                    ':so_id' => $ord['id'],
                    ':so_num' => $ord['id'],
                    ':tot' => $tot,
                    ':ship' => (float)($ord['shippingCost'] ?? 0),
                    ':notes' => json_encode(['customer' => $c, 'payment' => $ord['paymentMethod'] ?? 'cod']),
                    ':created' => $ord['createdAt'] ?? date('Y-m-d H:i:s')
                ]);
            }
            echo "Migrated existing orders from JSON into database successfully.\n";
        }
    }

    echo "Database setup completed successfully!\n";

} catch (Exception $e) {
    echo "Database initialization error: " . $e->getMessage() . "\n";
    exit(1);
}
