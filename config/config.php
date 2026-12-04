<?php
/**
 * DreamSheets - Global Configuration & Environment Loader
 */

// Simple .env parser without heavy external dependencies
function loadEnv($path) {
    if (!file_exists($path)) {
        return;
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0) {
            continue;
        }
        if (strpos($line, '=') !== false) {
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);
            // Remove wrapping quotes
            if (preg_match('/^"(.*)"$/', $value, $m)) {
                $value = $m[1];
            } elseif (preg_match('/^\'(.*)\'$/', $value, $m)) {
                $value = $m[1];
            }
            if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
                putenv("$name=$value");
                $_ENV[$name] = $value;
                $_SERVER[$name] = $value;
            }
        }
    }
}

// Load .env from root directory
loadEnv(__DIR__ . '/../.env');
loadEnv(__DIR__ . '/../.env.local');

function env($key, $default = null) {
    $val = getenv($key);
    if ($val === false) {
        $val = $_ENV[$key] ?? $_SERVER[$key] ?? null;
    }
    return $val !== null ? $val : $default;
}

// Environment & Deployment settings
define('ENVIRONMENT', env('ENVIRONMENT', 'development'));
define('IS_LIVE', filter_var(env('IS_LIVE', 'false'), FILTER_VALIDATE_BOOLEAN));

// Load Central Security Layer (Headers, Hardened Sessions, CSRF, Rate Limiting, Audit Logs)
require_once __DIR__ . '/../includes/security.php';
send_security_headers();
init_secure_session();

// Site settings
define('SITE_NAME', 'DreamSheets');
define('SITE_TAGLINE', 'Premium Bedsheets & Luxury Home Bedding');
$detectedProtocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$detectedHost = (!empty($_SERVER['HTTP_HOST'])) ? $detectedProtocol . $_SERVER['HTTP_HOST'] : 'http://localhost:8000';
define('SITE_URL', rtrim(env('SITE_URL', $detectedHost), '/'));
define('NEXT_PUBLIC_APP_URL', rtrim(env('NEXT_PUBLIC_APP_URL', SITE_URL), '/'));
define('APP_URL', SITE_URL);
define('CHECKOUT_ON_SHOPIFY', filter_var(env('CHECKOUT_ON_SHOPIFY', 'false'), FILTER_VALIDATE_BOOLEAN));

/**
 * ============================================================================
 * HEADLESS SHOPIFY CHECKOUT ARCHITECTURE & RETURN NAVIGATION:
 * ============================================================================
 * In our headless architecture, checkout occurs on Shopify's secure hosted
 * domain (e.g. dreamsheets-store.myshopify.com/cart/c/...).
 * 
 * NOTE: The store-name link / logo in the top-left header of Shopify's hosted
 * checkout page is controlled natively by Shopify and points to the online
 * store primary domain (dreamsheets-store.myshopify.com).
 * 
 * To ensure users stay on and return to our custom DreamSheets storefront:
 * 1. All browsing, logo, category, and continue-shopping links in our app
 *    strictly point to our custom DreamSheets frontend routes (/, /collections/..., /cart).
 * 2. Return and cancel parameters (return_to, cancel_url, redirect_url) are appended
 *    to the checkoutUrl pointing to our custom storefront URL (APP_URL / SITE_URL).
 * 3. Storefront URL attributes are attached to the cart payload in Shopify Storefront API.
 * 4. Users should never be redirected to dreamsheets-store.myshopify.com storefront pages.
 * ============================================================================
 */

// Shopify settings (disabled unless explicitly configured in .env)
define('SHOPIFY_STORE_DOMAIN', trim(preg_replace('#^https?://#', '', rtrim(env('SHOPIFY_STORE_DOMAIN', ''), '/'))));
define('SHOPIFY_API_VERSION', env('SHOPIFY_API_VERSION', '2026-10'));
define('SHOPIFY_STOREFRONT_PUBLIC_TOKEN', env('SHOPIFY_STOREFRONT_PUBLIC_TOKEN', env('SHOPIFY_STOREFRONT_ACCESS_TOKEN', '')));
define('SHOPIFY_STOREFRONT_PRIVATE_TOKEN', env('SHOPIFY_STOREFRONT_PRIVATE_TOKEN', ''));
define('SHOPIFY_STOREFRONT_ACCESS_TOKEN', SHOPIFY_STOREFRONT_PUBLIC_TOKEN);
define('SHOPIFY_ADMIN_ACCESS_TOKEN', env('SHOPIFY_ADMIN_ACCESS_TOKEN', ''));
define('SHOPIFY_WEBHOOK_SECRET', env('SHOPIFY_WEBHOOK_SECRET', ''));

// Shiprocket settings
define('SHIPROCKET_EMAIL', env('SHIPROCKET_EMAIL', ''));
define('SHIPROCKET_PASSWORD', env('SHIPROCKET_PASSWORD', ''));
define('SHIPROCKET_PICKUP_LOCATION', env('SHIPROCKET_PICKUP_LOCATION', 'Primary'));

