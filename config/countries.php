<?php
/**
 * DreamSheets - Country, Currency and Dynamic Exchange Rate Configuration
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Authoritative baseline exchange rates (Base currency: INR - ₹)
 * Supports live cached updates when network connectivity is available
 */
function getExchangeRates(): array {
    static $cachedRates = null;
    if ($cachedRates !== null) {
        return $cachedRates;
    }

    $fallbackRates = [
        'INR' => 1.0,
        'USD' => 0.0116,   // 1 USD ≈ ₹86.20
        'GBP' => 0.00925,  // 1 GBP ≈ ₹108.10
        'EUR' => 0.0109,   // 1 EUR ≈ ₹91.70
        'AED' => 0.0426,   // 1 AED ≈ ₹23.47
        'CAD' => 0.0163,   // 1 CAD ≈ ₹61.35
        'AUD' => 0.0180,   // 1 AUD ≈ ₹55.56
        'SGD' => 0.0156,   // 1 SGD ≈ ₹64.10
        'SAR' => 0.0435,   // 1 SAR ≈ ₹22.99
        'JPY' => 1.78      // 1 JPY ≈ ₹0.56
    ];

    $cacheFile = __DIR__ . '/exchange_rates.json';

    // 1. Try reading from cache file if fresh (< 24 hours)
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < 86400)) {
        $json = @file_get_contents($cacheFile);
        if ($json) {
            $data = json_decode($json, true);
            if (!empty($data) && is_array($data)) {
                $cachedRates = array_merge($fallbackRates, $data);
                return $cachedRates;
            }
        }
    }

    // 2. Default to reliable baseline rates and cache them
    $cachedRates = $fallbackRates;
    @file_put_contents($cacheFile, json_encode($fallbackRates, JSON_PRETTY_PRINT));

    return $cachedRates;
}

/**
 * Return exchange rate for specific currency relative to INR
 */
function getCurrencyRate(string $currency): float {
    $rates = getExchangeRates();
    $curr = strtoupper(trim($currency));
    return (float)($rates[$curr] ?? 1.0);
}

/**
 * Return supported countries and their market/currency configurations
 */
