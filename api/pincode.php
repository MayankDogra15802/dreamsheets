<?php
/**
 * DreamSheets PIN Code Lookup & Shipping Rate Endpoint
 * GET /api/pincode.php?pin=121001
 *
 * Resolves Indian 6-digit PIN code -> City, State, and matched PIN-code shipping zone.
 * Uses PostalPincode API with 2s timeout + fast built-in Indian PIN prefix fallback.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../lib/Cart.php';
require_once __DIR__ . '/../lib/Shipping.php';

header('Content-Type: application/json; charset=UTF-8');

$pin = preg_replace('/\D/', '', (string)($_GET['pin'] ?? ''));
if (strlen($pin) !== 6) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Please enter a valid 6-digit PIN code.']);
    exit;
}

$city = '';
$state = '';

// 1. Try live India Post API (fast 2s timeout)
if (function_exists('curl_init')) {
    $ch = curl_init('https://api.postalpincode.in/pincode/' . $pin);
    $caBundle = __DIR__ . '/../config/cacert.pem';
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 2,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_USERAGENT => 'DreamSheets/1.0',
    ]);
    if (file_exists($caBundle)) {
        curl_setopt($ch, CURLOPT_CAINFO, $caBundle);
    }
    $resp = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($resp && $httpCode === 200) {
        $json = json_decode($resp, true);
        if (is_array($json) && ($json[0]['Status'] ?? '') === 'Success' && !empty($json[0]['PostOffice'][0])) {
            $po = $json[0]['PostOffice'][0];
            $city = trim((string)($po['District'] ?? $po['Block'] ?? $po['Name'] ?? ''));
            $state = trim((string)($po['State'] ?? ''));
        }
    }
}

// 2. Local Delhi (110xxx) & Haryana (121xxx - 136xxx) PIN prefix map
if ($city === '' || $state === '') {
    $prefixMap = [
        // Delhi
        '110' => ['New Delhi', 'Delhi'],
        // Haryana
        '121' => ['Faridabad', 'Haryana'],
        '122' => ['Gurugram', 'Haryana'],
        '123' => ['Rewari', 'Haryana'],
        '124' => ['Rohtak', 'Haryana'],
        '125' => ['Hisar', 'Haryana'],
        '126' => ['Jind', 'Haryana'],
        '127' => ['Bhiwani', 'Haryana'],
        '131' => ['Sonipat', 'Haryana'],
        '132' => ['Panipat / Karnal', 'Haryana'],
        '133' => ['Ambala', 'Haryana'],
        '134' => ['Panchkula', 'Haryana'],
        '135' => ['Yamunanagar', 'Haryana'],
        '136' => ['Kurukshetra / Kaithal', 'Haryana'],
    ];

    $p3 = substr($pin, 0, 3);
    if (isset($prefixMap[$p3])) {
        if ($city === '') $city = $prefixMap[$p3][0];
        if ($state === '') $state = $prefixMap[$p3][1];
    }
}

$cart = Cart::get();
$pricing = $cart['pricing'] ?? [];
$isFree = !empty($cart['lines']) && !empty($pricing['isFreeDelivery']);
$ship = Shipping::calculate($pin, 'standard', $isFree, $city);

echo json_encode([
    'ok' => true,
    'pin' => $pin,
    'city' => $city,
    'state' => $state,
    'zone_id' => $ship['zone_id'],
    'zone_name' => $ship['zone_name'],
    'standard_fee' => $ship['standard_fee'],
    'express_fee' => $ship['express_fee'],
]);
