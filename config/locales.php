<?php
/**
 * DreamSheets - Locales and Language Configuration
 * Comprehensive website-wide multilingual dictionary & translation helpers
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Return all officially supported storefront languages (English & Hindi)
 */
function getAvailableLanguages(): array {
    return [
        'en' => [
            'code'   => 'en',
            'short'  => 'EN',
            'name'   => 'English',
            'native' => 'English',
            'flag'   => '🌐',
            'locale' => 'en_IN',
            'dir'    => 'ltr'
        ],
        'hi' => [
            'code'   => 'hi',
            'short'  => 'HI',
            'name'   => 'Hindi',
            'native' => 'हिन्दी',
            'flag'   => '🇮🇳',
            'locale' => 'hi_IN',
            'dir'    => 'ltr'
        ]
    ];
}

/**
 * Get active customer language code (e.g. 'en', 'kn', 'hi')
 */
function getCurrentLanguage(): string {
    $available = getAvailableLanguages();
    
    // 1. Session preference
    if (!empty($_SESSION['site_lang']) && isset($available[$_SESSION['site_lang']])) {
        return $_SESSION['site_lang'];
    }

    // 2. Cookie preference
    if (!empty($_COOKIE['ds_lang']) && isset($available[$_COOKIE['ds_lang']])) {
        $_SESSION['site_lang'] = $_COOKIE['ds_lang'];
        return $_COOKIE['ds_lang'];
    }

    // 3. Logged-in customer database preference
    if (!empty($_SESSION['customer_email'])) {
        try {
            if (class_exists('Database')) {
                $db = Database::getConnection();
                if ($db) {
                    $stmt = $db->prepare("SELECT language_code FROM customer_preferences WHERE customer_email = :email LIMIT 1");
                    $stmt->execute([':email' => $_SESSION['customer_email']]);
                    $dbLang = $stmt->fetchColumn();
                    if ($dbLang && isset($available[$dbLang])) {
                        $_SESSION['site_lang'] = $dbLang;
                        return $dbLang;
                    }
                }
            }
        } catch (\Throwable $e) {
            // fail-safe
        }
    }

    // Default fallback
    return 'en';
}

/**
 * Return metadata for active language
 */
function getCurrentLanguageData(): array {
    $langs = getAvailableLanguages();
    $curr = getCurrentLanguage();
    return $langs[$curr] ?? $langs['en'];
}

/**
 * Save customer language preference across Session, Cookie, and DB
 */
