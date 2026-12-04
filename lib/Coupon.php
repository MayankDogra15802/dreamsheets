<?php
/**
 * DreamSheets - Dynamic Database-Backed Promotion & Coupon Engine (PHP)
 * All coupons are managed from the Admin Portal and validated strictly on the server
 * using PDO prepared statements (immune to SQL injection and client price tampering).
 */

class Coupon {
    private const SESSION_KEY = 'dreamsheets_applied_coupon';

    /**
     * Load active coupons from Database (with safe fallback if DB is unreachable).
     */
    public static function getCoupons(bool $includeInactive = false): array {
        try {
            if (class_exists('Database')) {
                $db = Database::getConnection();
                if ($db) {
                    $sql = $includeInactive
                        ? "SELECT * FROM coupons ORDER BY created_at DESC"
                        : "SELECT * FROM coupons WHERE status = 'active' ORDER BY created_at DESC";
                    $rows = $db->query($sql)->fetchAll();
                    $map = [];
                    foreach ($rows as $r) {
                        $code = strtoupper(trim($r['code']));
                        $map[$code] = [
                            'id'                    => $r['id'],
                            'code'                  => $code,
                            'type'                  => in_array($r['discount_type'], ['flat', 'free_shipping'], true) ? $r['discount_type'] : 'percent',
                            'value'                 => (float)$r['discount_value'],
                            'min_order'             => (float)$r['min_order_amount'],
                            'max_discount'          => $r['max_discount'] !== null ? (float)$r['max_discount'] : null,
                            'start_date'            => $r['start_date'],
                            'expiry_date'           => $r['expiry_date'],
                            'usage_limit'           => $r['usage_limit'] !== null ? (int)$r['usage_limit'] : null,
                            'used_count'            => (int)$r['used_count'],
                            'max_uses_per_customer' => $r['per_user_limit'] !== null ? (int)$r['per_user_limit'] : null,
                            'status'                => $r['status'],
                            'title'                 => $r['name'],
                            'description'           => self::buildDescription($r),
                        ];
                    }
                    return $map;
                }
            }
        } catch (\Throwable $e) {
            error_log('[DreamSheets Coupon] DB read error: ' . $e->getMessage());
        }

        // Minimal fallback if DB is offline
        return [
            'WELCOME10' => [
                'code' => 'WELCOME10',
                'type' => 'percent',
                'value' => 10.00,
                'max_discount' => 500.00,
                'min_order' => 499.00,
                'max_uses_per_customer' => 1,
                'status' => 'active',
                'title' => 'New Customer Welcome',
                'description' => '10% off on your first bedding order'
            ]
        ];
    }

    private static function buildDescription(array $r): string {
        $val = (float)$r['discount_value'];
        $min = (float)$r['min_order_amount'];
        if ($r['discount_type'] === 'free_shipping') {
            $desc = 'Free Standard Delivery';
        } elseif ($r['discount_type'] === 'flat') {
            $desc = 'Flat ₹' . number_format($val) . ' off';
        } else {
            $desc = number_format($val) . '% off';
            if ($r['max_discount'] !== null && (float)$r['max_discount'] > 0) {
                $desc .= ' (up to ₹' . number_format((float)$r['max_discount']) . ')';
            }
        }
        if ($min > 0) {
            $desc .= ' on orders above ₹' . number_format($min);
        }
        return $desc;
    }

