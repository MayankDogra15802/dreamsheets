<?php
/**
 * Razorpay Standard Checkout - Step 1: Create Order
 * POST /api/create-order (or /api/create-order.php)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../lib/Cart.php';
require_once __DIR__ . '/../lib/Coupon.php';
require_once __DIR__ . '/../lib/Shipping.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

if (empty($_SESSION['customer_email'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Please log in to complete payment.']);
    exit;
}

$raw = file_get_contents('php://input');
$input = json_decode($raw ?: '', true);
if (!is_array($input)) {
    $input = $_POST;
}

if (!verify_api_csrf($input)) {
    http_response_code(403);
    echo json_encode(['error' => 'Invalid CSRF security token. Please refresh the page.']);
    exit;
}

$keyId = defined('RAZORPAY_KEY_ID') ? RAZORPAY_KEY_ID : '';
$keySecret = defined('RAZORPAY_KEY_SECRET') ? RAZORPAY_KEY_SECRET : '';
if ($keyId === '' || $keySecret === '') {
    http_response_code(401);
    echo json_encode(['error' => 'Razorpay API credentials are not configured on the server.']);
    exit;
}

$currency = strtoupper(preg_replace('/[^A-Z]/', '', (string)($input['currency'] ?? 'INR')) ?: 'INR');
$pin = preg_replace('/\D/', '', (string)($input['pin'] ?? ''));
$city = sanitize_text((string)($input['city'] ?? ''), 80);
$email = trim((string)($input['email'] ?? ($_SESSION['customer_email'] ?? '')));
$phone = trim((string)($input['phone'] ?? ''));

// Always compute authoritative cart total on server when cart has items
$cart = Cart::get();
$lines = $cart['lines'] ?? [];
$amountPaise = 0;

if (!empty($lines)) {
    $pricing = $cart['pricing'] ?? Cart::calculatePricing($lines);
    $subtotal = (float)($pricing['sellingSubtotal'] ?? 0);
    $freeThreshold = defined('FREE_SHIPPING_THRESHOLD') ? (float)FREE_SHIPPING_THRESHOLD : 0.00;
    $appliedCouponDiscount = (float)($pricing['couponDiscount'] ?? 0);
    $hasFreeShipCoupon = !empty($pricing['coupon']['free_shipping']);
    $activeCouponCode = $pricing['coupon']['code'] ?? '';

    if (!empty($activeCouponCode)) {
        $couponCheck = Coupon::validate($activeCouponCode, $subtotal, $email, $phone);
        if (empty($couponCheck['valid'])) {
            http_response_code(400);
            echo json_encode(['error' => $couponCheck['error'] ?? 'Coupon is no longer valid.']);
            exit;
        }
        $appliedCouponDiscount = (float)$couponCheck['discount'];
        $hasFreeShipCoupon = !empty($couponCheck['coupon']['free_shipping']);
    }

    $isFreeStandard = (($freeThreshold > 0 && $subtotal >= $freeThreshold) || $hasFreeShipCoupon);
    $shipCalc = Shipping::calculate($pin, 'standard', $isFreeStandard, $city);
    $shippingCost = (float)$shipCalc['shipping_cost'];
    $platformFee = (float)($pricing['platformFee'] ?? 0);

    $finalInr = max(0.00, $subtotal - $appliedCouponDiscount + $platformFee + $shippingCost);
    $amountPaise = (int)round($finalInr * 100);
} elseif (isset($input['amount']) && is_numeric($input['amount'])) {
    $amountPaise = (int)round((float)$input['amount']);
}

if ($amountPaise < 100) {
    http_response_code(400);
    echo json_encode(['error' => 'Minimum payable amount is 100 paise (₹1.00).']);
    exit;
}

$receipt = 'ds_rcpt_' . date('YmdHis') . '_' . bin2hex(random_bytes(3));
$payload = json_encode([
    'amount' => $amountPaise,
    'currency' => $currency,
    'receipt' => $receipt,
]);

if (!function_exists('curl_init')) {
    http_response_code(500);
    echo json_encode(['error' => 'PHP cURL extension is required to reach Razorpay API.']);
    exit;
}

$ch = curl_init('https://api.razorpay.com/v1/orders');
$caBundle = __DIR__ . '/../config/cacert.pem';
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $payload,
    CURLOPT_USERPWD => $keyId . ':' . $keySecret,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
    CURLOPT_TIMEOUT => 25,
    CURLOPT_CONNECTTIMEOUT => 12,
]);
if (file_exists($caBundle)) {
    curl_setopt($ch, CURLOPT_CAINFO, $caBundle);
}

$responseBody = curl_exec($ch);
$curlErr = curl_error($ch);
$httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($responseBody === false || $curlErr !== '') {
    error_log('[DreamSheets Razorpay] cURL error: ' . $curlErr);
    http_response_code(500);
    echo json_encode(['error' => 'Unable to connect to Razorpay API.']);
    exit;
}

$rzpData = json_decode($responseBody, true);

if ($httpCode === 401) {
    http_response_code(401);
    echo json_encode(['error' => $rzpData['error']['description'] ?? 'Razorpay authentication failed.']);
    exit;
}

if ($httpCode < 200 || $httpCode >= 300 || empty($rzpData['id'])) {
    error_log('[DreamSheets Razorpay] Order create error (' . $httpCode . '): ' . $responseBody);
    http_response_code(500);
    echo json_encode(['error' => $rzpData['error']['description'] ?? 'Failed to create Razorpay order.']);
    exit;
}

$_SESSION['razorpay_pending_order'] = [
    'order_id' => (string)$rzpData['id'],
    'amount_paise' => (int)$rzpData['amount'],
    'currency' => (string)$rzpData['currency'],
    'receipt' => $receipt,
    'created_at' => time(),
];

echo json_encode([
    'order_id' => (string)$rzpData['id'],
    'amount' => (int)$rzpData['amount'],
    'currency' => (string)$rzpData['currency'],
]);