function getAvailableCountries(): array {
    $rates = getExchangeRates();

    return [
        'IN' => [
            'code'       => 'IN',
            'name'       => 'India',
            'flag'       => '🇮🇳',
            'currency'   => 'INR',
            'symbol'     => '₹',
            'locale'     => 'en_IN',
            'market'     => 'india',
            'rate'       => 1.0,
            'rate_label' => 'Base Currency',
            'default'    => true
        ],
        'US' => [
            'code'       => 'US',
            'name'       => 'United States',
            'flag'       => '🇺🇸',
            'currency'   => 'USD',
            'symbol'     => '$',
            'locale'     => 'en_US',
            'market'     => 'united-states',
            'rate'       => (float)($rates['USD'] ?? 0.0116),
            'rate_label' => '1 USD ≈ ₹86.20',
            'default'    => false
        ],
        'GB' => [
            'code'       => 'GB',
            'name'       => 'United Kingdom',
            'flag'       => '🇬🇧',
            'currency'   => 'GBP',
            'symbol'     => '£',
            'locale'     => 'en_GB',
            'market'     => 'united-kingdom',
            'rate'       => (float)($rates['GBP'] ?? 0.00925),
            'rate_label' => '1 GBP ≈ ₹108.10',
            'default'    => false
        ],
        'AE' => [
            'code'       => 'AE',
            'name'       => 'United Arab Emirates',
            'flag'       => '🇦🇪',
            'currency'   => 'AED',
            'symbol'     => 'AED ',
            'locale'     => 'ar_AE',
            'market'     => 'middle-east',
            'rate'       => (float)($rates['AED'] ?? 0.0426),
            'rate_label' => '1 AED ≈ ₹23.47',
            'default'    => false
        ],
        'CA' => [
            'code'       => 'CA',
            'name'       => 'Canada',
            'flag'       => '🇨🇦',
            'currency'   => 'CAD',
            'symbol'     => 'CA$',
            'locale'     => 'en_CA',
            'market'     => 'canada',
            'rate'       => (float)($rates['CAD'] ?? 0.0163),
            'rate_label' => '1 CAD ≈ ₹61.35',
            'default'    => false
        ],
        'AU' => [
            'code'       => 'AU',
            'name'       => 'Australia',
            'flag'       => '🇦🇺',
            'currency'   => 'AUD',
            'symbol'     => 'A$',
            'locale'     => 'en_AU',
            'market'     => 'australia',
            'rate'       => (float)($rates['AUD'] ?? 0.0180),
            'rate_label' => '1 AUD ≈ ₹55.56',
            'default'    => false
        ],
        'DE' => [
            'code'       => 'DE',
            'name'       => 'Germany',
            'flag'       => '🇩🇪',
            'currency'   => 'EUR',
            'symbol'     => '€',
            'locale'     => 'de_DE',
            'market'     => 'europe',
            'rate'       => (float)($rates['EUR'] ?? 0.0109),
            'rate_label' => '1 EUR ≈ ₹91.70',
            'default'    => false
        ],
        'FR' => [
            'code'       => 'FR',
            'name'       => 'France',
            'flag'       => '🇫🇷',
            'currency'   => 'EUR',
            'symbol'     => '€',
            'locale'     => 'fr_FR',
            'market'     => 'europe',
            'rate'       => (float)($rates['EUR'] ?? 0.0109),
            'rate_label' => '1 EUR ≈ ₹91.70',
            'default'    => false
        ],
        'SG' => [
            'code'       => 'SG',
            'name'       => 'Singapore',
            'flag'       => '🇸🇬',
            'currency'   => 'SGD',
            'symbol'     => 'S$',
            'locale'     => 'en_SG',
            'market'     => 'singapore',
            'rate'       => (float)($rates['SGD'] ?? 0.0156),
            'rate_label' => '1 SGD ≈ ₹64.10',
            'default'    => false
        ],
        'SA' => [
            'code'       => 'SA',
            'name'       => 'Saudi Arabia',
            'flag'       => '🇸🇦',
            'currency'   => 'SAR',
            'symbol'     => 'SAR ',
            'locale'     => 'ar_SA',
            'market'     => 'middle-east',
            'rate'       => (float)($rates['SAR'] ?? 0.0435),
            'rate_label' => '1 SAR ≈ ₹22.99',
            'default'    => false
        ],
        'JP' => [
            'code'       => 'JP',
            'name'       => 'Japan',
            'flag'       => '🇯🇵',
            'currency'   => 'JPY',
            'symbol'     => '¥',
            'locale'     => 'ja_JP',
            'market'     => 'japan',
            'rate'       => (float)($rates['JPY'] ?? 1.78),
            'rate_label' => '1 JPY ≈ ₹0.56',
            'default'    => false
        ]
    ];
}

/**
 * Get active country code (e.g. 'IN', 'US')
 */
function getCurrentCountry(): string {
    $available = getAvailableCountries();

    // 1. Session preference
    if (!empty($_SESSION['site_country']) && isset($available[$_SESSION['site_country']])) {
        return $_SESSION['site_country'];
    }

    // 2. Cookie preference
    if (!empty($_COOKIE['ds_country']) && isset($available[$_COOKIE['ds_country']])) {
        $_SESSION['site_country'] = $_COOKIE['ds_country'];
        return $_COOKIE['ds_country'];
    }

    // 3. Database preference for logged-in user
    if (!empty($_SESSION['customer_email'])) {
        try {
            if (class_exists('Database')) {
                $db = Database::getConnection();
                if ($db) {
                    $stmt = $db->prepare("SELECT country_code FROM customer_preferences WHERE customer_email = :email LIMIT 1");
                    $stmt->execute([':email' => $_SESSION['customer_email']]);
                    $dbCountry = $stmt->fetchColumn();
                    if ($dbCountry && isset($available[$dbCountry])) {
                        $_SESSION['site_country'] = $dbCountry;
                        return $dbCountry;
                    }
                }
            }
        } catch (\Throwable $e) {
            // fail-safe
        }
    }

    // Default fallback
    return 'IN';
}