function setCustomerLanguage(string $langCode): bool {
    $available = getAvailableLanguages();
    if (!isset($available[$langCode])) {
        return false;
    }

    $_SESSION['site_lang'] = $langCode;

    // Secure persistent cookie for 30 days
    if (!headers_sent()) {
        setcookie('ds_lang', $langCode, [
            'expires'  => time() + (86400 * 30),
            'path'     => '/',
            'httponly' => false,
            'samesite' => 'Lax'
        ]);
    }

    // Persist to MySQL database if logged in
    if (!empty($_SESSION['customer_email']) && class_exists('Database')) {
        try {
            $db = Database::getConnection();
            if ($db) {
                $stmt = $db->prepare("
                    INSERT INTO customer_preferences (customer_email, language_code) 
                    VALUES (:email, :lang)
                    ON DUPLICATE KEY UPDATE language_code = :lang_up
                ");
                $stmt->execute([
                    ':email'   => $_SESSION['customer_email'],
                    ':lang'    => $langCode,
                    ':lang_up' => $langCode
                ]);
            }
        } catch (\Throwable $e) {
            error_log('Failed to save customer language preference: ' . $e->getMessage());
        }
    }

    return true;
}

/**
 * Master Website-Wide Translation Dictionary
 */
function getTranslations(): array {
    return [
        'en' => [
            'change_language' => 'Change Language',
            'learn_more'      => 'Learn more',
            'nav_home'        => 'Home',
            'nav_shop'        => 'Shop',
            'nav_sheets'      => 'Sheets',
            'nav_duvet'       => 'Duvet',
            'nav_pillows'     => 'Pillows',
            'nav_about'       => 'About Us',
            'nav_blogs'       => 'Blogs',
            'nav_account'     => 'Customer Account',
            'nav_login_btn'   => 'Login',
            'nav_login'       => 'Login',
            'nav_signup'      => 'Create an Account / Sign Up',
            'nav_my_profile'  => 'My Profile',
            'nav_my_orders'   => 'My Orders',
            'nav_logout'      => 'Logout',
            'login_welcome'   => 'Welcome to DreamSheets',
            'login_subtext'   => 'To access account & track orders',
            'nav_search'      => 'Search',
            'nav_wishlist'    => 'Wishlist',
            'nav_bag'         => 'Your Bag',
            'hero_title'      => 'Your Ultimate<br>Bedding Hub',
            'hero_desc'       => 'Sleep in Cloud-Soft Comfort, Premium Sheets for Your Perfect Rest',
            'btn_shop_now'    => 'Shop Now',
            'btn_view_sheets' => 'View All Sheets',
            'btn_add_to_bag'  => 'Add to Cart',
            'btn_view_product'=> 'View Product',
            'btn_explore_col' => 'Explore Collection',
            'estimated_total' => 'Estimated Total',
            'btn_checkout'    => 'Proceed to Checkout',
            'empty_bag'       => 'Your bag is empty',
            'search_placeholder' => 'Search pure cotton bedsheets, duvet covers...',
            
            // Categories
            'cat_our_collections' => 'OUR COLLECTIONS',
            'cat_shop_by'         => 'Shop By',
            'cat_category'        => 'Category',
            'cat_subtitle'        => 'Discover beautiful bedding essentials designed to bring comfort, elegance and style to your bedroom.',
            'cat_bedsheets'       => 'Sheet Sets',
            'cat_duvet_covers'    => 'Duvet Covers',
            'cat_pillow_covers'   => 'Pillowcases',
            'cat_linen_bedding'   => 'Linen Bedding',
            'cat_kids_bedding'    => 'Kids Bedding',
            'cat_all'             => 'All Bedding Collections',
            'products_count'      => '%d Products',
            'showing_products'    => 'Showing %d handcrafted bedding essentials.',
            
            // Sections
            'sec_customer_favs'   => 'CUSTOMER FAVOURITES',
            'sec_bestsellers'     => 'Our Bestselling Bedsheets',
            'sec_view_all'        => 'View All',
            'sec_plush_layers'    => 'PLUSH & BREATHABLE LAYERS',
            'sec_tailored_finish' => 'TAILORED FINISH',
            'sec_temp_regulating'=> 'NATURALLY TEMPERATURE REGULATING',
            'sec_organic_cotton'  => 'GENTLE ORGANIC COTTON',
            
            // Badges & Details
            'badge_demo_preview'  => 'Demo Preview',
            'badge_in_stock'      => 'In Stock',
            'badge_options'       => 'OPTIONS',
            'inclusive_taxes'     => 'Inclusive of all taxes',
            'select_size'         => 'Select Mattress Size',
            'off_text'            => '%d%% OFF',
            
            // Promos
            'promo_1_title'       => 'Luxury Sheet Sets',
            'promo_1_desc'        => 'Bring elegance and cloud-soft comfort to your bedroom.',
            'promo_2_title'       => 'Save Big on Linen Sheets',
            'promo_2_desc'        => 'Discover soft, breathable and durable natural bedding.',
            'promo_1_badge'       => 'Flat 30% Discount',
            'promo_2_badge'       => 'Flat 25% Discount',
            
            // Story & Value Props
            'story_subtitle'      => 'OUR HERITAGE & CRAFT',
            'story_title'         => 'Our Journey to Perfect Comfort',
            'story_desc'          => 'At DreamSheets, we believe that a beautiful bedroom begins with exceptional comfort. We bring together thoughtfully selected fabrics, beautiful designs and everyday luxury to transform your sleeping experience.',
            'story_btn'           => 'Discover Our Story',
            'why_subtitle'        => 'THE DREAMSHEETS PROMISE',
            'why_title'           => 'Why Choose DreamSheets?',
            'why_1_title'         => 'Premium Fabric Quality',
            'why_1_desc'          => 'Combed long-staple cotton and pure stonewashed linen woven for lasting softness.',
            'why_2_title'         => 'Beautiful Designs',
            'why_2_desc'          => 'Timeless botanicals, serene neutrals and subtle piping curated for modern bedrooms.',
            'why_3_title'         => 'Secure Payments',
            'why_3_desc'          => 'Protected Shopify checkout supporting UPI, cards, net banking, and Cash on Delivery.',
            'why_4_title'         => 'Reliable Delivery',
            'why_4_desc'          => 'Fast dispatch across India via Shiprocket with live tracking updates to your doorstep.',
            
            // Newsletter
            'news_subtitle'       => 'JOIN OUR COMMUNITY',
            'news_title'          => 'Make Your Home More Beautiful',
            'news_desc'           => 'Subscribe to DreamSheets for new collections, exclusive seasonal discounts and bedding inspiration.',
            'news_placeholder'    => 'Enter your email address',
            'news_btn'            => 'Subscribe',
            
            // Footer
            'footer_tagline'      => 'Thoughtfully woven combed cotton and stonewashed linen bedding designed to bring serene, cloud-soft comfort to Indian homes.',
            'footer_collections'  => 'Collections',
            'footer_care'         => 'Customer Care',
            'footer_about'        => 'About DreamSheets',
            'footer_faq'          => 'Frequently Asked Questions',
            'footer_shipping'     => 'Shipping Policy',
            'footer_returns'      => 'Returns & Refunds',
            'footer_privacy'      => 'Privacy Policy',
            'footer_stay_inspired'=> 'Stay Inspired',
            'footer_news_note'    => 'Subscribe for early access to seasonal cotton drops & bedroom styling guides.',
            'footer_join'         => 'Join',
            'footer_rights'       => 'All rights reserved.',
            'footer_contact_us'   => 'Contact Us',
            'footer_email_label'  => 'E-mail:',
            'footer_call_label'   => 'Call Us:',
            'footer_whatsapp_label'=> 'WhatsApp:',
            'footer_address_label'=> 'Address:'
        ],

        // 1. KANNADA (KN) - Complete Website-Wide Translation
        'kn' => [
            'change_language' => 'ಭಾಷೆಯನ್ನು ಬದಲಾಯಿಸಿ',
            'learn_more'      => 'ಇನ್ನಷ್ಟು ತಿಳಿಯಿರಿ',
            'nav_home'        => 'ಮುಖಪುಟ',
            'nav_shop'        => 'ಖರೀದಿ',
            'nav_sheets'      => 'ಬೆಡ್‌ಶೀಟ್‌ಗಳು',
            'nav_duvet'       => 'ದುವೆಟ್ ಕವರ್‌ಗಳು',
            'nav_pillows'     => 'ದಿಂಬಿನ ಚೀಲಗಳು',
            'nav_about'       => 'ನಮ್ಮ ಬಗ್ಗೆ',
            'nav_blogs'       => 'ಬ್ಲಾಗ್‌ಗಳು',
            'nav_account'     => 'ಖಾತೆ',
            'nav_login_btn'   => 'ಲಾಗಿನ್',
            'nav_login'       => 'ಲಾಗಿನ್',
            'nav_signup'      => 'ಖಾತೆಯನ್ನು ರಚಿಸಿ / ಸೈನ್ ಅಪ್',
            'nav_my_profile'  => 'ನನ್ನ ಪ್ರೊಫೈಲ್',
            'nav_my_orders'   => 'ನನ್ನ ಆರ್ಡರ್‌ಗಳು',
            'nav_logout'      => 'ಲಾಗ್ ಔಟ್',
            'login_welcome'   => 'ಡ್ರೀಮ್‌ಶೀಟ್ಸ್‌ಗೆ ಸುಸ್ವಾಗತ',
            'login_subtext'   => 'ಖಾತೆ ಮತ್ತು ಆರ್ಡರ್ ವೀಕ್ಷಿಸಲು',
            'nav_search'      => 'ಹುಡುಕಿ',
            'nav_wishlist'    => 'ಮೆಚ್ಚಿನವುಗಳು',
            'nav_bag'         => 'ನಿಮ್ಮ ಬ್ಯಾಗ್',
            'hero_title'      => 'ನಿಮ್ಮ ಅಂತಿಮ<br>ಬೆಡ್ಡಿಂಗ್ ಹಬ್',
            'hero_desc'       => 'ಮೋಡದಂತಹ ಮೃದುತ್ವದಲ್ಲಿ ಮಲಗಿ, ನಿಮ್ಮ ಪರಿಪೂರ್ಣ ವಿಶ್ರಾಂತಿಗೆ ಪ್ರೀಮಿಯಂ ಶೀಟ್‌ಗಳು',
            'btn_shop_now'    => 'ಈಗ ಖರೀದಿಸಿ',
            'btn_view_sheets' => 'ಎಲ್ಲ ಶೀಟ್‌ಗಳನ್ನು ವೀಕ್ಷಿಸಿ',
            'btn_add_to_bag'  => 'ಕಾರ್ಟ್‌ಗೆ ಸೇರಿಸಿ',
            'btn_view_product'=> 'ಉತ್ಪನ್ನ ನೋಡಿ',
            'btn_explore_col' => 'ಸಂಗ್ರಹವನ್ನು ಅನ್ವೇಷಿಸಿ',
            'estimated_total' => 'ಅಂದಾಜು ಒಟ್ಟು',
            'btn_checkout'    => 'ಚೆಕ್‌ಔಟ್‌ಗೆ ಮುಂದುವರಿಯಿರಿ',
            'empty_bag'       => 'ನಿಮ್ಮ ಬ್ಯಾಗ್ ಖಾಲಿಯಾಗಿದೆ',
            'search_placeholder' => 'ಶುದ್ಧ ಕಾಟನ್ ಬೆಡ್‌ಶೀಟ್‌ಗಳನ್ನು ಹುಡುಕಿ...',
            
            // Categories
            'cat_our_collections' => 'ನಮ್ಮ ಸಂಗ್ರಹಗಳು',
            'cat_shop_by'         => 'ವರ್ಗಗಳ ಪ್ರಕಾರ',
            'cat_category'        => 'ಖರೀದಿಸಿ',
            'cat_subtitle'        => 'ನಿಮ್ಮ ಮಲಗುವ ಕೋಣೆಗೆ ಸೌಕರ್ಯ, ಸೊಬಗು ಮತ್ತು ಶೈಲಿಯನ್ನು ತರಲು ವಿನ್ಯಾಸಗೊಳಿಸಲಾದ ಸುಂದರವಾದ ಬೆಡ್ಡಿಂಗ್ ವಸ್ತುಗಳನ್ನು ಅನ್ವೇಷಿಸಿ.',
            'cat_bedsheets'       => 'ಶೀಟ್ ಸೆಟ್‌ಗಳು',
            'cat_duvet_covers'    => 'ದುವೆಟ್ ಕವರ್‌ಗಳು',
            'cat_pillow_covers'   => 'ದಿಂಬಿನ ಚೀಲಗಳು',
            'cat_linen_bedding'   => 'ಲಿನನ್ ಬೆಡ್ಡಿಂಗ್',
            'cat_kids_bedding'    => 'ಮಕ್ಕಳ ಬೆಡ್ಡಿಂಗ್',
            'cat_all'             => 'ಎಲ್ಲ ಬೆಡ್ಡಿಂಗ್ ಸಂಗ್ರಹಗಳು',
            'products_count'      => '%d ಉತ್ಪನ್ನಗಳು',
            'showing_products'    => '%d ಕರಕುಶಲ ಬೆಡ್ಡಿಂಗ್ ಉತ್ಪನ್ನಗಳನ್ನು ಪ್ರದರ್ಶಿಸಲಾಗುತ್ತಿದೆ.',
            
            // Sections
            'sec_customer_favs'   => 'ಗ್ರಾಹಕರ ಮೆಚ್ಚಿನವುಗಳು',
            'sec_bestsellers'     => 'ನಮ್ಮ ಅತಿ ಹೆಚ್ಚು ಮಾರಾಟವಾಗುವ ಬೆಡ್‌ಶೀಟ್‌ಗಳು',
            'sec_view_all'        => 'ಎಲ್ಲವನ್ನೂ ವೀಕ್ಷಿಸಿ',
            'sec_plush_layers'    => 'ಮೃದು ಮತ್ತು ಗಾಳಿಯಾಡುವ ಪದರಗಳು',
            'sec_tailored_finish' => 'ಉತ್ತಮ ಹೊಲಿಗೆಯ ಮುಕ್ತಾಯ',
            'sec_temp_regulating'=> 'ನೈಸರ್ಗಿಕ ತಾಪಮಾನ ನಿಯಂತ್ರಣ',
            'sec_organic_cotton'  => 'ಮೃದು ಸಾವಯವ ಹತ್ತಿ',
            
            // Badges & Details
            'badge_demo_preview'  => 'ಡೆಮೊ ಪೂರ್ವವೀಕ್ಷಣೆ',
            'badge_in_stock'      => 'ದಾಸ್ತಾನಿನಲ್ಲಿದೆ',
            'badge_options'       => 'ಆಯ್ಕೆಗಳು',
            'inclusive_taxes'     => 'ಎಲ್ಲಾ ತೆರಿಗೆಗಳು ಸೇರಿವೆ',
            'select_size'         => 'ಹಾಸಿಗೆಯ ಗಾತ್ರ ಆಯ್ಕೆಮಾಡಿ',
            'off_text'            => '%d%% ರಿಯಾಯಿತಿ',
            
            // Promos
            'promo_1_title'       => 'ಐಷಾರಾಮಿ ಶೀಟ್ ಸೆಟ್‌ಗಳು',
            'promo_1_desc'        => 'ನಿಮ್ಮ ಮಲಗುವ ಕೋಣೆಗೆ ಸೊಬಗು ಮತ್ತು ಮೋಡದಂತಹ ಮೃದು ಸೌಕರ್ಯವನ್ನು ತನ್ನಿ.',
            'promo_2_title'       => 'ಲಿನನ್ ಶೀಟ್‌ಗಳ ಮೇಲೆ ಭಾರಿ ರಿಯಾಯಿತಿ',
            'promo_2_desc'        => 'ಮೃದುವಾದ, ಗಾಳಿಯಾಡುವ ಮತ್ತು ಬಾಳಿಕೆ ಬರುವ ನೈಸರ್ಗಿಕ ಹಾಸಿಗೆಯನ್ನು ಅನ್ವೇಷಿಸಿ.',
            'promo_1_badge'       => 'ಫ್ಲಾಟ್ 30% ರಿಯಾಯಿತಿ',
            'promo_2_badge'       => 'ಫ್ಲಾಟ್ 25% ರಿಯಾಯಿತಿ',
            
            // Story & Value Props
            'story_subtitle'      => 'ನಮ್ಮ ಪರಂಪರೆ ಮತ್ತು ಕಲೆ',
            'story_title'         => 'ಪರಿಪೂರ್ಣ ಸೌಕರ್ಯದ ನಮ್ಮ ಪಯಣ',
            'story_desc'          => 'ಡ್ರೀಮ್‌ಶೀಟ್ಸ್‌ನಲ್ಲಿ, ಸುಂದರವಾದ ಮಲಗುವ ಕೋಣೆ ಅಸಾಧಾರಣ ಸೌಕರ್ಯದಿಂದ ಪ್ರಾರಂಭವಾಗುತ್ತದೆ ಎಂದು ನಾವು ನಂಬುತ್ತೇವೆ. ನಿಮ್ಮ ಮಲಗುವ ಅನುಭವವನ್ನು ಬದಲಾಯಿಸಲು ನಾವು ಆಯ್ದ ಬಟ್ಟೆಗಳು, ಸುಂದರವಾದ ವಿನ್ಯಾಸಗಳು ಮತ್ತು ದೈನಂದಿನ ಐಷಾರಾಮಿಯನ್ನು ಒಟ್ಟುಗೂಡಿಸುತ್ತೇವೆ.',
            'story_btn'           => 'ನಮ್ಮ ಕಥೆಯನ್ನು ತಿಳಿಯಿರಿ',
            'why_subtitle'        => 'ಡ್ರೀಮ್‌ಶೀಟ್ಸ್ ಭರವಸೆ',
            'why_title'           => 'ಡ್ರೀಮ್‌ಶೀಟ್ಸ್ ಏಕೆ ಆರಿಸಬೇಕು?',
            'why_1_title'         => 'ಪ್ರೀಮಿಯಂ ಬಟ್ಟೆಯ ಗುಣಮಟ್ಟ',
            'why_1_desc'          => 'ದೀರ್ಘಕಾಲಿಕ ಮೃದುತ್ವಕ್ಕಾಗಿ ನೇಯ್ದ ಬಾಚಿದ ಹತ್ತಿ ಮತ್ತು ಶುದ್ಧ ಸ್ಟೋನ್‌ವಾಶ್ಡ್ ಲಿನನ್.',
            'why_2_title'         => 'ಸುಂದರವಾದ ವಿನ್ಯಾಸಗಳು',
            'why_2_desc'          => 'ಆಧುನಿಕ ಮಲಗುವ ಕೋಣೆಗಳಿಗಾಗಿ ಸಿದ್ಧಪಡಿಸಲಾದ ಕ್ಲಾಸಿಕ್ ಬೊಟಾನಿಕಲ್ಸ್ ಮತ್ತು ಶಾಂತ ಬಣ್ಣಗಳು.',
            'why_3_title'         => 'ಸುರಕ್ಷಿತ ಪಾವತಿಗಳು',
            'why_3_desc'          => 'UPI, ಕಾರ್ಡ್‌ಗಳು ಮತ್ತು ಕ್ಯಾಶ್ ಆನ್ ಡೆಲಿವರಿಯನ್ನು ಬೆಂಬಲಿಸುವ ಸುರಕ್ಷಿತ ಚೆಕ್‌ಔಟ್.',
            'why_4_title'         => 'ವಿಶ್ವಾಸಾರ್ಹ ವಿತರಣೆ',
            'why_4_desc'          => 'ನಿಮ್ಮ ಮನೆ ಬಾಗಿಲಿಗೆ ಲೈವ್ ಟ್ರ್ಯಾಕಿಂಗ್‌ನೊಂದಿಗೆ ಭಾರತದಾದ್ಯಂತ ತ್ವರಿತ ವಿತರಣೆ.',
            
            // Newsletter
            'news_subtitle'       => 'ನಮ್ಮ ಸಮುದಾಯಕ್ಕೆ ಸೇರಿ',
            'news_title'          => 'ನಿಮ್ಮ ಮನೆಯನ್ನು ಇನ್ನಷ್ಟು ಸುಂದರವಾಗಿಸಿ',
            'news_desc'           => 'ಹೊಸ ಸಂಗ್ರಹಗಳು ಮತ್ತು ವಿಶೇಷ ಕಾಲೋಚಿತ ರಿಯಾಯಿತಿಗಳಿಗಾಗಿ ಡ್ರೀಮ್‌ಶೀಟ್ಸ್‌ಗೆ ಚಂದಾದಾರರಾಗಿ.',
            'news_placeholder'    => 'ನಿಮ್ಮ ಇಮೇಲ್ ವಿಳಾಸವನ್ನು ನಮೂದಿಸಿ',
            'news_btn'            => 'ಚಂದಾದಾರರಾಗಿ',
            
            // Footer
            'footer_tagline'      => 'ಭಾರತೀಯ ಮನೆಗಳಿಗೆ ಶಾಂತಿಯುತ, ಮೋಡದಂತಹ ಮೃದು ಸೌಕರ್ಯವನ್ನು ತರಲು ವಿನ್ಯಾಸಗೊಳಿಸಲಾದ ಹತ್ತಿ ಮತ್ತು ಲಿನನ್ ಹಾಸಿಗೆ ಸಂಗ್ರಹ.',
            'footer_collections'  => 'ಸಂಗ್ರಹಗಳು',
            'footer_care'         => 'ಗ್ರಾಹಕ ಸೇವೆ',
            'footer_about'        => 'ಡ್ರೀಮ್‌ಶೀಟ್ಸ್ ಬಗ್ಗೆ',
            'footer_faq'          => 'ಪದೇ ಪದೇ ಕೇಳಲಾಗುವ ಪ್ರಶ್ನೆಗಳು',
            'footer_shipping'     => 'ವಿತರಣಾ ನೀತಿ',
            'footer_returns'      => 'ಹಿಂತಿರುಗಿಸುವಿಕೆ ಮತ್ತು ಮರುಪಾವತಿ',
            'footer_privacy'      => 'ಗೌಪ್ಯತೆ ನೀತಿ',
            'footer_stay_inspired'=> 'ಪ್ರೇರಿತರಾಗಿರಿ',
            'footer_news_note'    => 'ಹೊಸ ಹತ್ತಿ ಸಂಗ್ರಹಗಳು ಮತ್ತು ಬೆಡ್‌ರೂಮ್ ಶೈಲಿಯ ಮಾರ್ಗದರ್ಶಿಗಳಿಗಾಗಿ ಚಂದಾದಾರರಾಗಿ.',
            'footer_join'         => 'ಸೇರಿ',
            'footer_rights'       => 'ಎಲ್ಲ ಹಕ್ಕುಗಳನ್ನು ಕಾಯ್ದಿರಿಸಲಾಗಿದೆ.',
            'footer_contact_us'   => 'ಸಂಪರ್ಕಿಸಿ',
            'footer_email_label'  => 'ಇಮೇಲ್:',
            'footer_call_label'   => 'ಕರೆ ಮಾಡಿ:',
            'footer_whatsapp_label'=> 'ವಾಟ್ಸಾಪ್ ಮಾಡಿ:',
            'footer_address_label'=> 'ವಿಳಾಸ:'
        ],

        // 2. HINDI (HI)
        'hi' => [
            'change_language' => 'भाषा बदलें',
            'learn_more'      => 'और जानें',
            'nav_home'        => 'होम',
            'nav_shop'        => 'दुकान',
            'nav_sheets'      => 'चादरें',
            'nav_duvet'       => 'रजाई कवर',
            'nav_pillows'     => 'तकिया कवर',
            'nav_about'       => 'हमारे बारे में',
            'nav_blogs'       => 'ब्लॉग',
            'nav_account'     => 'खाता',
            'nav_login_btn'   => 'लॉग इन',
            'nav_login'       => 'लॉग इन',
            'nav_signup'      => 'खाता बनाएं / साइन अप',
            'nav_my_profile'  => 'मेरी प्रोफाइल',
            'nav_my_orders'   => 'मेरे ऑर्डर्स',
            'nav_logout'      => 'लॉग आउट',
            'login_welcome'   => 'ड्रीमशीट्स में आपका स्वागत है',
            'login_subtext'   => 'अकाउंट और ऑर्डर देखने के लिए',
            'nav_search'      => 'खोजें',
            'nav_wishlist'    => 'पसंदीदा',
            'nav_bag'         => 'आपका बैग',
            'hero_title'      => 'आपका अल्टीमेट<br>बेडिंग हब',
            'hero_desc'       => 'बादल जैसी कोमलता में सोएं, उत्तम विश्राम के लिए प्रीमियम चादरें',
            'btn_shop_now'    => 'अभी खरीदें',
            'btn_view_sheets' => 'सभी चादरें देखें',
            'btn_add_to_bag'  => 'बैग में जोड़ें',
            'btn_view_product'=> 'उत्पाद देखें',
            'btn_explore_col' => 'कलेक्शन देखें',
            'estimated_total' => 'अनुमानित कुल',
            'btn_checkout'    => 'चेकआउट के लिए आगे बढ़ें',
            'empty_bag'       => 'आपका बैग खाली है',
            'search_placeholder' => 'शुद्ध सूती चादरें, रजाई कवर खोजें...',
            
            'cat_our_collections' => 'हमारा कलेक्शन',
            'cat_shop_by'         => 'श्रेणी अनुसार',
            'cat_category'        => 'खरीदारी करें',
            'cat_subtitle'        => 'अपने शयनकक्ष में आराम, भव्यता और शैली लाने के लिए तैयार किए गए सुंदर बेडिंग उत्पाद खोजें।',
            'cat_bedsheets'       => 'चादर सेट',
            'cat_duvet_covers'    => 'रजाई कवर',
            'cat_pillow_covers'   => 'तकिया कवर',
            'cat_linen_bedding'   => 'लिनन बेडिंग',
            'cat_kids_bedding'    => 'बच्चों की बेडिंग',
            'cat_all'             => 'सभी बेडिंग कलेक्शन',
            'products_count'      => '%d उत्पाद',
            'showing_products'    => '%d हस्तनिर्मित बेडिंग उत्पाद प्रदर्शित हैं।',
            
            'sec_customer_favs'   => 'ग्राहकों के पसंदीदा',
            'sec_bestsellers'     => 'हमारी सबसे ज्यादा बिकने वाली चादरें',
            'sec_view_all'        => 'सभी देखें',
            'sec_plush_layers'    => 'आरामदायक और हवादार परतें',
            'sec_tailored_finish' => 'सटीक फिनिश',
            'sec_temp_regulating'=> 'प्राकृतिक तापमान नियंत्रक',
            'sec_organic_cotton'  => 'मुलायम जैविक कपास',
            
            'badge_demo_preview'  => 'डेमो पूर्वावलोकन',
            'badge_in_stock'      => 'उपलब्ध है',
            'badge_options'       => 'विकल्प',
            'inclusive_taxes'     => 'सभी कर सम्मिलित हैं',
            'select_size'         => 'गद्दे का आकार चुनें',
            'off_text'            => '%d%% छूट',
            
            'promo_1_title'       => 'लक्जरी बेडशीट सेट',
            'promo_1_desc'        => 'अपने शयनकक्ष में सुंदरता और बादल जैसी कोमलता लाएं।',
            'promo_2_title'       => 'लिनन शीट्स पर भारी छूट',
            'promo_2_desc'        => 'मुलायम, सांस लेने योग्य और टिकाऊ प्राकृतिक बेडिंग की खोज करें।',
            'promo_1_badge'       => 'फ्लैट 30% छूट',
            'promo_2_badge'       => 'फ्लैट 25% छूट',
            
            'story_subtitle'      => 'हमारी विरासत और शिल्प',
            'story_title'         => 'उत्तम आराम की हमारी यात्रा',
            'story_desc'          => 'ड्रीमशीट्स में, हम मानते हैं कि एक सुंदर शयनकक्ष असाधारण आराम से शुरू होता है। हम आपके सोने के अनुभव को बदलने के लिए बेहतरीन कपड़े, सुंदर डिजाइन और रोजमर्रा की विलासिता को एक साथ लाते हैं।',
            'story_btn'           => 'हमारी कहानी जानें',
            'why_subtitle'        => 'ड्रीमशीट्स का वादा',
            'why_title'           => 'ड्रीमशीट्स क्यों चुनें?',
            'why_1_title'         => 'प्रीमियम कपड़े की गुणवत्ता',
            'why_1_desc'          => 'चिरस्थायी कोमलता के लिए बुना हुआ कंघीदार कपास और शुद्ध स्टोनवॉश लिनन।',
            'why_2_title'         => 'सुंदर डिज़ाइन',
            'why_2_desc'          => 'आधुनिक शयनकक्षों के लिए चुने गए कालातीत वानस्पतिक और शांत रंग।',
            'why_3_title'         => 'सुरक्षित भुगतान',
            'why_3_desc'          => 'UPI, कार्ड और कैश ऑन डिलीवरी का समर्थन करने वाला सुरक्षित चेकआउट।',
            'why_4_title'         => 'विश्वसनीय डिलीवरी',
            'why_4_desc'          => 'लाइव ट्रैकिंग के साथ पूरे भारत में आपके घर तक त्वरित डिलीवरी।',
            
            'news_subtitle'       => 'हमारे समुदाय में शामिल हों',
            'news_title'          => 'अपने घर को और अधिक सुंदर बनाएं',
            'news_desc'           => 'नए कलेक्शन और विशेष मौसमी छूट के लिए ड्रीमशीट्स को सब्सक्राइब करें।',
            'news_placeholder'    => 'अपना ईमेल दर्ज करें',
            'news_btn'            => 'सब्सक्राइब करें',
            
            'footer_tagline'      => 'भारतीय घरों में शांत, बादल जैसी कोमलता लाने के लिए डिजाइन किया गया बेहतरीन कपास और लिनन बेडिंग।',
            'footer_collections'  => 'कलेक्शन',
            'footer_care'         => 'ग्राहक सेवा',
            'footer_about'        => 'ड्रीमशीट्स के बारे में',
            'footer_faq'          => 'अक्सर पूछे जाने वाले सवाल',
            'footer_shipping'     => 'शिपिंग नीति',
            'footer_returns'      => 'वापसी और रिफंड',
            'footer_privacy'      => 'गोपनीयता नीति',
            'footer_stay_inspired'=> 'प्रेरित रहें',
            'footer_news_note'    => 'नए सीजनल कॉटन ड्रॉप्स के लिए सब्सक्राइब करें।',
            'footer_join'         => 'जुड़ें',
            'footer_rights'       => 'सर्वाधिकार सुरक्षित।',
            'footer_contact_us'   => 'संपर्क करें',
            'footer_email_label'  => 'ई-मेल:',
            'footer_call_label'   => 'कॉल करें:',
            'footer_whatsapp_label'=> 'व्हाट्सएप करें:',
            'footer_address_label'=> 'पता:'
        ],

        // 3. TAMIL (TA)
        'ta' => [
            'change_language' => 'மொழியை மாற்றவும்',
            'learn_more'      => 'மேலும் அறிய',
            'nav_home'        => 'முகப்பு',
            'nav_shop'        => 'ஷாப்பிங்',
            'nav_sheets'      => 'படுக்கை விரிப்புகள்',
            'nav_duvet'       => 'துவே கவர்கள்',
            'nav_pillows'     => 'தலையணை உரைகள்',
            'nav_about'       => 'எங்களை பற்றி',
            'nav_blogs'       => 'வலைப்பதிவுகள்',
            'nav_account'     => 'கணக்கு',
            'nav_login_btn'   => 'உள்நுழைக',
            'nav_login'       => 'உள்நுழைக',
            'nav_signup'      => 'கணக்கை உருவாக்கு / பதிவுசெய்',
            'nav_my_profile'  => 'எனது சுயவிவரம்',
            'nav_my_orders'   => 'எனது ஆர்டர்கள்',
            'nav_logout'      => 'வெளியேறு',
            'login_welcome'   => 'ட்ரீம்ஷீட்ஸுக்கு வரவேற்கிறோம்',
            'login_subtext'   => 'கணக்கு மற்றும் ஆர்டர்களை அணுக',
            'nav_search'      => 'தேடு',
            'nav_wishlist'    => 'விருப்பங்கள்',
            'nav_bag'         => 'உங்கள் பை',
            'hero_title'      => 'உங்கள் அல்டிமேட்<br>படுக்கை மையம்',
            'hero_desc'       => 'மேகம் போன்ற மென்மையில் உறங்குங்கள், உங்கள் சரியான ஓய்வுக்கு பிரீமியம் விரிப்புகள்',
            'btn_shop_now'    => 'இப்போதே வாங்குங்கள்',
            'btn_view_sheets' => 'அனைத்து விரிப்புகளையும் காண்க',
            'btn_add_to_bag'  => 'பையில் சேர்க்கவும்',
            'btn_view_product'=> 'பொருளைக் காண்க',
            'btn_explore_col' => 'தொகுப்பை ஆராயுங்கள்',
            'estimated_total' => 'மதிப்பிடப்பட்ட மொத்தம்',
            'btn_checkout'    => 'பணம் செலுத்த தொடரவும்',
            'empty_bag'       => 'உங்கள் பை காலியாக உள்ளது',
            'search_placeholder' => 'தூய பருத்தி படுக்கை விரிப்புகளைத் தேடுங்கள்...',
            
            'cat_our_collections' => 'எங்கள் தொகுப்புகள்',
            'cat_shop_by'         => 'வகைகளின்படி',
            'cat_category'        => 'வாங்கவும்',
            'cat_subtitle'        => 'உங்கள் படுக்கையறைக்கு வசதி, நேர்த்தி மற்றும் அழகைக் கொண்டுவர வடிவமைக்கப்பட்ட படுக்கை விரிப்புகளைக் கண்டறியுங்கள்.',
            'cat_bedsheets'       => 'படுக்கை விரிப்பு தொகுப்பு',
            'cat_duvet_covers'    => 'துவே கவர்கள்',
            'cat_pillow_covers'   => 'தலையணை உரைகள்',
            'cat_linen_bedding'   => 'லினன் படுக்கை விரிப்புகள்',
            'cat_kids_bedding'    => 'குழந்தைகள் படுக்கை',
            'cat_all'             => 'அனைத்து படுக்கை தொகுப்புகள்',
            'products_count'      => '%d பொருட்கள்',
            'showing_products'    => '%d பிரத்யேக படுக்கை தயாரிப்புகள் காட்டப்படுகின்றன.',
            
            'sec_customer_favs'   => 'வாடிக்கையாளர் விருப்பங்கள்',
            'sec_bestsellers'     => 'அதிகம் விற்பனையாகும் படுக்கை விரிப்புகள்',
            'sec_view_all'        => 'அனைத்தையும் காண்க',
            'sec_plush_layers'    => 'மென்மையான மற்றும் சுவாசிக்கக்கூடிய அடுக்குகள்',
            'sec_tailored_finish' => 'நேர்த்தியான தையல்',
            'sec_temp_regulating'=> 'இயற்கையான வெப்பநிலை கட்டுப்பாடு',
            'sec_organic_cotton'  => 'மென்மையான இயற்கை பருத்தி',
            
            'badge_demo_preview'  => 'டெமோ முன்னோட்டம்',
            'badge_in_stock'      => 'இருப்பில் உள்ளது',
            'badge_options'       => 'தேர்வுகள்',
            'inclusive_taxes'     => 'அனைத்து வரிகளும் அடங்கும்',
            'select_size'         => 'மெத்தை அளவைத் தேர்ந்தெடுக்கவும்',
            'off_text'            => '%d%% தள்ளுபடி',
            
            'promo_1_title'       => 'ஆடம்பர விரிப்பு தொகுப்புகள்',
            'promo_1_desc'        => 'உங்கள் படுக்கையறைக்கு மேகம் போன்ற மென்மையைக் கொண்டு வாருங்கள்.',
            'promo_2_title'       => 'லினன் விரிப்புகளில் பெரும் தள்ளுபடி',
            'promo_2_desc'        => 'நீடித்து உழைக்கும் இயற்கை படுக்கை விரிப்புகளைக் கண்டறியுங்கள்.',
            'promo_1_badge'       => 'நேரடி 30% தள்ளுபடி',
            'promo_2_badge'       => 'நேரடி 25% தள்ளுபடி',
            
            'story_subtitle'      => 'எங்கள் பாரம்பரியம் மற்றும் கலை',
            'story_title'         => 'முழுமையான அமைதிக்கான எங்கள் பயணம்',
            'story_desc'          => 'அழகான படுக்கையறை மென்மையான வசதியில் இருந்து தொடங்குகிறது என்று நாங்கள் நம்புகிறோம்.',
            'story_btn'           => 'எங்கள் கதையைக் கண்டறியவும்',
            'why_subtitle'        => 'ட்ரீம்ஷீட்ஸ் வாக்குறுதி',
            'why_title'           => 'ட்ரீம்ஷீட்ஸை ஏன் தேர்வு செய்ய வேண்டும்?',
            'why_1_title'         => 'பிரீமியம் துணி தரம்',
            'why_1_desc'          => 'நீண்ட கால மென்மைக்காக நெய்யப்பட்ட பருத்தி மற்றும் லினன்.',
            'why_2_title'         => 'அழகிய வடிவமைப்புகள்',
            'why_2_desc'          => 'நவீன படுக்கையறைகளுக்கான காலத்தால் அழியாத நேர்த்தியான வடிவமைப்புகள்.',
            'why_3_title'         => 'பாதுகாப்பான கட்டணங்கள்',
            'why_3_desc'          => 'UPI, கார்டுகள் மற்றும் கேஷ் ஆன் டெலிவரியை ஆதரிக்கும் பாதுகாப்பான தளம்.',
            'why_4_title'         => 'நம்பகமான விநியோகம்',
            'why_4_desc'          => 'நேரடி கண்காணிப்புடன் இந்தியா முழுவதும் விரைவான விநியோகம்.',
            
            'news_subtitle'       => 'எங்கள் சமூகத்தில் இணையுங்கள்',
            'news_title'          => 'உங்கள் வீட்டை மேலும் அழகாக்குங்கள்',
            'news_desc'           => 'புதிய தயாரிப்புகள் மற்றும் பிரத்யேக தள்ளுபடிகளுக்கு குழுசேரவும்.',
            'news_placeholder'    => 'உங்கள் மின்னஞ்சலை உள்ளிடவும்',
            'news_btn'            => 'இணையுங்கள்',
            
            'footer_tagline'      => 'இந்திய வீடுகளுக்கு மேகம் போன்ற மென்மையை கொண்டு சேர்க்க வடிவமைக்கப்பட்ட படுக்கை விரிப்புகள்.',
            'footer_collections'  => 'தொகுப்புகள்',
            'footer_care'         => 'வாடிக்கையாளர் சேவை',
            'footer_about'        => 'ட்ரீம்ஷீட்ஸ் பற்றி',
            'footer_faq'          => 'அடிக்கடி கேட்கப்படும் கேள்விகள்',
            'footer_shipping'     => 'ஷிப்பிங் கொள்கை',
            'footer_returns'      => 'திருப்பி அனுப்புதல் & திரும்பப் பெறுதல்',
            'footer_privacy'      => 'தனியுரிமைக் கொள்கை',
            'footer_stay_inspired'=> 'இணைந்திருங்கள்',
            'footer_news_note'    => 'புதிய பருத்தி விரிப்புகளின் விவரங்களைப் பெற குழுசேரவும்.',
            'footer_join'         => 'சேரவும்',
            'footer_rights'       => 'அனைத்து உரிமைகளும் பாதுகாக்கப்பட்டவை.',
            'footer_contact_us'   => 'எங்களை தொடர்பு கொள்ள',
            'footer_email_label'  => 'மின்னஞ்சல்:',
            'footer_call_label'   => 'அழைக்க:',
            'footer_whatsapp_label'=> 'வாட்ஸ்அப்:',
            'footer_address_label'=> 'முகவரி:'
        ],

        // 4. TELUGU (TE)
        'te' => [
            'change_language' => 'భాషను మార్చండి',
            'learn_more'      => 'మరింత తెలుసుకోండి',
            'nav_home'        => 'హోమ్',
            'nav_shop'        => 'షాపింగ్',
            'nav_sheets'      => 'బెడ్‌షీట్లు',
            'nav_duvet'       => 'డువెట్ కవర్లు',
            'nav_pillows'     => 'దిండు కవర్లు',
            'nav_about'       => 'మా గురించి',
            'nav_blogs'       => 'బ్లాగులు',
            'nav_account'     => 'ఖాతా',
            'nav_login_btn'   => 'లాగిన్',
            'nav_login'       => 'లాగిన్',
            'nav_signup'      => 'ఖాతా తెరవండి / సైన్ అప్',
            'nav_my_profile'  => 'నా ప్రొఫైల్',
            'nav_my_orders'   => 'నా ఆర్డర్లు',
            'nav_logout'      => 'లాగౌట్',
            'login_welcome'   => 'డ్రీమ్‌షీట్స్‌కు స్వాగతం',
            'login_subtext'   => 'ఖాతా మరియు ఆర్డర్‌లను వీక్షించడానికి',
            'nav_search'      => 'శోధన',
            'nav_wishlist'    => 'ఇష్టాలు',
            'nav_bag'         => 'మీ బ్యాగ్',
            'hero_title'      => 'మీ అల్టిమేట్<br>బెడ్డింగ్ హబ్',
            'hero_desc'       => 'మేఘం లాంటి మృదుత్వంలో నిద్రించండి, మీ ప్రశాంత నిద్రకు ప్రీమియం షీట్లు',
            'btn_shop_now'    => 'ఇప్పుడే కొనండి',
            'btn_view_sheets' => 'అన్ని షీట్లు చూడండి',
            'btn_add_to_bag'  => 'బ్యాగ్‌కు జోడించండి',
            'btn_view_product'=> 'ఉత్పత్తి చూడండి',
            'btn_explore_col' => 'కలెక్షన్ చూడండి',
            'estimated_total' => 'అంచనా మొత్తం',
            'btn_checkout'    => 'చెక్‌అవుట్‌కు వెళ్లండి',
            'empty_bag'       => 'మీ బ్యాగ్ ఖాళీగా ఉంది',
            'search_placeholder' => 'స్వచ్ఛమైన కాటన్ బెడ్‌షీట్లు శోధించండి...',
            
            'cat_our_collections' => 'మా కలెక్షన్లు',
            'cat_shop_by'         => 'కేటగిరీల వారీగా',
            'cat_category'        => 'షాపింగ్ చేయండి',
            'cat_subtitle'        => 'మీ బెడ్‌రూమ్‌కు సౌకర్యం, చక్కదనం మరియు శైలిని అందించే అందమైన బెడ్డింగ్ ఉత్పత్తులను కనుగొనండి.',
            'cat_bedsheets'       => 'షీట్ సెట్లు',
            'cat_duvet_covers'    => 'డువెట్ కవర్లు',
            'cat_pillow_covers'   => 'దిండు కవర్లు',
            'cat_linen_bedding'   => 'లినెన్ బెడ్డింగ్',
            'cat_kids_bedding'    => 'పిల్లల బెడ్డింగ్',
            'cat_all'             => 'అన్ని బెడ్డింగ్ కలెక్షన్లు',
            'products_count'      => '%d ఉత్పత్తులు',
            'showing_products'    => '%d అందమైన బెడ్డింగ్ ఉత్పత్తులు చూపబడుతున్నాయి.',
            
            'sec_customer_favs'   => 'కస్టమర్ల ఇష్టాలు',
            'sec_bestsellers'     => 'అత్యధికంగా అమ్ముడవుతున్న బెడ్‌షీట్లు',
            'sec_view_all'        => 'అన్నీ చూడండి',
            'sec_plush_layers'    => 'మృదువైన మరియు శ్వాసించదగిన పొరలు',
            'sec_tailored_finish' => 'చక్కని కుట్టు ముగింపు',
            'sec_temp_regulating'=> 'సహజ ఉష్ణోగ్రత నియంత్రణ',
            'sec_organic_cotton'  => 'సున్నితమైన ఆర్గానిక్ కాటన్',
            
            'badge_demo_preview'  => 'డెమో ప్రివ్యూ',
            'badge_in_stock'      => 'స్టాక్‌లో ఉంది',
            'badge_options'       => 'ఎంపికలు',
            'inclusive_taxes'     => 'అన్ని పన్నులు చేర్చబడ్డాయి',
            'select_size'         => 'మ్యాట్రెస్ పరిమాణాన్ని ఎంచుకోండి',
            'off_text'            => '%d%% తగ్గింపు',
            
            'promo_1_title'       => 'లగ్జరీ షీట్ సెట్లు',
            'promo_1_desc'        => 'మీ బెడ్‌రూమ్‌కు మేఘం లాంటి మృదువైన సౌకర్యాన్ని తీసుకురండి.',
            'promo_2_title'       => 'లినెన్ షీట్లపై భారీ తగ్గింపు',
            'promo_2_desc'        => 'మన్నికైన సహజ బెడ్డింగ్ ఉత్పత్తులను కనుగొనండి.',
            'promo_1_badge'       => 'ఫ్లాట్ 30% తగ్గింపు',
            'promo_2_badge'       => 'ఫ్లాట్ 25% తగ్గింపు',
            
            'story_subtitle'      => 'మా వారసత్వం మరియు నైపుణ్యం',
            'story_title'         => 'పరిపూర్ణ సౌకర్యం కోసం మా ప్రయాణం',
            'story_desc'          => 'డ్రీమ్‌షీట్స్‌లో, అందమైన బెడ్‌రూమ్ అద్భుతమైన సౌకర్యంతో మొదలవుతుందని మేము నమ్ముతాము.',
            'story_btn'           => 'మా కథను తెలుసుకోండి',
            'why_subtitle'        => 'డ్రీమ్‌షీట్స్ వాగ్దానం',
            'why_title'           => 'డ్రీమ్‌షీట్స్‌ను ఎందుకు ఎంచుకోవాలి?',
            'why_1_title'         => 'ప్రీమియం ఫ్యాబ్రిక్ నాణ్యత',
            'why_1_desc'          => 'దీర్ఘకాలిక మృదుత్వం కోసం నేసిన కాటన్ మరియు లినెన్.',
            'why_2_title'         => 'అందమైన డిజైన్లు',
            'why_2_desc'          => 'ఆధునిక బెడ్‌రూమ్‌ల కోసం రూపొందించబడిన సహజ డిజైన్లు.',
            'why_3_title'         => 'సురక్షిత చెల్లింపులు',
            'why_3_desc'          => 'UPI, కార్డులు మరియు క్యాష్ ఆన్ డెలివరీకి సురక్షిత చెక్‌అవుట్.',
            'why_4_title'         => 'విశ్వసనీయ డెలివరీ',
            'why_4_desc'          => 'లైవ్ ట్రాకింగ్‌తో భారతదేశం అంతటా వేగవంతమైన డెలివరీ.',
            
            'news_subtitle'       => 'మా కమ్యూనిటీలో చేరండి',
            'news_title'          => 'మీ ఇంటిని మరింత అందంగా తీర్చిదిద్దుకోండి',
            'news_desc'           => 'కొత్త కలెక్షన్లు మరియు ప్రత్యేక ఆఫర్ల కోసం సబ్‌స్క్రైబ్ చేయండి.',
            'news_placeholder'    => 'మీ ఈమెయిల్ నమోదు చేయండి',
            'news_btn'            => 'సబ్‌స్క్రైబ్',
            
            'footer_tagline'      => 'భారతీయ గృహాలకు ప్రశాంతమైన, మేఘం లాంటి మృదుత్వాన్ని అందించే లగ్జరీ బెడ్డింగ్.',
            'footer_collections'  => 'కలెక్షన్లు',
            'footer_care'         => 'కస్టమర్ కేర్',
            'footer_about'        => 'డ్రీమ్‌షీట్స్ గురించి',
            'footer_faq'          => 'తరచుగా అడిగే ప్రశ్నలు',
            'footer_shipping'     => 'షిప్పింగ్ విధానం',
            'footer_returns'      => 'రిటర్న్స్ & రీఫండ్స్',
            'footer_privacy'      => 'గోప్యతా విధానం',
            'footer_stay_inspired'=> 'కనెక్ట్ అయి ఉండండి',
            'footer_news_note'    => 'కొత్త కాటన్ కలెక్షన్ అప్‌డేట్స్ కోసం సబ్‌స్క్రైబ్ చేయండి.',
            'footer_join'         => 'చేరండి',
            'footer_rights'       => 'అన్ని హక్కులు ప్రత్యేకించబడ్డాయి.',
            'footer_contact_us'   => 'మమ్మల్ని సంప్రదించండి',
            'footer_email_label'  => 'ఇ-మెయిల్:',
            'footer_call_label'   => 'కాల్ చేయండి:',
            'footer_whatsapp_label'=> 'వాట్సాప్ చేయండి:',
            'footer_address_label'=> 'చిరునామా:'
        ],

        // 5. MALAYALAM (ML)
        'ml' => [
            'change_language' => 'ഭാഷ മാറ്റുക',
            'learn_more'      => 'കൂടുതലറിയുക',
            'nav_home'        => 'ഹോം',
            'nav_shop'        => 'ഷോപ്പ്',
            'nav_sheets'      => 'ഷീറ്റുകൾ',
            'nav_duvet'       => 'ഡുവെറ്റ് കവറുകൾ',
            'nav_pillows'     => 'തലയിണ കവറുകൾ',
            'nav_about'       => 'ഞങ്ങളെക്കുറിച്ച്',
            'nav_blogs'       => 'ബ്ലോഗുകൾ',
            'nav_account'     => 'അക്കൗണ്ട്',
            'nav_login_btn'   => 'ലോഗിൻ',
            'nav_login'       => 'ലോഗിൻ',
            'nav_signup'      => 'അക്കൗണ്ട് ഉണ്ടാക്കൂ / സൈನ್ അപ്പ്',
            'nav_my_profile'  => 'എന്റെ പ്രൊഫൈൽ',
            'nav_my_orders'   => 'എന്റെ ഓർഡറുകൾ',
            'nav_logout'      => 'ലോഗ് ഔട്ട്',
            'login_welcome'   => 'ഡ്രീംഷീറ്റ്സിലേക്ക് സ്വാഗതം',
            'login_subtext'   => 'അക്കൗണ്ട് വിവരങ്ങൾക്കായി',
            'nav_search'      => 'തിരയുക',
            'nav_wishlist'    => 'പ്രിയപ്പെട്ടവ',
            'nav_bag'         => 'നിങ്ങളുടെ ബാഗ്',
            'hero_title'      => 'നിങ്ങളുടെ ആത്യന്തിക<br>ബെഡ്ഡിംഗ് ഹബ്ബ്',
            'hero_desc'       => 'മേഘം പോലെയുള്ള മൃദുത്വത്തിൽ ഉറങ്ങൂ, മികച്ച വിശ്രമത്തിന് പ്രീമിയം ഷീറ്റുകൾ',
            'btn_shop_now'    => 'ഇപ്പോൾ വാങ്ങുക',
            'btn_view_sheets' => 'എല്ലാ ഷീറ്റുകളും കാണുക',
            'btn_add_to_bag'  => 'ബാഗിലേക്ക് ചേർക്കുക',
            'btn_view_product'=> 'ഉൽപ്പന്നം കാണുക',
            'btn_explore_col' => 'കളക്ഷൻ കാണുക',
            'estimated_total' => 'ആകെ തുക',
            'btn_checkout'    => 'ചെക്ക്ഔട്ടിലേക്ക് പോകുക',
            'empty_bag'       => 'നിങ്ങളുടെ ബാഗ് ശൂന്യമാണ്',
            'search_placeholder' => 'കോട്ടൺ ബെഡ്ഷീറ്റുകൾ തിരയുക...',
            
            'cat_our_collections' => 'ഞങ്ങളുടെ കളക്ഷനുകൾ',
            'cat_shop_by'         => 'വിഭാഗങ്ങൾ തിരിച്ച്',
            'cat_category'        => 'ഷോപ്പ് ചെയ്യുക',
            'cat_subtitle'        => 'കിടപ്പുമുറിക്ക് സൗകര്യവും ഭംഗിയും നൽകുന്ന ബെഡ്ഡിംഗ് ഉൽപ്പന്നങ്ങൾ കണ്ടെത്തൂ.',
            'cat_bedsheets'       => 'ഷീറ്റ് സെറ്റുകൾ',
            'cat_duvet_covers'    => 'ഡുവെറ്റ് കവറുകൾ',
            'cat_pillow_covers'   => 'തലയിണ കവറുകൾ',
            'cat_linen_bedding'   => 'ലിനൻ ബെഡ്ഡിംഗ്',
            'cat_kids_bedding'    => 'കുട്ടികളുടെ ബെഡ്ഡിംഗ്',
            'cat_all'             => 'എല്ലാ ബെഡ്ഡിംഗ് കളക്ഷനുകളും',
            'products_count'      => '%d ഉൽപ്പന്നങ്ങൾ',
            'showing_products'    => '%d ഉൽപ്പന്നങ്ങൾ കാണിക്കുന്നു.',
            
            'sec_customer_favs'   => 'ഉപഭോക്താക്കളുടെ പ്രിയപ്പെട്ടവ',
            'sec_bestsellers'     => 'ഏറ്റവും കൂടുതൽ വിറ്റഴിക്കപ്പെടുന്ന ബെഡ്ഷീറ്റുകൾ',
            'sec_view_all'        => 'എല്ലാം കാണുക',
            'sec_plush_layers'    => 'മൃദുവായ പാളികൾ',
            'sec_tailored_finish' => 'മികച്ച തയ്യൽ',
            'sec_temp_regulating'=> 'സ്വാഭാവിക താപനില നിയന്ത്രണം',
            'sec_organic_cotton'  => 'ഓർഗാനിക് കോട്ടൺ',
            
            'badge_demo_preview'  => 'ഡെമോ പ്രിവ്യൂ',
            'badge_in_stock'      => 'സ്റ്റോക്കുണ്ട്',
            'badge_options'       => 'ഓപ്ഷനുകൾ',
            'inclusive_taxes'     => 'എല്ലാ നികുതികളും ഉൾപ്പെടെ',
            'select_size'         => 'വലിപ്പം തിരഞ്ഞെടുക്കുക',
            'off_text'            => '%d%% കിഴിവ്',
            
            'promo_1_title'       => 'ആഡംബര ഷീറ്റ് സെറ്റുകൾ',
            'promo_1_desc'        => 'കിടപ്പുമുറിയിലേക്ക് മേഘം പോലെയുള്ള മൃദുത്വം കൊണ്ടുവരൂ.',
            'promo_2_title'       => 'ലിനൻ ഷീറ്റുകളിൽ വലിയ കിഴിവ്',
            'promo_2_desc'        => 'ഈടുനിൽക്കുന്ന പ്രകൃതിദത്ത ബെഡ്ഡിംഗ് കണ്ടെത്തൂ.',
            'promo_1_badge'       => '30% കിഴിവ്',
            'promo_2_badge'       => '25% കിഴിവ്',
            
            'story_subtitle'      => 'ഞങ്ങളുടെ പാരമ്പര്യം',
            'story_title'         => 'പൂർണ്ണ വിശ്രമത്തിലേക്കുള്ള ഞങ്ങളുടെ യാത്ര',
            'story_desc'          => 'ഡ്രീംഷീറ്റ്സിൽ, മനോഹരമായ കിടപ്പുമുറി മികച്ച സുഖസൗകര്യങ്ങളിൽ നിന്നാണ് ആരംഭിക്കുന്നത് എന്ന് ഞങ്ങൾ വിശ്വസിക്കുന്നു.',
            'story_btn'           => 'ഞങ്ങളുടെ കഥ അറിയുക',
            'why_subtitle'        => 'ഡ്രീംഷീറ്റ്സ് വാഗ്ദാനം',
            'why_title'           => 'ഡ്രീംഷീറ്റ്സ് എന്തിന് തിരഞ്ഞെടുക്കണം?',
            'why_1_title'         => 'പ്രീമിയം തുണി ഗുണനിലവാരം',
            'why_1_desc'          => 'ഈടുനിൽക്കുന്ന മൃദുത്വത്തിനായി നെയ്ത ശുദ്ധ കോട്ടണും ലിനനും.',
            'why_2_title'         => 'മനോഹരമായ ഡിസൈനുകൾ',
            'why_2_desc'          => 'ആധുനിക കിടപ്പുമുറികൾക്ക് അനുയോജ്യമായ നിറങ്ങളും ഡിസൈനുകളും.',
            'why_3_title'         => 'സുരക്ഷിതമായ പെയ്‌മെന്റ്',
            'why_3_desc'          => 'UPI, കാർഡുകൾ, ക്യാഷ് ഓൺ ഡെലിവറി ലഭ്യമാണ്.',
            'why_4_title'         => 'വിശ്വസനീയമായ ഡെലിവറി',
            'why_4_desc'          => 'ഇന്ത്യയിലുടനീളം വേഗത്തിലുള്ള വിതരണം.',
            
            'news_subtitle'       => 'കമ്മ്യൂണിറ്റിയിൽ ചേരുക',
            'news_title'          => 'വീട് കൂടുതൽ മനോഹരമാക്കൂ',
            'news_desc'           => 'പുതിയ കളക്ഷനുകൾക്കായി സബ്‌സ്‌ക്രൈബ് ചെയ്യൂ.',
            'news_placeholder'    => 'ഇമെയിൽ നൽകുക',
            'news_btn'            => 'സബ്‌സ്‌ക്രൈബ്',
            
            'footer_tagline'      => 'ഇന്ത്യൻ വീടുകൾക്ക് മേഘം പോലുള്ള മൃദുത്വം നൽകുന്ന കിടക്കവിരികൾ.',
            'footer_collections'  => 'കളക്ഷനുകൾ',
            'footer_care'         => 'കസ്റ്റമർ കെയർ',
            'footer_about'        => 'ഞങ്ങളെക്കുറിച്ച്',
            'footer_faq'          => 'ചോദ്യോത്തരങ്ങൾ',
            'footer_shipping'     => 'ഷിപ്പിംഗ് നയം',
            'footer_returns'      => 'റീഫണ്ട് നയം',
            'footer_privacy'      => 'സ്വകാര്യതാ നയം',
            'footer_stay_inspired'=> 'കൂടെ നിൽക്കൂ',
            'footer_news_note'    => 'പുതിയ ഓഫറുകൾക്കായി സബ്‌സ്‌ക്രൈബ് ചെയ്യൂ.',
            'footer_join'         => 'ചേരൂ',
            'footer_rights'       => 'എല്ലാ അവകാശങ്ങളും നിക്ഷിപ്തം.',
            'footer_contact_us'   => 'ഞങ്ങളെ ബന്ധപ്പെടുക',
            'footer_email_label'  => 'ഇമെയിൽ:',
            'footer_call_label'   => 'വിളിക്കുക:',
            'footer_whatsapp_label'=> 'വാട്സാപ്പ്:',
            'footer_address_label'=> 'വിലാസം:'
        ],

        // 6. BENGALI (BN)
        'bn' => [
            'change_language' => 'ভাষা পরিবর্তন করুন',
            'learn_more'      => 'আরও জানুন',
            'nav_home'        => 'হোম',
            'nav_shop'        => 'শপ',
            'nav_sheets'      => 'বেডশীট',
            'nav_duvet'       => 'ডুভেট কভার',
            'nav_pillows'     => 'বালিশের কভার',
            'nav_about'       => 'আমাদের সম্পর্কে',
            'nav_blogs'       => 'ব্লগ',
            'nav_account'     => 'অ্যাকাউন্ট',
            'nav_login_btn'   => 'লগইন',
            'nav_login'       => 'লগইন',
            'nav_signup'      => 'অ্যাকাউন্ট তৈরি করুন / সাইন আপ',
            'nav_my_profile'  => 'আমার প্রোফাইল',
            'nav_my_orders'   => 'আমার অর্ডার',
            'nav_logout'      => 'লগআউট',
            'login_welcome'   => 'ড্রিমশিটসে স্বাগতম',
            'login_subtext'   => 'অ্যাকাউন্ট এবং অর্ডার দেখতে',
            'nav_search'      => 'অনুসন্ধান',
            'nav_wishlist'    => 'পছন্দের তালিকা',
            'nav_bag'         => 'আপনার ব্যাগ',
            'hero_title'      => 'আপনার চূড়ান্ত<br>বেডিং হাব',
            'hero_desc'       => 'মেঘের মতো নরম আরামে ঘুমান, আপনার নিখুঁত বিশ্রামের জন্য প্রিমিয়াম শিট',
            'btn_shop_now'    => 'এখনই কিনুন',
            'btn_view_sheets' => 'সব শিট দেখুন',
            'btn_add_to_bag'  => 'ব্যাগে যোগ করুন',
            'btn_view_product'=> 'পণ্য দেখুন',
            'btn_explore_col' => 'কালেকশন দেখুন',
            'estimated_total' => 'আনুমানিক মোট',
            'btn_checkout'    => 'চেকআউটে এগিয়ে যান',
            'empty_bag'       => 'আপনার ব্যাগ খালি',
            'search_placeholder' => 'বিশুদ্ধ সুতির বেডশীট খুঁজুন...',
            
            'cat_our_collections' => 'আমাদের কালেকশন',
            'cat_shop_by'         => 'বিভাগ অনুযায়ী',
            'cat_category'        => 'কেনাকাটা করুন',
            'cat_subtitle'        => 'আপনার শোবার ঘরের জন্য আরাম ও আভিজাত্য আনতে সুন্দর বেডিং সামগ্রী আবিষ্কার করুন।',
            'cat_bedsheets'       => 'শিট সেট',
            'cat_duvet_covers'    => 'ডুভেট কভার',
            'cat_pillow_covers'   => 'বালিশের কভার',
            'cat_linen_bedding'   => 'লিনেন বেডিং',
            'cat_kids_bedding'    => 'বাচ্চাদের বেডিং',
            'cat_all'             => 'সব বেডিং কালেকশন',
            'products_count'      => '%d পণ্য',
            'showing_products'    => '%d হস্তনির্মিত বেডিং পণ্য প্রদর্শিত হচ্ছে।',
            
            'sec_customer_favs'   => 'গ্রাহকদের পছন্দের',
            'sec_bestsellers'     => 'আমাদের সর্বাধিক বিক্রিত বেডশীট',
            'sec_view_all'        => 'সব দেখুন',
            'sec_plush_layers'    => 'নরম এবং আরামদায়ক স্তর',
            'sec_tailored_finish' => 'নিখুঁত ফিনিশ',
            'sec_temp_regulating'=> 'প্রাকৃতিক তাপমাত্রা নিয়ন্ত্রক',
            'sec_organic_cotton'  => 'কোমল জৈব তুলা',
            
            'badge_demo_preview'  => 'ডেমো পূর্বরূপ',
            'badge_in_stock'      => 'স্টকে আছে',
            'badge_options'       => 'বিকল্প',
            'inclusive_taxes'     => 'সকল কর সহ',
            'select_size'         => 'গদির মাপ নির্বাচন করুন',
            'off_text'            => '%d%% ছাড়',
            
            'promo_1_title'       => 'লাক্সারি শিট সেট',
            'promo_1_desc'        => 'শোবার ঘরে মেঘের মতো নরম আরাম নিয়ে আসুন।',
            'promo_2_title'       => 'লিনেন শিটে দারুণ ছাড়',
            'promo_2_desc'        => 'টেকসই প্রাকৃতিক বেডিং কালেকশন আবিষ্কার করুন।',
            'promo_1_badge'       => 'ফ্ল্যাট ৩০% ছাড়',
            'promo_2_badge'       => 'ফ্ল্যাট ২৫% ছাড়',
            
            'story_subtitle'      => 'আমাদের ঐতিহ্য',
            'story_title'         => 'নিখুঁত আরামের সন্ধানে আমাদের যাত্রা',
            'story_desc'          => 'ড্রিমশিটসে আমরা বিশ্বাস করি একটি সুন্দর শোবার ঘরের সূচনা হয় অসাধারণ আরাম দিয়ে।',
            'story_btn'           => 'আমাদের গল্প জানুন',
            'why_subtitle'        => 'ড্রিমশিটসের প্রতিশ্রুতি',
            'why_title'           => 'কেন ড্রিমশিটস বেছে নেবেন?',
            'why_1_title'         => 'প্রিমিয়াম কাপড়ের গুণমান',
            'why_1_desc'          => 'দীর্ঘস্থায়ী কোমলতার জন্য বোনা সূক্ষ্ম তুলা ও লিনেন।',
            'why_2_title'         => 'সুন্দর ডিজাইন',
            'why_2_desc'          => 'আধুনিক শোবার ঘরের জন্য প্রস্তুত প্রাকৃতিক নকশা।',
            'why_3_title'         => 'নিরাপদ পেমেন্ট',
            'why_3_desc'          => 'UPI, কার্ড এবং ক্যাশ অন ডেলিভারি সুবিধা।',
            'why_4_title'         => 'নির্ভরযোগ্য ডেলিভারি',
            'why_4_desc'          => 'সরাসরি ট্র্যাকিং সহ দ্রুত হোম ডেলিভারি।',
            
            'news_subtitle'       => 'আমাদের সাথে যুক্ত হন',
            'news_title'          => 'আপনার ঘরকে আরও সুন্দর করে তুলুন',
            'news_desc'           => 'নতুন কালেকশন ও বিশেষ ছাড়ের জন্য সাবস্ক্রাইব করুন।',
            'news_placeholder'    => 'আপনার ইমেইল লিখুন',
            'news_btn'            => 'যুক্ত হন',
            
            'footer_tagline'      => 'ভারতীয় বাড়ির জন্য মেঘের মতো নরম আরামদায়ক সুতি ও লিনেন বেডিং।',
            'footer_collections'  => 'কালেকশন',
            'footer_care'         => 'গ্রাহক সেবা',
            'footer_about'        => 'ড্রিমশিটস সম্পর্কে',
            'footer_faq'          => 'প্রশ্নোত্তর',
            'footer_shipping'     => 'ডেলিভারি নীতি',
            'footer_returns'      => 'ফেরত নীতি',
            'footer_privacy'      => 'গোপনীয়তা নীতি',
            'footer_stay_inspired'=> 'যুক্ত থাকুন',
            'footer_news_note'    => 'নতুন কটন কালেকশনের আপডেটের জন্য সাবস্ক্রাইব করুন।',
            'footer_join'         => 'যোগ দিন',
            'footer_rights'       => 'সর্বস্বত্ব সংরক্ষিত।',
            'footer_contact_us'   => 'যোগাযোগ করুন',
            'footer_email_label'  => 'ই-মেইল:',
            'footer_call_label'   => 'কল করুন:',
            'footer_whatsapp_label'=> 'হোয়াটসঅ্যাপ করুন:',
            'footer_address_label'=> 'ঠিকানা:'
        ],

        // 7. MARATHI (MR)
        'mr' => [
            'change_language' => 'भाषा बदला',
            'learn_more'      => 'अधिक जाणून घ्या',
            'nav_home'        => 'मुख्यपृष्ठ',
            'nav_shop'        => 'खरेदी',
            'nav_sheets'      => 'बेडशीट्स',
            'nav_duvet'       => 'डुव्हे कव्हर्स',
            'nav_pillows'     => 'उशांचे कव्हर्स',
            'nav_about'       => 'आमच्याबद्दल',
            'nav_blogs'       => 'ब्लॉग',
            'nav_account'     => 'खाते',
            'nav_login_btn'   => 'लॉगिन',
            'nav_login'       => 'लॉगिन',
            'nav_signup'      => 'खाते तयार करा / साइन अप',
            'nav_my_profile'  => 'माझे प्रोफाईल',
            'nav_my_orders'   => 'माझे ऑर्डर्स',
            'nav_logout'      => 'लॉगआउट',
            'login_welcome'   => 'ड्रीमशीट्समध्ये आपले स्वागत',
            'login_subtext'   => 'खाते आणि ऑर्डर पाहण्यासाठी',
            'nav_search'      => 'शोधा',
            'nav_wishlist'    => 'आवडते',
            'nav_bag'         => 'तुमची बॅग',
            'hero_title'      => 'तुमचे अंतिम<br>बेडिंग हब',
            'hero_desc'       => 'ढगासारख्या मऊ आरामात झोपा, तुमच्या परिपूर्ण विश्रांतीसाठी प्रीमियम शीट्स',
            'btn_shop_now'    => 'आता खरेदी करा',
            'btn_view_sheets' => 'सर्व शीट्स पहा',
            'btn_add_to_bag'  => 'बॅगमध्ये जोडा',
            'btn_view_product'=> 'उत्पादन पहा',
            'btn_explore_col' => 'कलेक्शन पहा',
            'estimated_total' => 'अंदाजे एकूण',
            'btn_checkout'    => 'चेकआउट करा',
            'empty_bag'       => 'तुमची बॅग रिकामी आहे',
            'search_placeholder' => 'शुद्ध सुती चादरी, डुव्हे कव्हर्स शोधा...',
            
            'cat_our_collections' => 'आमचे कलेक्शन',
            'cat_shop_by'         => 'कलेक्शननुसार',
            'cat_category'        => 'खरेदी करा',
            'cat_subtitle'        => 'तुमच्या बेडरूममध्ये आराम, सौंदर्य आणि शैली आणण्यासाठी तयार केलेले सुंदर बेडिंग उत्पादने शोधा.',
            'cat_bedsheets'       => 'शीट सेट्स',
            'cat_duvet_covers'    => 'डुव्हे कव्हर्स',
            'cat_pillow_covers'   => 'उशांचे कव्हर्स',
            'cat_linen_bedding'   => 'लिनन बेडिंग',
            'cat_kids_bedding'    => 'मुलांचे बेडिंग',
            'cat_all'             => 'सर्व बेडिंग कलेक्शन',
            'products_count'      => '%d उत्पादने',
            'showing_products'    => '%d अप्रतिम बेडिंग उत्पादने दाखवत आहोत.',
            
            'sec_customer_favs'   => 'ग्राहकांची पसंती',
            'sec_bestsellers'     => 'आमच्या सर्वाधिक विकल्या जाणाऱ्या बेडशीट्स',
            'sec_view_all'        => 'सर्व पहा',
            'sec_plush_layers'    => 'मऊ आणि आरामदायी थर',
            'sec_tailored_finish' => 'उत्तम फिनिश',
            'sec_temp_regulating'=> 'नैसर्गिक तापमान नियंत्रण',
            'sec_organic_cotton'  => 'मऊ सेंद्रिय कापूस',
            
            'badge_demo_preview'  => 'डेमो पूर्वावलोकन',
            'badge_in_stock'      => 'उपलब्ध आहे',
            'badge_options'       => 'पर्याय',
            'inclusive_taxes'     => 'सर्व कर समाविष्ट',
            'select_size'         => 'गादीचा आकार निवडा',
            'off_text'            => '%d%% सूट',
            
            'promo_1_title'       => 'लक्झरी शीट सेट्स',
            'promo_1_desc'        => 'तुमच्या बेडरूममध्ये ढगासारखा मऊ आराम आणा.',
            'promo_2_title'       => 'लिनन शीट्सवर मोठी सूट',
            'promo_2_desc'        => 'मऊ, टिकाऊ नैसर्गिक बेडिंगचा आनंद घ्या.',
            'promo_1_badge'       => 'फ्लॅट ३०% सूट',
            'promo_2_badge'       => 'फ्लॅट २५% सूट',
            
            'story_subtitle'      => 'आमचा वारसा आणि कला',
            'story_title'         => 'उत्कृष्ट आरामाचा आमचा प्रवास',
            'story_desc'          => 'ड्रीमशीट्समध्ये, आमचा विश्वास आहे की सुंदर बेडरूमची सुरुवात उत्कृष्ट आरामाने होते.',
            'story_btn'           => 'आमची गोष्ट जाणून घ्या',
            'why_subtitle'        => 'ड्रीमशीट्सचे वचन',
            'why_title'           => 'ड्रीमशीट्स का निवडावे?',
            'why_1_title'         => 'प्रीमियम कापड गुणवत्ता',
            'why_1_desc'          => 'दीर्घकाळ टिकणाऱ्या मऊपणासाठी विणलेला कापूस आणि लिनन.',
            'why_2_title'         => 'सुंदर डिझाईन्स',
            'why_2_desc'          => 'आधुनिक घरांसाठी आकर्षक आणि शांत रंगसंगती.',
            'why_3_title'         => 'सुरक्षित पेमेंट',
            'why_3_desc'          => 'UPI, कार्ड्स आणि कॅश ऑन डिलिव्हरीची सुरक्षित सुविधा.',
            'why_4_title'         => 'विश्वासार्ह डिलिव्हरी',
            'why_4_desc'          => 'लाईव्ह ट्रॅकिंगसह संपूर्ण भारतात वेगाने डिलिव्हरी.',
            
            'news_subtitle'       => 'आमच्याशी जोडले जा',
            'news_title'          => 'तुमचे घर अधिक सुंदर बनवा',
            'news_desc'           => 'नवीन कलेक्शन्स आणि खास ऑफर्ससाठी सबस्क्राईब करा.',
            'news_placeholder'    => 'तुमचा ईमेल टाका',
            'news_btn'            => 'सबस्क्राईब',
            
            'footer_tagline'      => 'भारतीय घरांसाठी ढगासारखा मऊ आराम देणारे सुती आणि लिनन बेडिंग.',
            'footer_collections'  => 'कलेक्शन',
            'footer_care'         => 'ग्राहक सेवा',
            'footer_about'        => 'ड्रीमशीट्सबद्दल',
            'footer_faq'          => 'वारंवार विचारले जाणारे प्रश्न',
            'footer_shipping'     => 'शिपिंग धोरण',
            'footer_returns'      => 'परतावा धोरण',
            'footer_privacy'      => 'गोपनीयता धोरण',
            'footer_stay_inspired'=> 'जोडले रहा',
            'footer_news_note'    => 'नवीन कॉटन ड्रॉप्सच्या माहितीसाठी सबस्क्राईब करा.',
            'footer_join'         => 'सामील व्हा',
            'footer_rights'       => 'सर्व हक्क राखीव.',
            'footer_contact_us'   => 'आमच्याशी संपर्क साधा',
            'footer_email_label'  => 'ई-मेल:',
            'footer_call_label'   => 'कॉल करा:',
            'footer_whatsapp_label'=> 'व्हॉट्सॲप करा:',
            'footer_address_label'=> 'पत्ता:'
        ]
    ];
}

/**
 * Translate string helper with fallback
 */
function t(string $key, ?string $default = null): string {
    $lang = getCurrentLanguage();
    $translations = getTranslations();

    if (isset($translations[$lang][$key])) {
        return $translations[$lang][$key];
    }
    if (isset($translations['en'][$key])) {
        return $translations['en'][$key];
    }
    return $default ?? $key;
}

/**
 * Product & Category Translations Dictionary (All 18 Catalog Products + Fabrics + Sizes)
 */
function getCatalogTranslations(): array {
    return [
        'kn' => [
            // Category handles
            'cat_bedsheets' => 'ಶೀಟ್ ಸೆಟ್‌ಗಳು',
            'cat_duvet-covers' => 'ದುವೆಟ್ ಕವರ್‌ಗಳು',
            'cat_pillow-covers' => 'ದಿಂಬಿನ ಚೀಲಗಳು',
            'cat_linen-bedding' => 'ಲಿನನ್ ಬೆಡ್ಡಿಂಗ್',
            'cat_kids-bedding' => 'ಮಕ್ಕಳ ಬೆಡ್ಡಿಂಗ್',
            'cat_all' => 'ಎಲ್ಲಾ ಬೆಡ್ಡಿಂಗ್ ಸಂಗ್ರಹಗಳು',

            // Bedsheets
            'Floral Cotton Bedsheet' => 'ಹೂವಿನ ಹತ್ತಿ ಬೆಡ್‌ಶೀಟ್',
            'Premium White Cotton Bedsheet' => 'ಪ್ರೀಮಿಯಂ ಬಿಳಿ ಹತ್ತಿ ಬೆಡ್‌ಶೀಟ್',
            'Luxury Beige Bedsheet Set' => 'ಐಷಾರಾಮಿ ಬೀಜ್ ಬೆಡ್‌ಶೀಟ್ ಸೆಟ್',
            'Royal Blue Printed Bedsheet' => 'ರಾಯಲ್ ಬ್ಲೂ ಪ್ರಿಂಟೆಡ್ ಬೆಡ್‌ಶೀಟ್',
            'Elegant Floral Bedsheet' => 'ಸೊಗಸಾದ ಹೂವಿನ ಬೆಡ್‌ಶೀಟ್',
            'Soft Pastel Bedsheet' => 'ಮೃದುವಾದ ಪ್ಯಾಸ್ಟೆಲ್ ಬೆಡ್‌ಶೀಟ್',

            // Duvet Covers
            'Soft Beige Duvet Cover' => 'ಮೃದುವಾದ ಬೀಜ್ ದುವೆಟ್ ಕವರ್',
            'White Luxury Duvet Set' => 'ಬಿಳಿ ಐಷಾರಾಮಿ ದುವೆಟ್ ಸೆಟ್',
            'Floral Duvet Cover' => 'ಹೂವಿನ ದುವೆಟ್ ಕವರ್',
            'Botanical Green Duvet Cover' => 'ಬೊಟಾನಿಕಲ್ ಗ್ರೀನ್ ದುವೆಟ್ ಕವರ್',
            'Minimalist Beige Duvet Set' => 'ಮಿನಿಮಲಿಸ್ಟ್ ಬೀಜ್ ದುವೆಟ್ ಸೆಟ್',

            // Pillowcases
            'Premium Cotton Pillowcase Set' => 'ಪ್ರೀಮಿಯಂ ಹತ್ತಿ ದಿಂಬಿನ ಚೀಲಗಳ ಸೆಟ್',
            'Satin Finish Pillowcases' => 'ಸ್ಯಾಟಿನ್ ಫಿನಿಶ್ ದಿಂಬಿನ ಚೀಲಗಳು',
            'Printed Pillowcase Pair' => 'ಪ್ರಿಂಟೆಡ್ ದಿಂಬಿನ ಚೀಲಗಳ ಜೋಡಿ',
            'White Cotton Pillowcase Pair' => 'ಬಿಳಿ ಹತ್ತಿ ದಿಂಬಿನ ಚೀಲಗಳ ಜೋಡಿ',
            'Striped Linen Pillow Covers' => 'ಪಟ್ಟೆಗಳ ಲಿನನ್ ದಿಂಬಿನ ಕವರ್‌ಗಳು',

            // Linen Bedding
            'Natural Linen Bedding Set' => 'ನೈಸರ್ಗಿಕ ಲಿನನ್ ಬೆಡ್ಡಿಂಗ್ ಸೆಟ್',
            'Premium White Linen Set' => 'ಪ್ರೀಮಿಯಂ ಬಿಳಿ ಲಿನನ್ ಸೆಟ್',
            'Beige Washed Linen Set' => 'ಬೀಜ್ ವಾಶ್ಡ್ ಲಿನನ್ ಸೆಟ್',
            'French Stonewashed Linen Sheet' => 'ಫ್ರೆಂಚ್ ಸ್ಟೋನ್-ವಾಶ್ಡ್ ಲಿನನ್ ಶೀಟ್',
            'Pure Linen Duvet Set' => 'ಶುದ್ಧ ಲಿನನ್ ದುವೆಟ್ ಸೆಟ್',

            // Kids Bedding
            'Cartoon Printed Kids Bedsheet' => 'ಕಾರ್ಟೂನ್ ಪ್ರಿಂಟೆಡ್ ಮಕ್ಕಳ ಬೆಡ್‌ಶೀಟ್',
            'Colourful Star Kids Bedding' => 'ವರ್ಣರಂಜಿತ ಸ್ಟಾರ್ ಮಕ್ಕಳ ಬೆಡ್ಡಿಂಗ್',
            'Cute Animal Print Bedsheet' => 'ಮುದ್ದಾದ ಪ್ರಾಣಿ ಪ್ರಿಂಟ್ ಬೆಡ್‌ಶೀಟ್',
            'Organic Cotton Clouds Bedsheet' => 'ಆರ್ಗ್ಯಾನಿಕ್ ಕಾಟನ್ ಕ್ಲೌಡ್ಸ್ ಬೆಡ್‌ಶೀಟ್',
            'Animal Print Kids Bedding Set' => 'ಪ್ರಾಣಿ ಪ್ರಿಂಟ್ ಮಕ್ಕಳ ಬೆಡ್ಡಿಂಗ್ ಸೆಟ್',

            // Fabrics
            '100% Cotton' => '100% ಶುದ್ಧ ಹತ್ತಿ',
            'Pure Cotton' => 'ಶುದ್ಧ ಹತ್ತಿ',
            'Combed Cotton' => 'ಬಾಚಿದ ಹತ್ತಿ',
            '100% Combed Cotton' => '100% ಬಾಚಿದ ಹತ್ತಿ',
            'Cotton Sateen' => 'ಕಾಟನ್ ಸ್ಯಾಟಿನ್',
            'Cotton Percale' => 'ಕಾಟನ್ ಪರ್ಕೇಲ್',
            'Organic Cotton' => 'ಸಾವಯವ ಹತ್ತಿ',
            'Long-Staple Cotton' => 'ಲಾಂಗ್-ಸ್ಟೇಪಲ್ ಕಾಟನ್',
            'Soft Cotton' => 'ಮೃದು ಹತ್ತಿ',
            'Stonewashed Linen' => 'ಸ್ಟೋನ್-ವಾಶ್ಡ್ ಲಿನನ್',
            'Pure Belgian Linen' => 'ಶುದ್ಧ ಬೆಲ್ಜಿಯನ್ ಲಿನನ್',
            'Organic Linen' => 'ಸಾವಯವ ಲಿನನ್',
            'Pure Linen' => 'ಶುದ್ಧ ಲಿನನ್',
            'Bedding' => 'ಬೆಡ್ಡಿಂಗ್',
            'Fine Bedding' => 'ಉತ್ತಮ ಬೆಡ್ಡಿಂಗ್',
            'Cotton' => 'ಹತ್ತಿ',
            'Linen' => 'ಲಿನನ್',

            // Sizes
            'Double' => 'ಡಬಲ್',
            'Queen'  => 'ಕ್ವೀನ್',
            'King'   => 'ಕಿಂಗ್',
            'Single' => 'ಸಿಂಗಲ್'
        ],
        'ta' => [
            'cat_bedsheets' => 'படுக்கை விரிப்பு தொகுப்பு',
            'cat_duvet-covers' => 'துவே கவர்கள்',
            'cat_pillow-covers' => 'தலையணை உரைகள்',
            'cat_linen-bedding' => 'லினன் படுக்கை விரிப்புகள்',
            'cat_kids-bedding' => 'குழந்தைகள் படுக்கை',
            'cat_all' => 'அனைத்து படுக்கை விரிப்புகள்',

            'Floral Cotton Bedsheet' => 'பூ வேலைப்பாடு பருத்தி விரிப்பு',
            'Premium White Cotton Bedsheet' => 'பிரிமீயம் வெள்ளை பருத்தி விரிப்பு',
            'Luxury Beige Bedsheet Set' => 'ஆடம்பர பெய்ஜ் விரிப்பு தொகுப்பு',
            'Royal Blue Printed Bedsheet' => 'ராயல் நீல அச்சிடப்பட்ட விரிப்பு',
            'Elegant Floral Bedsheet' => 'நேர்த்தியான மலர் படுக்கை விரிப்பு',
            'Soft Pastel Bedsheet' => 'மென்மையான வெளிர் நிற படுக்கை விரிப்பு',

            'Soft Beige Duvet Cover' => 'மென்மையான பெய்ஜ் துவே கவர்',
            'White Luxury Duvet Set' => 'வெள்ளை ஆடம்பர துவே தொகுப்பு',
            'Floral Duvet Cover' => 'மலர் துவே கவர்',
            'Botanical Green Duvet Cover' => 'பச்சை நிற துவே கவர்',
            'Minimalist Beige Duvet Set' => 'பெய்ஜ் துவே தொகுப்பு',

            'Premium Cotton Pillowcase Set' => 'பிரிமீயம் பருத்தி தலையணை உரை தொகுப்பு',
            'Satin Finish Pillowcases' => 'சாட்டின் ஃபினிஷ் தலையணை உரைகள்',
            'Printed Pillowcase Pair' => 'அச்சிடப்பட்ட தலையணை உரை ஜோடி',
            'White Cotton Pillowcase Pair' => 'வெள்ளை பருத்தி தலையணை உரை ஜோடி',
            'Striped Linen Pillow Covers' => 'கோடிட்ட லினன் தலையணை உரைகள்',

            'Natural Linen Bedding Set' => 'இயற்கை லினன் படுக்கை தொகுப்பு',
            'Premium White Linen Set' => 'பிரிமீயம் வெள்ளை லினன் தொகுப்பு',
            'Beige Washed Linen Set' => 'பெய்ஜ் வாஷ்டு லினன் தொகுப்பு',
            'French Stonewashed Linen Sheet' => 'பிரெஞ்சு லினன் விரிப்பு',
            'Pure Linen Duvet Set' => 'தூய லினன் துவே தொகுப்பு',

            'Cartoon Printed Kids Bedsheet' => 'கார்ட்டூன் பிரிண்ட் குழந்தைகள் படுக்கை விரிப்பு',
            'Colourful Star Kids Bedding' => 'வண்ண நட்சத்திர குழந்தைகள் படுக்கை',
            'Cute Animal Print Bedsheet' => 'அழகான விலங்கு அச்சிடப்பட்ட படுக்கை விரிப்பு',
            'Organic Cotton Clouds Bedsheet' => 'இயற்கை பருத்தி மேக விரிப்பு',
            'Animal Print Kids Bedding Set' => 'குழந்தைகளுக்கான படுக்கை தொகுப்பு',

            '100% Cotton' => '100% தூய பருத்தி',
            'Pure Cotton' => 'தூய பருத்தி',
            'Combed Cotton' => 'பருத்தி',
            '100% Combed Cotton' => '100% பருத்தி',
            'Cotton Sateen' => 'காட்டன் சாட்டின்',
            'Cotton Percale' => 'காட்டன் பெர்கேல்',
            'Organic Cotton' => 'இயற்கை பருத்தி',
            'Long-Staple Cotton' => 'நீண்ட இழை பருத்தி',
            'Soft Cotton' => 'மென்மையான பருத்தி',
            'Stonewashed Linen' => 'ஸ்டோன்வாஷ்டு லினன்',
            'Pure Belgian Linen' => 'தூய பெல்ஜியன் லினன்',
            'Organic Linen' => 'இயற்கை லினன்',
            'Pure Linen' => 'தூய லினன்',
            'Bedding' => 'படுக்கை விரிப்பு',
            'Fine Bedding' => 'உயர்தர படுக்கை விரிப்பு',
            'Cotton' => 'பருத்தி',
            'Linen' => 'லினன்',

            'Double' => 'டபுள்',
            'Queen'  => 'குயின்',
            'King'   => 'கிங்',
            'Single' => 'சிங்கிள்'
        ],
        'hi' => [
            'cat_bedsheets' => 'चादर सेट',
            'cat_duvet-covers' => 'रजाई कवर',
            'cat_pillow-covers' => 'तकिया कवर',
            'cat_linen-bedding' => 'लिनन बेडिंग',
            'cat_kids-bedding' => 'बच्चों की बेडिंग',
            'cat_all' => 'सभी बेडिंग कलेक्शन',

            'Floral Cotton Bedsheet' => 'फ्लोरल कॉटन बेडशीट',
            'Premium White Cotton Bedsheet' => 'प्रीमियम सफेद कॉटन बेडशीट',
            'Luxury Beige Bedsheet Set' => 'लक्जरी बेज बेडशीट सेट',
            'Royal Blue Printed Bedsheet' => 'रॉयल ब्लू प्रिंटेड बेडशीट',
            'Elegant Floral Bedsheet' => 'सुरुचिपूर्ण फ्लोरल बेडशीट',
            'Soft Pastel Bedsheet' => 'मुलायम पेस्टल बेडशीट',

            'Soft Beige Duvet Cover' => 'मुलायम बेज डुवेट कवर',
            'White Luxury Duvet Set' => 'सफेद लक्जरी डुवेट सेट',
            'Floral Duvet Cover' => 'फ्लोरल डुवेट कवर',
            'Botanical Green Duvet Cover' => 'बॉटनिकल ग्रीन डुवेट कवर',
            'Minimalist Beige Duvet Set' => 'मिनिमलिस्ट बेज डुवेट सेट',

            'Premium Cotton Pillowcase Set' => 'प्रीमियम कॉटन तकिया कवर सेट',
            'Satin Finish Pillowcases' => 'साटन फिनिश तकिया कवर',
            'Printed Pillowcase Pair' => 'प्रिंटेड तकिया कवर जोड़ी',
            'White Cotton Pillowcase Pair' => 'सफेद कॉटन तकिया कवर जोड़ी',
            'Striped Linen Pillow Covers' => 'धारीदार लिनन तकिया कवर',

            'Natural Linen Bedding Set' => 'नेचुरल लिनन बेडिंग सेट',
            'Premium White Linen Set' => 'प्रीमियम सफेद लिनन सेट',
            'Beige Washed Linen Set' => 'बेज वॉश्ड लिनन सेट',
            'French Stonewashed Linen Sheet' => 'फ्रेंच स्टोनवॉश लिनन शीट',
            'Pure Linen Duvet Set' => 'शुद्ध लिनन डुवेट सेट',

            'Cartoon Printed Kids Bedsheet' => 'कार्टून प्रिंटेड किड्स बेडशीट',
            'Colourful Star Kids Bedding' => 'कलरफुल स्टार किड्स बेडिंग',
            'Cute Animal Print Bedsheet' => 'क्यूट एनिमल प्रिंट बेडशीट',
            'Organic Cotton Clouds Bedsheet' => 'ऑर्गेनिक कॉटन क्लाउड्स बेडशीट',
            'Animal Print Kids Bedding Set' => 'एनिमल प्रिंट किड्स बेडिंग सेट',

            '100% Cotton' => '100% शुद्ध कपास',
            'Pure Cotton' => 'शुद्ध कॉटन',
            'Combed Cotton' => 'कंघीदार कपास',
            '100% Combed Cotton' => '100% कंघीदार कपास',
            'Cotton Sateen' => 'कॉटन साटन',
            'Cotton Percale' => 'कॉटन पर्केल',
            'Organic Cotton' => 'जैविक कपास',
            'Long-Staple Cotton' => 'लॉन्ग-स्टेपल कॉटन',
            'Soft Cotton' => 'मुलायम कॉटन',
            'Stonewashed Linen' => 'स्टोनवॉश लिनन',
            'Pure Belgian Linen' => 'शुद्ध बेल्जियन लिनन',
            'Organic Linen' => 'जैविक लिनन',
            'Pure Linen' => 'शुद्ध लिनन',
            'Bedding' => 'बेडिंग',
            'Fine Bedding' => 'उत्कृष्ट बेडिंग',
            'Cotton' => 'कॉटन',
            'Linen' => 'लिनन',

            'Double' => 'डबल',
            'Queen'  => 'क्वीन',
            'King'   => 'किंग',
            'Single' => 'सिंगल'
        ],
        'te' => [
            'cat_bedsheets' => 'షీట్ సెట్లు',
            'cat_duvet-covers' => 'డువెట్ కవర్లు',
            'cat_pillow-covers' => 'దిండు కవర్లు',
            'cat_linen-bedding' => 'లినెన్ బెడ్డింగ్',
            'cat_kids-bedding' => 'పిల్లల బెడ్డింగ్',
            'cat_all' => 'అన్ని బెడ్డింగ్ కలెక్షన్స్',

            'Floral Cotton Bedsheet' => 'పూల కాటన్ బెడ్‌షీట్',
            'Premium White Cotton Bedsheet' => 'ప్రీమియం వైట్ కాటన్ బెడ్‌షీట్',
            'Luxury Beige Bedsheet Set' => 'లగ్జరీ బీజ్ బెడ్‌షీట్ సెట్',
            'Royal Blue Printed Bedsheet' => 'రాయల్ బ్లూ ప్రింటెడ్ బెడ్‌షీట్',
            'Elegant Floral Bedsheet' => 'సొగసైన పూల బెడ్‌షీట్',
            'Soft Pastel Bedsheet' => 'మృదువైన పాస్టెల్ బెడ్‌షీట్',

            'Soft Beige Duvet Cover' => 'మృదువైన బీజ్ డువెట్ కవర్',
            'White Luxury Duvet Set' => 'వైట్ లగ్జరీ డువెట్ సెట్',
            'Floral Duvet Cover' => 'పూల డువెట్ కవర్',
            'Botanical Green Duvet Cover' => 'బొటానికల్ గ్రీన్ డువెట్ కవర్',
            'Minimalist Beige Duvet Set' => 'మినిమలిస్ట్ బీజ్ డువెట్ సెట్',

            'Premium Cotton Pillowcase Set' => 'ప్రీమియం కాటన్ పిల్లోకేస్ సెట్',
            'Satin Finish Pillowcases' => 'శాటిన్ ఫినిష్ పిల్లోకేస్‌లు',
            'Printed Pillowcase Pair' => 'ప్రింటెడ్ పిల్లోకేస్ జత',
            'White Cotton Pillowcase Pair' => 'వైట్ కాటన్ పిల్లోకేస్ జత',
            'Striped Linen Pillow Covers' => 'గీతల లినెన్ పిల్లో కవర్లు',

            'Natural Linen Bedding Set' => 'సహజ లినెన్ బెడ్డింగ్ సెట్',
            'Premium White Linen Set' => 'ప్రీమియం వైట్ లినెన్ సెట్',
            'Beige Washed Linen Set' => 'బీజ్ వాష్డ్ లినెన్ సెట్',
            'French Stonewashed Linen Sheet' => 'ఫ్రెంచ్ లినెన్ షీట్',
            'Pure Linen Duvet Set' => 'ప్యూర్ లినెన్ డువెట్ సెట్',

            'Cartoon Printed Kids Bedsheet' => 'కార్టూన్ ప్రింటెడ్ కిడ్స్ బెడ్‌షీట్',
            'Colourful Star Kids Bedding' => 'రంగురంగుల స్టార్ కిడ్స్ బెడ్డింగ్',
            'Cute Animal Print Bedsheet' => 'ముద్దుల యానిమల్ ప్రింట్ బెడ్‌షీట్',
            'Organic Cotton Clouds Bedsheet' => 'ఆర్గానిక్ కాటన్ క్లౌడ్స్ బెడ్‌షీట్',
            'Animal Print Kids Bedding Set' => 'యానిమల్ ప్రింట్ కిడ్స్ బెడ్డింగ్ సెట్',

            '100% Cotton' => '100% స్వచ్ఛమైన కాటన్',
            'Pure Cotton' => 'ప్యూర్ కాటన్',
            'Combed Cotton' => 'దువ్విన కాటన్',
            '100% Combed Cotton' => '100% దువ్విన కాటన్',
            'Cotton Sateen' => 'కాటన్ శాటిన్',
            'Cotton Percale' => 'కాటన్ పెర్కేల్',
            'Organic Cotton' => 'ఆర్గానిక్ కాటన్',
            'Long-Staple Cotton' => 'లాంగ్-స్టేపుల్ కాటన్',
            'Soft Cotton' => 'మృదువైన కాటన్',
            'Stonewashed Linen' => 'స్టోన్‌వాష్డ్ లినెన్',
            'Pure Belgian Linen' => 'ప్యూర్ బెల్జియన్ లినెన్',
            'Organic Linen' => 'ఆర్గానిక్ లినెన్',
            'Pure Linen' => 'ప్యూర్ లినెన్',
            'Bedding' => 'బెడ్డింగ్',
            'Fine Bedding' => 'ఫైన్ బెడ్డింగ్',
            'Cotton' => 'కాటన్',
            'Linen' => 'లినెన్',

            'Double' => 'డబుల్',
            'Queen'  => 'క్వీన్',
            'King'   => 'కింగ్',
            'Single' => 'సింగిల్'
        ],
        'ml' => [
            'cat_bedsheets' => 'ഷീറ്റ് സെറ്റുകൾ',
            'cat_duvet-covers' => 'ഡുവെറ്റ് കവറുകൾ',
            'cat_pillow-covers' => 'തലയിണ കവറുകൾ',
            'cat_linen-bedding' => 'ലിനൻ ബെഡ്ഡിംഗ്',
            'cat_kids-bedding' => 'കുട്ടികളുടെ ബെഡ്ഡിംഗ്',
            'cat_all' => 'എല്ലാ ബെഡ്ഡിംഗ് ശേഖരങ്ങളും',

            'Floral Cotton Bedsheet' => 'ഫ്ലോറൽ കോട്ടൺ ബെഡ്ഷീറ്റ്',
            'Premium White Cotton Bedsheet' => 'പ്രീമിയം വൈറ്റ് കോട്ടൺ ബെഡ്ഷീറ്റ്',
            'Luxury Beige Bedsheet Set' => 'ലക്ഷ്വറി ബീജ് ബെഡ്ഷീറ്റ് സെറ്റ്',
            'Royal Blue Printed Bedsheet' => 'റോയൽ ബ്ലൂ പ്രിന്റഡ് ബെഡ്ഷീറ്റ്',
            'Elegant Floral Bedsheet' => 'ആകർഷകമായ ഫ്ലോറൽ ബെഡ്ഷീറ്റ്',
            'Soft Pastel Bedsheet' => 'മൃദുവായ പാസ്റ്റൽ ബെഡ്ഷീറ്റ്',

            'Soft Beige Duvet Cover' => 'മൃദുവായ ബീജ് ഡുവെറ്റ് കവർ',
            'White Luxury Duvet Set' => 'വൈറ്റ് ലക്ഷ്വറി ഡുവെറ്റ് സെറ്റ്',
            'Floral Duvet Cover' => 'ഫ്ലോറൽ ഡുവെറ്റ് കവർ',
            'Botanical Green Duvet Cover' => 'ബൊട്ടാണിക്കൽ ഗ്രീൻ ഡുവെറ്റ് കവർ',
            'Minimalist Beige Duvet Set' => 'മിനിമലിസ്റ്റ് ബീജ് ഡുവെറ്റ് സെറ്റ്',

            'Premium Cotton Pillowcase Set' => 'പ്രീമിയം കോട്ടൺ തലയിണ കവർ സെറ്റ്',
            'Satin Finish Pillowcases' => 'സാറ്റിൻ ഫിനിഷ് തലയിണ കവറുകൾ',
            'Printed Pillowcase Pair' => 'പ്രിന്റഡ് തലയിണ കവർ ജോഡി',
            'White Cotton Pillowcase Pair' => 'വെള്ള കോട്ടൺ തലയിണ കവർ ജോഡി',
            'Striped Linen Pillow Covers' => 'വരകളുള്ള ലിനൻ തലയിണ കവറുകൾ',

            'Natural Linen Bedding Set' => 'സ്വാഭാവിക ലിനൻ ബെഡ്ഡിംഗ് സെറ്റ്',
            'Premium White Linen Set' => 'പ്രീമിയം വൈറ്റ് ലിനൻ സെറ്റ്',
            'Beige Washed Linen Set' => 'ബീജ് വാഷ്ഡ് ലിനൻ സെറ്റ്',
            'French Stonewashed Linen Sheet' => 'ഫ്രഞ്ച് ലിനൻ ഷീറ്റ്',
            'Pure Linen Duvet Set' => 'പ്യുവർ ലിനൻ ഡുവെറ്റ് സെറ്റ്',

            'Cartoon Printed Kids Bedsheet' => 'കാർട്ടൂൺ പ്രിന്റഡ് കിഡ്സ് ബെഡ്ഷീറ്റ്',
            'Colourful Star Kids Bedding' => 'വർണ്ണാഭമായ സ്റ്റാർ കിഡ്സ് ബെഡ്ഡിംഗ്',
            'Cute Animal Print Bedsheet' => 'ക്യൂട്ട് ആനിമൽ പ്രിന്റ് ബെഡ്ഷീറ്റ്',
            'Organic Cotton Clouds Bedsheet' => 'ഓർഗാനിക് കോട്ടൺ ക്ലൗഡ്സ് ബെഡ്ഷീറ്റ്',
            'Animal Print Kids Bedding Set' => 'ആനിമൽ പ്രിന്റ് കിഡ്സ് ബെഡ്ഡിംഗ് സെറ്റ്',

            '100% Cotton' => '100% ശുദ്ധ കോട്ടൺ',
            'Pure Cotton' => 'പ്യുവർ കോട്ടൺ',
            'Combed Cotton' => 'കോംബ്ഡ് കോട്ടൺ',
            '100% Combed Cotton' => '100% കോംബ്ഡ് കോട്ടൺ',
            'Cotton Sateen' => 'കോട്ടൺ സാറ്റിൻ',
            'Cotton Percale' => 'കോട്ടൺ പെർക്കേൽ',
            'Organic Cotton' => 'ഓർഗാനിക് കോട്ടൺ',
            'Long-Staple Cotton' => 'ലോംഗ്-സ്റ്റേപ്പിൾ കോട്ടൺ',
            'Soft Cotton' => 'മൃദു കോട്ടൺ',
            'Stonewashed Linen' => 'സ്റ്റോൺവാഷ്ഡ് ലിനൻ',
            'Pure Belgian Linen' => 'പ്യുവർ ബെൽജിയൻ ലിനൻ',
            'Organic Linen' => 'ഓർഗാനിക് ലിനൻ',
            'Pure Linen' => 'പ്യുവർ ലിനൻ',
            'Bedding' => 'ബെഡ്ഡിംഗ്',
            'Fine Bedding' => 'ഫൈൻ ബെഡ്ഡിംഗ്',
            'Cotton' => 'കോട്ടൺ',
            'Linen' => 'ലിനൻ',

            'Double' => 'ഡബിൾ',
            'Queen'  => 'ക്വീൻ',
            'King'   => 'കിംഗ്',
            'Single' => 'സിംഗിൾ'
        ],
        'bn' => [
            'cat_bedsheets' => 'শিট সেট',
            'cat_duvet-covers' => 'ডুভেট কভার',
            'cat_pillow-covers' => 'বালিশের কভার',
            'cat_linen-bedding' => 'লিনেন বেডিং',
            'cat_kids-bedding' => 'বাচ্চাদের বেডিং',
            'cat_all' => 'সমস্ত বেডিং কালেকশন',

            'Floral Cotton Bedsheet' => 'ফ্লোরাল কটন বেডশীট',
            'Premium White Cotton Bedsheet' => 'প্রিমিয়াম সাদা কটন বেডশীট',
            'Luxury Beige Bedsheet Set' => 'লাক্সারি বেইজ বেডশীট সেট',
            'Royal Blue Printed Bedsheet' => 'রয়্যাল ব্লু প্রিন্টেড বেডশীট',
            'Elegant Floral Bedsheet' => 'মার্জিত ফ্লোরাল বেডশীট',
            'Soft Pastel Bedsheet' => 'নরম প্যাসটেল বেডশীট',

            'Soft Beige Duvet Cover' => 'নরম বেইজ ডুভেট কভার',
            'White Luxury Duvet Set' => 'সাদা লাক্সারি ডুভেট সেট',
            'Floral Duvet Cover' => 'ফ্লোরাল ডুভেট কভার',
            'Botanical Green Duvet Cover' => 'বোটানিক্যাল গ্রিন ডুভেট কভার',
            'Minimalist Beige Duvet Set' => 'মিনিমালিস্ট বেইজ ডুভেট সেট',

            'Premium Cotton Pillowcase Set' => 'প্রিমিয়াম কটন বালিশের কভার সেট',
            'Satin Finish Pillowcases' => 'সাটিন ফিনিশ বালিশের কভার',
            'Printed Pillowcase Pair' => 'প্রিন্টেড পিলোকভার জোড়া',
            'White Cotton Pillowcase Pair' => 'সাদা কটন পিলোকভার জোড়া',
            'Striped Linen Pillow Covers' => 'ডোরাকাটা লিনেন বালিশের কভার',

            'Natural Linen Bedding Set' => 'প্রাকৃতিক লিনেন বেডিং সেট',
            'Premium White Linen Set' => 'প্রিমিয়াম সাদা লিনেন সেট',
            'Beige Washed Linen Set' => 'বেইজ ওয়াশড লিনেন সেট',
            'French Stonewashed Linen Sheet' => 'ফ্রেঞ্চ লিনেন শিট',
            'Pure Linen Duvet Set' => 'খাঁটি লিনেন ডুভেট সেট',

            'Cartoon Printed Kids Bedsheet' => 'কার্টুন প্রিন্টেড কিডস বেডশীট',
            'Colourful Star Kids Bedding' => 'রঙিন স্টার কিডস বেডিং',
            'Cute Animal Print Bedsheet' => 'কিউট অ্যানিম্যাল প্রিন্ট বেডশীট',
            'Organic Cotton Clouds Bedsheet' => 'অর্গানিক কটন ক্লাউডস বেডশীট',
            'Animal Print Kids Bedding Set' => 'অ্যানিম্যাল প্রিন্ট কিডস বেডিং সেট',

            '100% Cotton' => '১০০% খাঁটি তুলা',
            'Pure Cotton' => 'খাঁটি কটন',
            'Combed Cotton' => 'কম্বড কটন',
            '100% Combed Cotton' => '১০০% কম্বড কটন',
            'Cotton Sateen' => 'কটন সাটিন',
            'Cotton Percale' => 'কটন পারকেল',
            'Organic Cotton' => 'জৈব তুলা',
            'Long-Staple Cotton' => 'লং-স্টেপল কটন',
            'Soft Cotton' => 'নরম কটন',
            'Stonewashed Linen' => 'স্টোনওয়াশড লিনেন',
            'Pure Belgian Linen' => 'খাঁটি বেলজিয়ান লিনেন',
            'Organic Linen' => 'জৈব লিনেন',
            'Pure Linen' => 'খাঁটি লিনেন',
            'Bedding' => 'বেডিং',
            'Fine Bedding' => 'ফাইন বেডিং',
            'Cotton' => 'কটন',
            'Linen' => 'লিনেন',

            'Double' => 'ডাবল',
            'Queen'  => 'কুইন',
            'King'   => 'কিং',
            'Single' => 'সিঙ্গেল'
        ],
        'mr' => [
            'cat_bedsheets' => 'शीट सेट्स',
            'cat_duvet-covers' => 'डुव्हे कव्हर्स',
            'cat_pillow-covers' => 'उशांचे कव्हर्स',
            'cat_linen-bedding' => 'लिनन बेडिंग',
            'cat_kids-bedding' => 'मुलांचे बेडिंग',
            'cat_all' => 'सर्व बेडिंग कलेक्शन्स',

            'Floral Cotton Bedsheet' => 'फ्लोरल कॉटन बेडशीट',
            'Premium White Cotton Bedsheet' => 'प्रीमियम पांढरी कॉटन बेडशीट',
            'Luxury Beige Bedsheet Set' => 'लक्झरी बेज बेडशीट सेट',
            'Royal Blue Printed Bedsheet' => 'रॉयल ब्लू प्रिंटेड बेडशीट',
            'Elegant Floral Bedsheet' => 'मोहक फ्लोरल बेडशीट',
            'Soft Pastel Bedsheet' => 'मऊ पेस्टल बेडशीट',

            'Soft Beige Duvet Cover' => 'मऊ बेज डुव्हे कव्हर',
            'White Luxury Duvet Set' => 'पांढरा लक्झरी डुव्हे सेट',
            'Floral Duvet Cover' => 'फ्लोरल डुव्हे कव्हर',
            'Botanical Green Duvet Cover' => 'हिरवे डुव्हे कव्हर',
            'Minimalist Beige Duvet Set' => 'मिनिमलिस्ट बेज डुव्हे सेट',

            'Premium Cotton Pillowcase Set' => 'प्रीमियम कॉटन उशांचे कव्हर सेट',
            'Satin Finish Pillowcases' => 'साटन फिनिश उशांची कव्हर्स',
            'Printed Pillowcase Pair' => 'प्रिंटेड उशांची कव्हर जोडी',
            'White Cotton Pillowcase Pair' => 'पांढरी कॉटन उशांची कव्हर जोडी',
            'Striped Linen Pillow Covers' => 'रेषांची लिनन उशांची कव्हर्स',

            'Natural Linen Bedding Set' => 'नैसर्गिक लिनन बेडिंग सेट',
            'Premium White Linen Set' => 'प्रीमियम पांढरा लिनन सेट',
            'Beige Washed Linen Set' => 'बेज वॉश लिनन सेट',
            'French Stonewashed Linen Sheet' => 'फ्रेंच लिनन शीट',
            'Pure Linen Duvet Set' => 'प्युअर लिनन डुव्हे सेट',

            'Cartoon Printed Kids Bedsheet' => 'कार्टून प्रिंटेड मुलांची बेडशीट',
            'Colourful Star Kids Bedding' => 'रंगीबेरंगी स्टार मुलांचे बेडिंग',
            'Cute Animal Print Bedsheet' => 'क्यूट अ‍ॅनिमल प्रिंट बेडशीट',
            'Organic Cotton Clouds Bedsheet' => 'ऑरगॅनिक कॉटन क्लाउड्स बेडशीट',
            'Animal Print Kids Bedding Set' => 'अ‍ॅनिमल प्रिंट मुलांचा बेडिंग सेट',

            '100% Cotton' => '१००% शुद्ध कापूस',
            'Pure Cotton' => 'शुद्ध कॉटन',
            'Combed Cotton' => 'कोम्बड कॉटन',
            '100% Combed Cotton' => '१००% कोम्बड कॉटन',
            'Cotton Sateen' => 'कॉटन साटन',
            'Cotton Percale' => 'कॉटन परकेल',
            'Organic Cotton' => 'सेंद्रिय कापूस',
            'Long-Staple Cotton' => 'लांब-स्टेपल कॉटन',
            'Soft Cotton' => 'मऊ कॉटन',
            'Stonewashed Linen' => 'स्टोनवॉश लिनन',
            'Pure Belgian Linen' => 'शुद्ध बेल्जियन लिनन',
            'Organic Linen' => 'सेंद्रिय लिनन',
            'Pure Linen' => 'प्युअर लिनन',
            'Bedding' => 'बेडिंग',
            'Fine Bedding' => 'फाईन बेडिंग',
            'Cotton' => 'कॉटन',
            'Linen' => 'लिनन',

            'Double' => 'डबल',
            'Queen'  => 'क्वीन',
            'King'   => 'किंग',
            'Single' => 'सिंगल'
        ]
    ];
}

/**
 * Term decomposition map for automatic fallback translations of any compound terms
 */
function getTermReplacements(string $lang): array {
    $maps = [
        'kn' => [
            'Floral' => 'ಹೂವಿನ',
            'Cotton' => 'ಹತ್ತಿ',
            'Bedsheet' => 'ಬೆಡ್‌ಶೀಟ್',
            'Premium' => 'ಪ್ರೀಮಿಯಂ',
            'White' => 'ಬಿಳಿ',
            'Luxury' => 'ಐಷಾರಾಮಿ',
            'Beige' => 'ಬೀಜ್',
            'Royal Blue' => 'ರಾಯಲ್ ಬ್ಲೂ',
            'Printed' => 'ಪ್ರಿಂಟೆಡ್',
            'Elegant' => 'ಸೊಗಸಾದ',
            'Soft' => 'ಮೃದುವಾದ',
            'Pastel' => 'ಪ್ಯಾಸ್ಟೆಲ್',
            'Duvet Cover' => 'ದುವೆಟ್ ಕವರ್',
            'Duvet Set' => 'ದುವೆಟ್ ಸೆಟ್',
            'Duvet' => 'ದುವೆಟ್',
            'Cover' => 'ಕವರ್',
            'Covers' => 'ಕವರ್‌ಗಳು',
            'Pillowcase Set' => 'ದಿಂಬಿನ ಚೀಲಗಳ ಸೆಟ್',
            'Pillowcase Pair' => 'ದಿಂಬಿನ ಚೀಲಗಳ ಜೋಡಿ',
            'Pillowcase' => 'ದಿಂಬಿನ ಚೀಲ',
            'Pillowcases' => 'ದಿಂಬಿನ ಚೀಲಗಳು',
            'Pillow' => 'ದಿಂಬಿನ',
            'Pair' => 'ಜೋಡಿ',
            'Set' => 'ಸೆಟ್',
            'Natural' => 'ನೈಸರ್ಗಿಕ',
            'Linen' => 'ಲಿನನ್',
            'Bedding Set' => 'ಬೆಡ್ಡಿಂಗ್ ಸೆಟ್',
            'Bedding' => 'ಬೆಡ್ಡಿಂಗ್',
            'Washed' => 'ವಾಶ್ಡ್',
            'Cartoon' => 'ಕಾರ್ಟೂನ್',
            'Star' => 'ಸ್ಟಾರ್',
            'Colourful' => 'ವರ್ಣರಂಜಿತ',
            'Cute' => 'ಮುದ್ದಾದ',
            'Animal' => 'ಪ್ರಾಣಿ',
            'Print' => 'ಪ್ರಿಂಟ್',
            'Pure' => 'ಶುದ್ಧ',
            'Organic' => 'ಸಾವಯವ',
            'Combed' => 'ಬಾಚಿದ',
            'Sateen' => 'ಸ್ಯಾಟಿನ್',
            'Percale' => 'ಪರ್ಕೇಲ್',
            'Stonewashed' => 'ಸ್ಟೋನ್-ವಾಶ್ಡ್',
            'Belgian' => 'ಬೆಲ್ಜಿಯನ್',
            'Long-Staple' => 'ಲಾಂಗ್-ಸ್ಟೇಪಲ್',
            'Double' => 'ಡಬಲ್',
            'Queen' => 'ಕ್ವೀನ್',
            'King' => 'ಕಿಂಗ್',
            'Single' => 'ಸಿಂಗಲ್',
        ],
        'ta' => [
            'Floral' => 'பூ வேலைப்பாடு',
            'Cotton' => 'பருத்தி',
            'Bedsheet' => 'படுக்கை விரிப்பு',
            'Premium' => 'பிரிமீயம்',
            'White' => 'வெள்ளை',
            'Luxury' => 'ஆடம்பர',
            'Beige' => 'பெய்ஜ்',
            'Royal Blue' => 'ராயல் நீல',
            'Printed' => 'அச்சிடப்பட்ட',
            'Elegant' => 'நேர்த்தியான',
            'Soft' => 'மென்மையான',
            'Pastel' => 'வெளிர் நிற',
            'Duvet Cover' => 'துவே கவர்',
            'Duvet Set' => 'துவே தொகுப்பு',
            'Duvet' => 'துவே',
            'Cover' => 'கவர்',
            'Covers' => 'கவர்கள்',
            'Pillowcase Set' => 'தலையணை உரை தொகுப்பு',
            'Pillowcase Pair' => 'தலையணை உரை ஜோடி',
            'Pillowcase' => 'தலையணை உரை',
            'Pillowcases' => 'தலையணை உரைகள்',
            'Pillow' => 'தலையணை',
            'Pair' => 'ஜோடி',
            'Set' => 'தொகுப்பு',
            'Natural' => 'இயற்கை',
            'Linen' => 'லினன்',
            'Bedding Set' => 'படுக்கை தொகுப்பு',
            'Bedding' => 'படுக்கை',
            'Washed' => 'வாஷ்டு',
            'Cartoon' => 'கார்ட்டூன்',
            'Star' => 'நட்சத்திர',
            'Colourful' => 'வண்ண',
            'Cute' => 'அழகான',
            'Animal' => 'விலங்கு',
            'Print' => 'பிரிண்ட்',
            'Pure' => 'தூய',
            'Organic' => 'இயற்கை',
            'Combed' => 'பருத்தி',
            'Sateen' => 'சாட்டின்',
            'Percale' => 'பெர்கேல்',
            'Stonewashed' => 'ஸ்டோன்வாஷ்டு',
            'Belgian' => 'பெல்ஜியன்',
            'Long-Staple' => 'நீண்ட இழை',
            'Double' => 'டபுள்',
            'Queen' => 'குயின்',
            'King' => 'கிங்',
            'Single' => 'சிங்கிள்',
        ],
        'hi' => [
            'Floral' => 'फ्लोरल',
            'Cotton' => 'कॉटन',
            'Bedsheet' => 'बेडशीट',
            'Premium' => 'प्रीमियम',
            'White' => 'सफेद',
            'Luxury' => 'लक्जरी',
            'Beige' => 'बेज',
            'Royal Blue' => 'रॉयल ब्लू',
            'Printed' => 'प्रिंटेड',
            'Elegant' => 'सुरुचिपूर्ण',
            'Soft' => 'मुलायम',
            'Pastel' => 'पेस्टल',
            'Duvet Cover' => 'डुवेट कवर',
            'Duvet Set' => 'डुवेट सेट',
            'Duvet' => 'डुवेट',
            'Cover' => 'कवर',
            'Covers' => 'कवर',
            'Pillowcase Set' => 'तकिया कवर सेट',
            'Pillowcase Pair' => 'तकिया कवर जोड़ी',
            'Pillowcase' => 'तकिया कवर',
            'Pillowcases' => 'तकिया कवर',
            'Pillow' => 'तकिया',
            'Pair' => 'जोड़ी',
            'Set' => 'सेट',
            'Natural' => 'नेचुरल',
            'Linen' => 'लिनन',
            'Bedding Set' => 'बेडिंग सेट',
            'Bedding' => 'बेडिंग',
            'Washed' => 'वॉश्ड',
            'Cartoon' => 'कार्टून',
            'Star' => 'स्टार',
            'Colourful' => 'कलरफुल',
            'Cute' => 'क्यूट',
            'Animal' => 'एनिमल',
            'Print' => 'प्रिंट',
            'Pure' => 'शुद्ध',
            'Organic' => 'ऑर्गेनिक',
            'Combed' => 'कंघीदार',
            'Sateen' => 'साटन',
            'Percale' => 'पर्केल',
            'Stonewashed' => 'स्टोनवॉश',
            'Belgian' => 'बेल्जियन',
            'Long-Staple' => 'लॉन्ग-स्टेपल',
            'Double' => 'डबल',
            'Queen' => 'क्वीन',
            'King' => 'किंग',
            'Single' => 'सिंगल',
        ],
        'te' => [
            'Floral' => 'పూల',
            'Cotton' => 'కాటన్',
            'Bedsheet' => 'బెడ్‌షీట్',
            'Premium' => 'ప్రీమియం',
            'White' => 'వైట్',
            'Luxury' => 'లగ్జరీ',
            'Beige' => 'బీజ్',
            'Royal Blue' => 'రాయల్ బ్లూ',
            'Printed' => 'ప్రింటెడ్',
            'Elegant' => 'సొగసైన',
            'Soft' => 'మృదువైన',
            'Pastel' => 'పాస్టెల్',
            'Duvet Cover' => 'డువెట్ కవర్',
            'Duvet Set' => 'డువెట్ సెట్',
            'Duvet' => 'డువెట్',
            'Cover' => 'కవర్',
            'Covers' => 'కవర్లు',
            'Pillowcase Set' => 'పిల్లోకేస్ సెట్',
            'Pillowcase Pair' => 'పిల్లోకేస్ జత',
            'Pillowcase' => 'పిల్లోకేస్',
            'Pillowcases' => 'పిల్లోకేస్‌లు',
            'Pillow' => 'దిండు',
            'Pair' => 'జత',
            'Set' => 'సెట్',
            'Natural' => 'సహజ',
            'Linen' => 'లినెన్',
            'Bedding Set' => 'బెడ్డింగ్ సెట్',
            'Bedding' => 'బెడ్డింగ్',
            'Washed' => 'వాష్డ్',
            'Cartoon' => 'కార్టూన్',
            'Star' => 'స్టార్',
            'Colourful' => 'రంగురంగుల',
            'Cute' => 'ముద్దుల',
            'Animal' => 'యానిమల్',
            'Print' => 'ప్రింట్',
            'Pure' => 'ప్యూర్',
            'Organic' => 'ఆర్గానిక్',
            'Combed' => 'దువ్విన',
            'Sateen' => 'శాటిన్',
            'Percale' => 'పెర్కేల్',
            'Stonewashed' => 'స్టోన్‌వాష్డ్',
            'Belgian' => 'బెల్జియన్',
            'Long-Staple' => 'లాంగ్-స్టేపుల్',
            'Double' => 'డబుల్',
            'Queen' => 'క్వీన్',
            'King' => 'కింగ్',
            'Single' => 'సింగిల్',
        ],
        'ml' => [
            'Floral' => 'ഫ്ലോറൽ',
            'Cotton' => 'കോട്ടൺ',
            'Bedsheet' => 'ബെഡ്ഷീറ്റ്',
            'Premium' => 'പ്രീമിയം',
            'White' => 'വൈറ്റ്',
            'Luxury' => 'ലക്ഷ്വറി',
            'Beige' => 'ബീജ്',
            'Royal Blue' => 'റോയൽ ബ്ലൂ',
            'Printed' => 'പ്രിന്റഡ്',
            'Elegant' => 'ആകർഷകമായ',
            'Soft' => 'മൃദുവായ',
            'Pastel' => 'പാസ്റ്റൽ',
            'Duvet Cover' => 'ഡുവെറ്റ് കവർ',
            'Duvet Set' => 'ഡുവെറ്റ് സെറ്റ്',
            'Duvet' => 'ഡുവെറ്റ്',
            'Cover' => 'കവർ',
            'Covers' => 'കവറുകൾ',
            'Pillowcase Set' => 'തലയിണ കവർ സെറ്റ്',
            'Pillowcase Pair' => 'തലയിണ കവർ ജോഡി',
            'Pillowcase' => 'തലയിണ കവർ',
            'Pillowcases' => 'തലയിണ കവറുകൾ',
            'Pillow' => 'തലയിണ',
            'Pair' => 'ജോഡി',
            'Set' => 'സെറ്റ്',
            'Natural' => 'സ്വാഭാവിക',
            'Linen' => 'ലിനൻ',
            'Bedding Set' => 'ബെഡ്ഡിംഗ് സെറ്റ്',
            'Bedding' => 'ബെഡ്ഡിംഗ്',
            'Washed' => 'വാഷ്ഡ്',
            'Cartoon' => 'കാർട്ടൂൺ',
            'Star' => 'സ്റ്റാർ',
            'Colourful' => 'വർണ്ണാഭമായ',
            'Cute' => 'ക്യൂട്ട്',
            'Animal' => 'ആനിമൽ',
            'Print' => 'പ്രിന്റ്',
            'Pure' => 'പ്യുവർ',
            'Organic' => 'ഓർഗാനിക്',
            'Combed' => 'കോംബ്ഡ്',
            'Sateen' => 'സാറ്റിൻ',
            'Percale' => 'പെർക്കേൽ',
            'Stonewashed' => 'സ്റ്റോൺവാഷ്ഡ്',
            'Belgian' => 'ബെൽജിയൻ',
            'Long-Staple' => 'ലോംഗ്-സ്റ്റേപ്പിൾ',
            'Double' => 'ഡബിൾ',
            'Queen' => 'ക്വീൻ',
            'King' => 'കിംഗ്',
            'Single' => 'സിംഗിൾ',
        ],
        'bn' => [
            'Floral' => 'ফ্লোরাল',
            'Cotton' => 'কটন',
            'Bedsheet' => 'বেডশীট',
            'Premium' => 'প্রিমিয়াম',
            'White' => 'সাদা',
            'Luxury' => 'লাক্সারি',
            'Beige' => 'বেইজ',
            'Royal Blue' => 'রয়্যাল ব্লু',
            'Printed' => 'প্রিন্টেড',
            'Elegant' => 'মার্জিত',
            'Soft' => 'নরম',
            'Pastel' => 'প্যাসটেল',
            'Duvet Cover' => 'ডুভেট কভার',
            'Duvet Set' => 'ডুভেট সেট',
            'Duvet' => 'ডুভেট',
            'Cover' => 'কভার',
            'Covers' => 'কভার',
            'Pillowcase Set' => 'বালিশের কভার সেট',
            'Pillowcase Pair' => 'পিলোকভার জোড়া',
            'Pillowcase' => 'পিলোকভার',
            'Pillowcases' => 'বালিশের কভার',
            'Pillow' => 'বালিশ',
            'Pair' => 'জোড়া',
            'Set' => 'সেট',
            'Natural' => 'প্রাকৃতিক',
            'Linen' => 'লিনেন',
            'Bedding Set' => 'বেডিং সেট',
            'Bedding' => 'বেডিং',
            'Washed' => 'ওয়াশড',
            'Cartoon' => 'কার্টুন',
            'Star' => 'স্টার',
            'Colourful' => 'রঙিন',
            'Cute' => 'কিউট',
            'Animal' => 'অ্যানিম্যাল',
            'Print' => 'প্রিন্ট',
            'Pure' => 'খাঁটি',
            'Organic' => 'অর্গানিক',
            'Combed' => 'কম্বড',
            'Sateen' => 'সাটিন',
            'Percale' => 'পারকেল',
            'Stonewashed' => 'স্টোনওয়াশড',
            'Belgian' => 'বেলজিয়ান',
            'Long-Staple' => 'লং-স্টেপল',
            'Double' => 'ডাবল',
            'Queen' => 'কুইন',
            'King' => 'কিং',
            'Single' => 'সিঙ্গেল',
        ],
        'mr' => [
            'Floral' => 'फ्लोरल',
            'Cotton' => 'कॉटन',
            'Bedsheet' => 'बेडशीट',
            'Premium' => 'प्रीमियम',
            'White' => 'पांढरी',
            'Luxury' => 'लक्झरी',
            'Beige' => 'बेज',
            'Royal Blue' => 'रॉयल ब्लू',
            'Printed' => 'प्रिंटेड',
            'Elegant' => 'मोहक',
            'Soft' => 'मऊ',
            'Pastel' => 'पेस्टल',
            'Duvet Cover' => 'डुव्हे कव्हर',
            'Duvet Set' => 'डुव्हे सेट',
            'Duvet' => 'डुव्हे',
            'Cover' => 'कव्हर',
            'Covers' => 'कव्हर्स',
            'Pillowcase Set' => 'उशांचे कव्हर सेट',
            'Pillowcase Pair' => 'उशांची कव्हर जोडी',
            'Pillowcase' => 'उशांचे कव्हर',
            'Pillowcases' => 'उशांची कव्हर्स',
            'Pillow' => 'उशी',
            'Pair' => 'जोडी',
            'Set' => 'सेट',
            'Natural' => 'नैसर्गिक',
            'Linen' => 'लिनन',
            'Bedding Set' => 'बेडिंग सेट',
            'Bedding' => 'बेडिंग',
            'Washed' => 'वॉश',
            'Cartoon' => 'कार्टून',
            'Star' => 'स्टार',
            'Colourful' => 'रंगीबेरंगी',
            'Cute' => 'क्यूट',
            'Animal' => 'अ‍ॅनिमल',
            'Print' => 'प्रिंट',
            'Pure' => 'प्युअर',
            'Organic' => 'ऑरगॅनिक',
            'Combed' => 'कोम्बड',
            'Sateen' => 'साटन',
            'Percale' => 'परकेल',
            'Stonewashed' => 'स्टोनवॉश',
            'Belgian' => 'बेल्जियन',
            'Long-Staple' => 'लांब-स्टेपल',
            'Double' => 'डबल',
            'Queen' => 'क्वीन',
            'King' => 'किंग',
            'Single' => 'सिंगल',
        ]
    ];
    return $maps[$lang] ?? [];
}

/**
 * Translate Category Name
 */
function t_category(string $handle, ?string $fallback = null): string {
    $trimmed = trim($handle);
    $lang = getCurrentLanguage();
    if ($lang === 'en') {
        return $fallback ?? ucwords(str_replace('-', ' ', $trimmed));
    }
    $catMap = getCatalogTranslations();
    $key = 'cat_' . $trimmed;
    if (isset($catMap[$lang][$key])) {
        return $catMap[$lang][$key];
    }
    return t($key, $fallback ?? ucwords(str_replace('-', ' ', $trimmed)));
}

/**
 * Translate Product Title with direct catalog match and decomposition fallback
 */
function t_product_title(string $originalTitle, ?string $fallback = null): string {
    $trimmed = trim($originalTitle);
    if ($trimmed === '') {
        return '';
    }
    $lang = getCurrentLanguage();
    if ($lang === 'en') {
        return $fallback ?? $trimmed;
    }

    $catMap = getCatalogTranslations();

    // 1. Direct match
    if (isset($catMap[$lang][$trimmed])) {
        return $catMap[$lang][$trimmed];
    }

    // 2. Case-insensitive dictionary match
    if (isset($catMap[$lang])) {
        $lowerTrimmed = mb_strtolower($trimmed);
        foreach ($catMap[$lang] as $k => $v) {
            if (mb_strtolower($k) === $lowerTrimmed) {
                return $v;
            }
        }
    }

    // 3. Term decomposition replacement
    $terms = getTermReplacements($lang);
    if (!empty($terms)) {
        uksort($terms, fn($a, $b) => mb_strlen($b) <=> mb_strlen($a));
        $translated = $trimmed;
        foreach ($terms as $enTerm => $locTerm) {
            $pattern = '/\b' . preg_quote($enTerm, '/') . '\b/i';
            $translated = preg_replace($pattern, $locTerm, $translated);
        }
        if ($translated !== $trimmed) {
            return $translated;
        }
    }

    return $fallback ?? $trimmed;
}

/**
 * Translate Fabric Name with direct catalog match and decomposition fallback
 */
function t_fabric(string $originalFabric, ?string $fallback = null): string {
    $trimmed = trim($originalFabric);
    if ($trimmed === '') {
        return '';
    }
    $lang = getCurrentLanguage();
    if ($lang === 'en') {
        return $fallback ?? $trimmed;
    }

    $catMap = getCatalogTranslations();

    // 1. Direct match
    if (isset($catMap[$lang][$trimmed])) {
        return $catMap[$lang][$trimmed];
    }

    // 2. Case-insensitive match (handles "PURE COTTON" vs "Pure Cotton")
    if (isset($catMap[$lang])) {
        $lowerTrimmed = mb_strtolower($trimmed);
        foreach ($catMap[$lang] as $k => $v) {
            if (mb_strtolower($k) === $lowerTrimmed) {
                return $v;
            }
        }
    }

    // 3. Prefix matching like "100% ..."
    if (preg_match('/^100%\s+(.+)$/i', $trimmed, $m)) {
        $rest = $m[1];
        $translatedRest = t_fabric($rest, $rest);
        $percentPrefix = ($lang === 'bn') ? '১০০% ' : (($lang === 'mr') ? '१००% ' : '100% ');
        return $percentPrefix . $translatedRest;
    }

    // 4. Term decomposition replacement
    $terms = getTermReplacements($lang);
    if (!empty($terms)) {
        uksort($terms, fn($a, $b) => mb_strlen($b) <=> mb_strlen($a));
        $translated = $trimmed;
        foreach ($terms as $enTerm => $locTerm) {
            $pattern = '/\b' . preg_quote($enTerm, '/') . '\b/i';
            $translated = preg_replace($pattern, $locTerm, $translated);
        }
        if ($translated !== $trimmed) {
            return $translated;
        }
    }

    return $fallback ?? $trimmed;
}

/**
 * Translate Mattress Size
 */
function t_size(string $originalSize): string {
    $trimmed = trim($originalSize);
    $lang = getCurrentLanguage();
    if ($lang === 'en') {
        return $trimmed;
    }
    $catMap = getCatalogTranslations();
    if (isset($catMap[$lang][$trimmed])) {
        return $catMap[$lang][$trimmed];
    }
    if (isset($catMap[$lang])) {
        $lower = mb_strtolower($trimmed);
        foreach ($catMap[$lang] as $k => $v) {
            if (mb_strtolower($k) === $lower) {
                return $v;
            }
        }
    }
    return $trimmed;
}
