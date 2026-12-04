<?php
/**
 * DreamSheets PIN-Code-Wise Shipping Rules Engine
 *
 * Dedicated, isolated shipping calculation module driven by the `shipping_zones`
 * database table (managed from Admin Panel -> Settings -> PIN-Code Shipping Rules).
 * Works identically with both SQLite and MySQL via Database::getInstance().
 */

class Shipping {
    /**
     * Default fallback zones used only if `shipping_zones` table has no active rows.
     */
    private static function fallbackZones(): array {
        $std = defined('STANDARD_SHIPPING_FEE') ? (float)STANDARD_SHIPPING_FEE : 40.00;
        $exp = defined('FARIDABAD_EXPRESS_FEE') ? (float)FARIDABAD_EXPRESS_FEE : 79.00;
        return [
            [
                'id' => 'zone-faridabad',
                'zone_name' => 'Faridabad Local Hub',
                'pin_prefixes' => '121',
                'standard_fee' => $std,
                'express_fee' => $exp,
                'standard_eta' => 'Tomorrow, between 10 AM – 6 PM (Direct Doorstep Delivery)',
                'express_eta' => 'Today, within 2–4 hours (Direct Doorstep Delivery)',
                'priority' => 10,
                'status' => 'active',
            ],
            [
                'id' => 'zone-ncr',
                'zone_name' => 'Delhi NCR',
                'pin_prefixes' => '110,122,201',
                'standard_fee' => $std,
                'express_fee' => 89.00,
                'standard_eta' => '1–2 business days',
                'express_eta' => 'Next business day',
                'priority' => 20,
                'status' => 'active',
            ],
            [
                'id' => 'zone-rest',
                'zone_name' => 'Rest of India',
                'pin_prefixes' => '*',
                'standard_fee' => $std,
                'express_fee' => 99.00,
                'standard_eta' => '3–5 business days',
                'express_eta' => '1–2 business days',
                'priority' => 999,
                'status' => 'active',
            ],
        ];
    }

    /**
     * Fetch all active PIN-code shipping zones ordered by priority ASC.
     */
    public static function getActiveZones(): array {
        try {
            if (class_exists('Database')) {
                $db = Database::getConnection();
                if ($db) {
                    $rows = $db->query("SELECT * FROM `shipping_zones` WHERE `status` = 'active' ORDER BY `priority` ASC, `created_at` ASC")->fetchAll();
                    if (!empty($rows)) {
                        return $rows;
                    }
                }
            }
        } catch (\Throwable $e) {
            // Fall back cleanly if table is not yet created
        }
        return self::fallbackZones();
    }

    /**
     * Match a customer's PIN code (or city fallback) against active shipping zones.
     */
    public static function matchZone(string $pin = '', string $city = ''): array {
        $zones = self::getActiveZones();
        $cleanPin = preg_replace('/[^0-9A-Za-z]/', '', trim($pin));
        $cleanCity = trim($city);
        $wildcardZone = null;

        foreach ($zones as $zone) {
            $rawPrefixes = (string)($zone['pin_prefixes'] ?? '');
            $tokens = array_filter(array_map('trim', explode(',', $rawPrefixes)), fn($t) => $t !== '');

            foreach ($tokens as $token) {
                if ($token === '*' || strtoupper($token) === 'DEFAULT') {
                    if ($wildcardZone === null) {
                        $wildcardZone = $zone;
                    }
                    continue;
                }
                if ($cleanPin !== '' && stripos($cleanPin, $token) === 0) {
                    return $zone;
                }
            }
        }

        // Optional city fallback if PIN is not yet entered
        if ($cleanPin === '' && $cleanCity !== '') {
            foreach ($zones as $zone) {
                if (stripos($cleanCity, 'faridabad') !== false && stripos((string)$zone['zone_name'], 'faridabad') !== false) {
                    return $zone;
                }
            }
        }

        return $wildcardZone ?? $zones[0];
    }

    /**
     * Calculate shipping cost, labels, and ETA for a given PIN code and method.
     *
     * @param string $pin Customer PIN / postal code
     * @param string $method 'standard' | 'express' | 'faridabad_same_day'
     * @param bool   $isFreeStandard Whether Free Delivery coupon or threshold applies
     * @param string $city Optional customer city
     * @return array
     */
    public static function calculate(string $pin, string $method = 'standard', bool $isFreeStandard = false, string $city = ''): array {
        $zone = self::matchZone($pin, $city);
        $zoneStdFee = max(0.00, (float)($zone['standard_fee'] ?? 40.00));
        $zoneExpFee = max(0.00, (float)($zone['express_fee'] ?? 99.00));
        $effectiveStdFee = $isFreeStandard ? 0.00 : $zoneStdFee;

        $isExpress = ($method === 'express' || $method === 'faridabad_same_day');
        $shippingCost = $isExpress ? $zoneExpFee : $effectiveStdFee;

        $zoneName = (string)($zone['zone_name'] ?? 'Standard Zone');
        $isLocalHub = (stripos($zoneName, 'faridabad') !== false || stripos($zoneName, 'local') !== false);

        if ($isExpress) {
            $methodLabel = $isLocalHub
                ? "⚡ {$zoneName} Rush Delivery"
                : "Express Courier Delivery ({$zoneName})";
            $eta = (string)($zone['express_eta'] ?: '1–2 business days');
        } else {
            $methodLabel = $isLocalHub
                ? "{$zoneName} Standard Doorstep Delivery"
                : "Standard Delivery ({$zoneName})";
            $eta = (string)($zone['standard_eta'] ?: '3–5 business days');
        }

        return [
            'zone_id' => (string)($zone['id'] ?? 'default'),
            'zone_name' => $zoneName,
            'is_local_hub' => $isLocalHub,
            'standard_fee' => $effectiveStdFee,
            'base_standard_fee' => $zoneStdFee,
            'express_fee' => $zoneExpFee,
            'shipping_cost' => $shippingCost,
            'method_label' => $methodLabel,
            'delivery_estimate' => $eta,
            'standard_eta' => (string)($zone['standard_eta'] ?? ''),
            'express_eta' => (string)($zone['express_eta'] ?? ''),
        ];
    }
}
