<?php
/**
 * DreamSheets - Wishlist Sync API (JSON)
 * Requires authenticated customer session; persists to `customer_wishlists` table (SQLite & MySQL).
 */

header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$email = strtolower(trim((string)($_SESSION['customer_email'] ?? '')));
if ($email === '') {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Please log in to use your wishlist.']);
    exit;
}

$db = Database::getConnection();
$getItems = function() use ($db, $email): array {
    if (!$db) return [];
    $stmt = $db->prepare("SELECT shopify_product_id FROM customer_wishlists WHERE LOWER(customer_email) = :email ORDER BY created_at DESC");
    $stmt->execute([':email' => $email]);
    return array_values(array_filter(array_column($stmt->fetchAll(), 'shopify_product_id')));
};

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode(['ok' => true, 'items' => $getItems()]);
    exit;
}

$input = json_decode(file_get_contents('php://input') ?: '', true) ?? [];
$productId = trim((string)($input['productId'] ?? ''));
$handle = trim((string)($input['handle'] ?? $productId));
$action = trim((string)($input['action'] ?? 'add'));

if ($productId === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Product ID is required.']);
    exit;
}

if ($db) {
    try {
        if ($action === 'remove') {
            $stmt = $db->prepare("DELETE FROM customer_wishlists WHERE LOWER(customer_email) = :email AND shopify_product_id = :pid");
            $stmt->execute([':email' => $email, ':pid' => $productId]);
        } else {
            $stmt = $db->prepare("
                REPLACE INTO customer_wishlists (id, customer_email, shopify_product_id, product_handle, created_at)
                VALUES (:id, :email, :pid, :handle, :now)
            ");
            $stmt->execute([
                ':id'     => bin2hex(random_bytes(16)),
                ':email'  => $email,
                ':pid'    => $productId,
                ':handle' => $handle,
                ':now'    => date('Y-m-d H:i:s'),
            ]);
        }
    } catch (\Throwable $e) {
        error_log('[DreamSheets Wishlist] DB error: ' . $e->getMessage());
    }
}

echo json_encode(['ok' => true, 'items' => $getItems()]);