/**
 * Return metadata for active country including live conversion rate
 */
function getCurrentCountryData(): array {
    $countries = getAvailableCountries();
    $curr = getCurrentCountry();
    $data = $countries[$curr] ?? $countries['IN'];
    $data['rate'] = getCurrencyRate($data['currency']);
    return $data;
}

/**
 * Save customer country preference across Session, Cookie, and DB
 */
function setCustomerCountry(string $countryCode): bool {
    $available = getAvailableCountries();
    if (!isset($available[$countryCode])) {
        return false;
    }

    $country = $available[$countryCode];
    $_SESSION['site_country'] = $countryCode;
    $_SESSION['site_currency'] = $country['currency'];

    // Secure persistent cookie for 30 days
    if (!headers_sent()) {
        setcookie('ds_country', $countryCode, [
            'expires'  => time() + (86400 * 30),
            'path'     => '/',
            'httponly' => false,
            'samesite' => 'Lax'
        ]);
    }

    // Persist to database if customer is logged in
    if (!empty($_SESSION['customer_email']) && class_exists('Database')) {
        try {
            $db = Database::getConnection();
            if ($db) {
                $stmt = $db->prepare("
                    INSERT INTO customer_preferences (customer_email, country_code, currency_code) 
                    VALUES (:email, :country, :currency)
                    ON DUPLICATE KEY UPDATE country_code = :country_up, currency_code = :currency_up
                ");
                $stmt->execute([
                    ':email'       => $_SESSION['customer_email'],
                    ':country'     => $countryCode,
                    ':currency'    => $country['currency'],
                    ':country_up'  => $countryCode,
                    ':currency_up' => $country['currency']
                ]);
            }
        } catch (\Throwable $e) {
            error_log('Failed to save customer country preference: ' . $e->getMessage());
        }
    }

    return true;
}

/**
 * Convert an amount from base INR into target currency
 */
function convertPrice($amountInINR, ?string $targetCurrency = null): float {
    $num = is_numeric($amountInINR) ? (float)$amountInINR : 0.0;
    if ($num <= 0) {
        return 0.0;
    }

    if ($targetCurrency === null) {
        $country = getCurrentCountryData();
        $targetCurrency = $country['currency'] ?? 'INR';
    }

    $rate = getCurrencyRate($targetCurrency);
    $converted = $num * $rate;

    if ($targetCurrency === 'INR' || $targetCurrency === 'JPY') {
        return (float)round($converted);
    }

    return (float)round($converted, 2);
}

/**
 * Locale-aware and currency-converted price formatter
 * Converts base INR prices into active or requested country currency and formats with proper symbols and decimal places
 */
function formatPriceLocale($amount, ?string $currencyOverride = null, ?string $countryOverride = null): string {
    $num = is_numeric($amount) ? (float)$amount : 0.0;
    $country = $countryOverride ? (getAvailableCountries()[$countryOverride] ?? getCurrentCountryData()) : getCurrentCountryData();
    $targetCurrency = $currencyOverride ?? $country['currency'];
    $symbol = $currencyOverride ? ($currencyOverride === 'INR' ? '₹' : $currencyOverride . ' ') : $country['symbol'];

    // 1. Domestic Indian Rupee (INR)
    if ($targetCurrency === 'INR') {
        $fmt = number_format($num, ($num == (int)$num) ? 0 : 2);
        return '₹' . $fmt;
    }

    // 2. If the amount was already converted to the target currency (e.g. from Shopify Markets)
    if ($currencyOverride !== null && $currencyOverride === $country['currency'] && $currencyOverride !== 'INR') {
        $converted = $num;
    } else {
        // 3. Convert base INR amount to target currency using exchange rate
        $rate = getCurrencyRate($targetCurrency);
        $converted = $num * $rate;
    }

    // 4. Currency-specific decimal precision
    if ($targetCurrency === 'JPY') {
        $fmt = number_format(round($converted), 0);
    } else {
        $fmt = number_format($converted, 2);
    }

    return $symbol . $fmt;
}