    /**
     * Validate a coupon against server subtotal, dates, global usage limit, and per-customer limit.
     */
    public static function validate(string $code, float $sellingSubtotal, string $customerEmail = '', string $customerPhone = ''): array {
        $code = strtoupper(preg_replace('/[^A-Z0-9_-]/', '', strtoupper(trim($code))));
        $coupons = self::getCoupons(false);

        if (empty($code)) {
            return ['valid' => false, 'error' => 'Please enter a coupon code.'];
        }

        if (!isset($coupons[$code])) {
            return ['valid' => false, 'error' => "Invalid or inactive coupon code '{$code}'."];
        }

        $coupon = $coupons[$code];
        $now = time();

        if (!empty($coupon['start_date']) && strtotime($coupon['start_date']) > $now) {
            return ['valid' => false, 'error' => "Coupon '{$code}' is not active yet."];
        }

        if (!empty($coupon['expiry_date']) && strtotime($coupon['expiry_date']) < $now) {
            return ['valid' => false, 'error' => "Coupon '{$code}' has expired."];
        }

        if ($coupon['usage_limit'] !== null && $coupon['used_count'] >= $coupon['usage_limit']) {
            return ['valid' => false, 'error' => "Coupon '{$code}' has reached its maximum usage limit."];
        }

        if ($sellingSubtotal < $coupon['min_order']) {
            $diff = $coupon['min_order'] - $sellingSubtotal;
            return [
                'valid' => false,
                'error' => "Coupon '{$code}' requires a minimum order of " . formatPrice($coupon['min_order']) . " (add " . formatPrice($diff) . " more)."
            ];
        }

        // Enforce per-customer redemption limit
        $maxPerCustomer = $coupon['max_uses_per_customer'] ?? null;
        if ($maxPerCustomer !== null) {
            $checkEmail = strtolower(trim($customerEmail ?: ($_SESSION['customer_email'] ?? '')));
            $checkPhone = preg_replace('/\D/', '', $customerPhone);
            if (!empty($checkEmail) || !empty($checkPhone)) {
                try {
                    if (class_exists('Database')) {
                        $db = Database::getConnection();
                        if ($db) {
                            $conds = [];
                            $params = [':code' => $code];
                            if (!empty($checkEmail)) {
                                $conds[] = 'LOWER(customer_email) = :email';
                                $params[':email'] = $checkEmail;
                            }
                            if (!empty($checkPhone)) {
                                $conds[] = 'customer_phone = :phone';
                                $params[':phone'] = $checkPhone;
                            }
                            $sql = "SELECT COUNT(*) FROM coupon_redemptions WHERE coupon_code = :code AND (" . implode(' OR ', $conds) . ")";
                            $stmt = $db->prepare($sql);
                            $stmt->execute($params);
                            if ((int)$stmt->fetchColumn() >= (int)$maxPerCustomer) {
                                return [
                                    'valid' => false,
                                    'error' => "Coupon '{$code}' is limited to {$maxPerCustomer} use per customer and has already been redeemed."
                                ];
                            }
                        }
                    }
                } catch (\Throwable $e) {
                    error_log('[DreamSheets Coupon] Per-user check error: ' . $e->getMessage());
                }
            }
        }

        // Calculate discount amount strictly on server
        $discount = 0.00;
        $isFreeShipping = ($coupon['type'] === 'free_shipping');
        if ($coupon['type'] === 'flat') {
            $discount = min($sellingSubtotal, (float)$coupon['value']);
        } elseif ($coupon['type'] === 'percent') {
            $calculated = ($sellingSubtotal * (float)$coupon['value']) / 100.0;
            if (!empty($coupon['max_discount'])) {
                $calculated = min($calculated, (float)$coupon['max_discount']);
            }
            $discount = round(min($sellingSubtotal, $calculated), 2);
        }

        return [
            'valid'         => true,
            'code'          => $code,
            'discount'      => $discount,
            'free_shipping' => $isFreeShipping,
            'title'         => $coupon['title'],
            'description'   => $coupon['description'],
            'type'          => $coupon['type'],
            'value'         => $coupon['value']
        ];
    }

    public static function apply(string $code, float $sellingSubtotal): array {
        $res = self::validate($code, $sellingSubtotal);
        if ($res['valid']) {
            $_SESSION[self::SESSION_KEY] = [
                'code'          => $res['code'],
                'discount'      => $res['discount'],
                'free_shipping' => !empty($res['free_shipping']),
                'title'         => $res['title'],
                'description'   => $res['description']
            ];
        }
        return $res;
    }

    public static function getApplied(float $sellingSubtotal): ?array {
        if (empty($_SESSION[self::SESSION_KEY])) {
            return null;
        }

        $saved = $_SESSION[self::SESSION_KEY];
        $res = self::validate($saved['code'], $sellingSubtotal);

        if (!$res['valid']) {
            if ($sellingSubtotal > 0) {
                $_SESSION['dreamsheets_coupon_notice'] = "Coupon '{$saved['code']}' unavailable: " . $res['error'];
            }
            self::remove();
            return null;
        }

        $_SESSION[self::SESSION_KEY]['discount'] = $res['discount'];
        $_SESSION[self::SESSION_KEY]['free_shipping'] = !empty($res['free_shipping']);
        return [
            'code'          => $res['code'],
            'discount'      => $res['discount'],
            'free_shipping' => !empty($res['free_shipping']),
            'title'         => $res['title'],
            'description'   => $res['description']
        ];
    }

    /**
     * Atomically record coupon redemption and increment used_count after verified order placement.
     */
    public static function recordRedemption(string $code, string $orderId, string $customerEmail, string $customerPhone, float $discountAmount): void {
        $code = strtoupper(trim($code));
        if (empty($code) || empty($orderId)) return;
        try {
            if (class_exists('Database')) {
                $db = Database::getConnection();
                if (!$db) return;
                $db->beginTransaction();
                $stmt = $db->prepare("
                    INSERT INTO coupon_redemptions (id, coupon_code, customer_email, customer_phone, order_id, discount_amount, redeemed_at)
                    VALUES (:id, :code, :email, :phone, :oid, :amt, :at)
                ");
                $stmt->execute([
                    ':id'    => bin2hex(random_bytes(16)),
                    ':code'  => $code,
                    ':email' => strtolower(trim($customerEmail)),
                    ':phone' => preg_replace('/\D/', '', $customerPhone),
                    ':oid'   => $orderId,
                    ':amt'   => $discountAmount,
                    ':at'    => date('Y-m-d H:i:s'),
                ]);
                $upd = $db->prepare("UPDATE coupons SET used_count = used_count + 1 WHERE code = :code");
                $upd->execute([':code' => $code]);
                $db->commit();
            }
        } catch (\Throwable $e) {
            if (isset($db) && $db && $db->inTransaction()) {
                $db->rollBack();
            }
            error_log('[DreamSheets Coupon] Redemption log error: ' . $e->getMessage());
        }
    }

    public static function remove(): void {
        unset($_SESSION[self::SESSION_KEY]);
    }
}
