<?php
/**
 * DreamSheets - Resilient Order Storage & Management
 * Stores orders across multiple redundant layers:
 * 1. Persistent JSON file backup (protected on disk, never lost even if DB drops)
 * 2. MySQL Database (order_costs table)
 * 3. User PHP Session (instant checkout response)
 */

class OrderStore {
    private static function getStorageFile(): string {
        $dir = dirname(__DIR__) . '/data';
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        return $dir . '/orders.json';
    }

    public static function getAll(): array {
        $file = self::getStorageFile();
        if (file_exists($file)) {
            $content = @file_get_contents($file);
            $orders = json_decode($content, true);
            if (is_array($orders)) {
                return $orders;
            }
        }
        // Fallback to session
        return $_SESSION['customer_orders'] ?? [];
    }

    public static function get(string $orderId): ?array {
        $orders = self::getAll();
        return $orders[$orderId] ?? ($_SESSION['customer_orders'][$orderId] ?? null);
    }

    public static function save(array $order): bool {
        $orderId = $order['id'];
        $file = self::getStorageFile();
        
        $orders = self::getAll();
        $orders[$orderId] = $order;
        
        // Save to Disk
        @file_put_contents($file, json_encode($orders, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        
        // Save to Session
        if (!isset($_SESSION['customer_orders'])) {
            $_SESSION['customer_orders'] = [];
        }
        $_SESSION['customer_orders'][$orderId] = $order;
        $_SESSION['last_order'] = $order;

        // Save to Database (SQLite / MySQL) inside an atomic transaction
        try {
            $db = Database::getConnection();
            if ($db) {
                $db->beginTransaction();
                $c = $order['customer'] ?? [];
                $tot = (float)($order['pricing']['totalAmount'] ?? 0);
                
                // Insert into orders table (REPLACE INTO works in both MySQL & SQLite)
                $stmtOrder = $db->prepare("
                    REPLACE INTO orders 
                    (id, order_number, customer_name, customer_email, customer_phone, address, apartment, city, state, pin, country, shipping_method, shipping_cost, payment_method, payment_status, total_amount, delivery_estimate, status, items_json, pricing_json, created_at)
                    VALUES (:id, :num, :c_name, :c_email, :c_phone, :addr, :apt, :city, :state, :pin, :country, :ship_m, :ship_c, :pay_m, :pay_s, :tot, :est, :status, :items, :pricing, :created)
                ");
                $stmtOrder->execute([
                    ':id' => $orderId,
                    ':num' => $order['orderNumber'] ?? $orderId,
                    ':c_name' => $c['fullName'] ?? trim(($c['firstName'] ?? '') . ' ' . ($c['lastName'] ?? '')),
                    ':c_email' => $c['email'] ?? '',
                    ':c_phone' => $c['phone'] ?? '',
                    ':addr' => $c['address'] ?? '',
                    ':apt' => $c['apartment'] ?? '',
                    ':city' => $c['city'] ?? '',
                    ':state' => $c['state'] ?? '',
                    ':pin' => $c['pin'] ?? '',
                    ':country' => $c['country'] ?? 'India',
                    ':ship_m' => $order['shippingMethod'] ?? 'Standard Delivery',
                    ':ship_c' => (float)($order['shippingCost'] ?? 0),
                    ':pay_m' => $order['paymentMethodLabel'] ?? ($order['paymentMethod'] ?? 'cod'),
                    ':pay_s' => $order['paymentStatus'] ?? (($order['paymentMethod'] ?? '') === 'cod' ? 'PENDING' : 'PAID'),
                    ':tot' => $tot,
                    ':est' => $order['deliveryEstimate'] ?? '',
                    ':status' => $order['status'] ?? 'Confirmed',
                    ':items' => json_encode($order['items'] ?? []),
                    ':pricing' => json_encode($order['pricing'] ?? []),
                    ':created' => $order['createdAt'] ?? date('Y-m-d H:i:s')
                ]);

                // Insert into order_costs table (REPLACE INTO works in both MySQL & SQLite)
                $stmtCost = $db->prepare("
                    REPLACE INTO order_costs 
                    (id, shopify_order_id, shopify_order_number, order_total, shipping_cost, currency, notes, created_at)
                    VALUES (:id, :so_id, :so_num, :tot, :ship, 'INR', :notes, :created)
                ");
                $stmtCost->execute([
                    ':id' => 'cost_' . substr(md5($orderId), 0, 16),
                    ':so_id' => $orderId,
                    ':so_num' => $orderId,
                    ':tot' => $tot,
                    ':ship' => (float)($order['shippingCost'] ?? 0),
                    ':notes' => json_encode(['customer' => $c, 'payment' => $order['paymentMethod'] ?? 'cod']),
                    ':created' => $order['createdAt'] ?? date('Y-m-d H:i:s')
                ]);
                $db->commit();
            }
        } catch (\Throwable $e) {
            if (isset($db) && $db && $db->inTransaction()) {
                $db->rollBack();
            }
            error_log('[DreamSheets OrderStore] Transaction rolled back: ' . $e->getMessage());
        }

        return true;
    }

    public static function updateStatus(string $orderId, string $status): bool {
        $orders = self::getAll();
        if (isset($orders[$orderId])) {
            $orders[$orderId]['status'] = $status;
            if ($status === 'Delivered') {
                $orders[$orderId]['deliveredAt'] = date('Y-m-d H:i:s');
            }
            @file_put_contents(self::getStorageFile(), json_encode($orders, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            if (isset($_SESSION['customer_orders'][$orderId])) {
                $_SESSION['customer_orders'][$orderId]['status'] = $status;
            }
            return true;
        }
        return false;
    }
}
