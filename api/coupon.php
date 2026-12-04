<?php
/**
 * DreamSheets Checkout & Cart Coupon API
 * POST /api/coupon.php
 *
 * Applies or removes a coupon code in session and returns updated cart pricing
 * plus fresh per-zone HMAC payment signatures for checkout.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../lib/Cart.php';
require_once __DIR__ . '/../lib/Coupon.php';
require_once __DIR__ . '/../lib/Shipping.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$input = json_decode($raw ?: '', true);
if (!is_array($input)) {
    $input = $_POST;
}

if (!verify_api_csrf($input)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Invalid security token. Please refresh the page.']);
    exit;
}

$action = strtolower(trim((string)($input['action'] ?? 'apply')));
$code = trim((string)($input['code'] ?? ''));
$email = trim((string)($input['email'] ?? ($_SESSION['customer_email'] ?? '')));
$phone = trim((string)($input['phone'] ?? ''));
$payNonce = trim((string)($input['payment_nonce'] ?? ''));

$cart = Cart::get();
$lines = $cart['lines'] ?? [];
$pricingBefore = $cart['pricing'] ?? Cart::calculatePricing($lines);
$subtotal = (float)($pricingBefore['sellingSubtotal'] ?? 0);

$ok = true;
$message = '';

if ($action === 'remove') {
    Coupon::remove();
    $message = 'Coupon removed.';
} else {
    if ($code === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Please enter a discount code.']);
        exit;
    }
    $res = Coupon::apply($code, $subtotal, $email, $phone);
    if (empty($res['valid'])) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => $res['error'] ?? 'Invalid discount code.']);
        exit;
    }
    $message = $res['message'] ?? ('Coupon ' . strtoupper($code) . ' applied!');
}

$updatedCart = Cart::get();
$pricing = $updatedCart['pricing'] ?? Cart::calculatePricing($updatedCart['lines'] ?? []);
$isFreeDelivery = !empty($pricing['isFreeDelivery']);
$basePaySubtotal = (float)($pricing['sellingSubtotal'] - $pricing['couponDiscount'] + $pricing['platformFee']);

$zoneSigMap = [];
if ($payNonce !== '') {
    foreach (Shipping::getActiveZones() as $sz) {
        $zId = (string)$sz['id'];
        $zStd = $isFreeDelivery ? 0.00 : max(0.00, (float)$sz['standard_fee']);
        $zExp = max(0.00, (float)$sz['express_fee']);
        $zoneSigMap[$zId] = [
            'standard' => sign_payment_intent(session_id(), max(0.00, $basePaySubtotal + $zStd), $payNonce),
            'express'  => sign_payment_intent(session_id(), max(0.00, $basePaySubtotal + $zExp), $payNonce),
        ];
    }
}

echo json_encode([
    'ok' => $ok,
    'message' => $message,
    'baseTotal' => $basePaySubtotal,
    'isFreeStandard' => $isFreeDelivery,
    'pricing' => [
        'sellingSubtotal' => (float)($pricing['sellingSubtotal'] ?? 0),
        'couponDiscount' => (float)($pricing['couponDiscount'] ?? 0),
        'coupon' => $pricing['coupon'] ?? null,
        'totalSavings' => (float)($pricing['totalSavings'] ?? 0),
        'isFreeDelivery' => $isFreeDelivery,
    ],
    'zoneSigMap' => $zoneSigMap,
]);