// Admin & Google OAuth Settings
define('ADMIN_PORTAL_PATH', '/' . trim(env('ADMIN_PORTAL_PATH', 'ds-control-9x4k'), '/'));
define('ADMIN_EMAIL', env('ADMIN_EMAIL', 'admin@dreamsheets.in'));
define('ADMIN_PASSWORD_HASH', env('ADMIN_PASSWORD_HASH', ''));

// Google OAuth 2.0 Settings (Sign In / Sign Up with Gmail)
define('GOOGLE_CLIENT_ID', env('GOOGLE_CLIENT_ID', ''));
define('GOOGLE_CLIENT_SECRET', env('GOOGLE_CLIENT_SECRET', ''));
define('GOOGLE_REDIRECT_URI', env('GOOGLE_REDIRECT_URI', SITE_URL . '/api/google-auth.php'));

// Load Admin-Controlled Site Settings from DB (overrides .env defaults)
function ds_load_site_settings(): array {
    static $cached = null;
    if ($cached !== null) return $cached;
    $cached = [];
    try {
        $conn = strtolower(trim((string)env('DB_CONNECTION', 'mysql')));
        if ($conn === 'sqlite') {
            $dbPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'dreamsheets.sqlite';
            if (file_exists($dbPath)) {
                $pdo = new PDO('sqlite:' . $dbPath, null, null, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);
            } else {
                return $cached;
            }
        } else {
            $host = env('DB_HOST', '127.0.0.1');
            $port = env('DB_PORT', '3306');
            $name = env('DB_DATABASE', 'dreamsheets');
            $user = env('DB_USERNAME', 'root');
            $pass = env('DB_PASSWORD', '');
            $pdo = new PDO("mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4", $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => 2,
            ]);
        }
        $rows = $pdo->query("SELECT setting_key, setting_value FROM site_settings")->fetchAll();
        foreach ($rows as $row) {
            $cached[(string)$row['setting_key']] = (string)$row['setting_value'];
        }
    } catch (\Throwable $e) {
        // Table/DB may not be initialized yet; fall back cleanly to .env defaults
    }
    return $cached;
}

function site_setting(string $key, $default = null) {
    $all = ds_load_site_settings();
    return array_key_exists($key, $all) ? $all[$key] : $default;
}

// Promo badges (Admin-controlled via site_settings, .env fallback)
define('PROMO_1_DISCOUNT', (string)site_setting('promo_1_discount', env('PROMO_1_DISCOUNT', 'Flat 30% Discount')));
define('PROMO_2_DISCOUNT', (string)site_setting('promo_2_discount', env('PROMO_2_DISCOUNT', 'Flat 25% Discount')));

// Cart & Order Pricing Configuration (Admin-controlled via site_settings, .env fallback)
define('PLATFORM_FEE', (float)site_setting('platform_fee', env('PLATFORM_FEE', 0.00)));
define('FREE_SHIPPING_THRESHOLD', (float)site_setting('free_shipping_threshold', env('FREE_SHIPPING_THRESHOLD', 0.00)));
define('STANDARD_SHIPPING_FEE', (float)site_setting('standard_shipping_fee', env('STANDARD_SHIPPING_FEE', 40.00)));
define('FARIDABAD_EXPRESS_FEE', (float)site_setting('faridabad_express_fee', env('FARIDABAD_EXPRESS_FEE', 79.00)));
define('TAX_INCLUSIVE', (bool)env('TAX_INCLUSIVE', true));
define('DEFAULT_GST_RATE', (float)env('DEFAULT_GST_RATE', 0.12));

// Razorpay Standard Checkout Credentials
define('RAZORPAY_KEY_ID', (string)env('RAZORPAY_KEY_ID', ''));
define('RAZORPAY_KEY_SECRET', (string)env('RAZORPAY_KEY_SECRET', ''));

// Include Locales & Country Configurations
require_once __DIR__ . '/locales.php';
require_once __DIR__ . '/countries.php';

/**
 * Format currency with locale and active country support
 */
function formatPrice($amount, $currency = null) {
    if (function_exists('formatPriceLocale')) {
        return formatPriceLocale($amount, $currency);
    }
    $num = is_numeric($amount) ? (float)$amount : 0;
    $fmt = number_format($num, $num == (int)$num ? 0 : 2);
    return '₹' . $fmt;
}

/**
 * Calculate discount percentage
 */
function calculateDiscountPercentage($price, $compareAt) {
    if (!$compareAt || $compareAt <= $price) {
        return null;
    }
    return round((($compareAt - $price) / $compareAt) * 100);
}

/**
 * Check if Shopify Storefront is configured with domain and tokens
 */
function isShopifyConfigured() {
    return !empty(SHOPIFY_STORE_DOMAIN) && (!empty(SHOPIFY_STOREFRONT_PRIVATE_TOKEN) || !empty(SHOPIFY_STOREFRONT_PUBLIC_TOKEN));
}

/**
 * Check if Shopify Admin is configured
 */
function isShopifyAdminConfigured() {
    return !empty(SHOPIFY_STORE_DOMAIN) && !empty(SHOPIFY_ADMIN_ACCESS_TOKEN);
}

/**
 * Generate CSRF Token
 */
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    return !empty($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
