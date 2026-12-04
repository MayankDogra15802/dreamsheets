<?php
/**
 * Razorpay Standard Checkout - Step 3: Verify Payment Signature
 * POST /api/verify-payment (or /api/verify-payment.php)
 */

require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

if (empty($_SESSION['customer_email'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Please log in to verify payment.']);
    exit;
}

$raw = file_get_contents('php://input');
$input = json_decode($raw ?: '', true);
if (!is_array($input)) {
    $input = $_POST;
}

if (!verify_api_csrf($input)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Invalid CSRF security token.']);
    exit;
}

$rzpOrderId = trim((string)($input['razorpay_order_id'] ?? ''));
$rzpPaymentId = trim((string)($input['razorpay_payment_id'] ?? ''));
$rzpSignature = trim((string)($input['razorpay_signature'] ?? ''));

if ($rzpOrderId === '' || $rzpPaymentId === '' || $rzpSignature === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Missing required Razorpay payment verification fields.']);
    exit;
}

$keySecret = defined('RAZORPAY_KEY_SECRET') ? RAZORPAY_KEY_SECRET : '';
if ($keySecret === '') {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Razorpay secret key is not configured.']);
    exit;
}

$expectedSignature = hash_hmac('sha256', $rzpOrderId . '|' . $rzpPaymentId, $keySecret);

if (!hash_equals($expectedSignature, $rzpSignature)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Payment signature mismatch. Payment not verified.']);
    exit;
}

$_SESSION['razorpay_verified_payment'] = [
    'order_id' => $rzpOrderId,
    'payment_id' => $rzpPaymentId,
    'signature' => $rzpSignature,
    'verified_at' => time(),
];

echo json_encode([
    'ok' => true,
    'verified' => true,
    'razorpay_order_id' => $rzpOrderId,
    'razorpay_payment_id' => $rzpPaymentId,
]);
