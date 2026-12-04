<?php
/**
 * DreamSheets - Cart API Endpoint (JSON)
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../lib/Cart.php';
require_once __DIR__ . '/../lib/Coupon.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $cart = Cart::get();
        $cart['saved'] = array_values(Cart::getSaved());
        $cart['coupon'] = Coupon::getApplied((float)($cart['subtotal'] ?? 0));
        echo json_encode($cart);
        exit;
    }

    $input = json_decode(file_get_contents('php://input') ?: '', true) ?? [];

    if ($method === 'POST') {
        $action = $input['action'] ?? '';

        if ($action === 'apply_coupon') {
            $code = $input['code'] ?? $input['coupon_code'] ?? '';
            $cart = Cart::get();
            $sSubtotal = (float)($cart['subtotal'] ?? 0);
            $res = Coupon::apply($code, $sSubtotal);
            if (!$res['valid']) {
                http_response_code(400);
                echo json_encode(['error' => $res['error']]);
                exit;
            }
            $cart['coupon'] = Coupon::getApplied($sSubtotal);
            $cart['saved'] = array_values(Cart::getSaved());
            echo json_encode($cart);
            exit;
        }

        if ($action === 'remove_coupon') {
            Coupon::remove();
            $cart = Cart::get();
            $cart['coupon'] = null;
            $cart['saved'] = array_values(Cart::getSaved());
            echo json_encode($cart);
            exit;
        }

        if ($action === 'save_for_later') {
            $lineId = $input['lineId'] ?? '';
            $cart = Cart::saveForLater($lineId);
            $cart['saved'] = array_values(Cart::getSaved());
            echo json_encode($cart);
            exit;
        }

        if ($action === 'move_to_cart') {
            $savedId = $input['savedId'] ?? '';
            $cart = Cart::moveToCart($savedId);
            $cart['saved'] = array_values(Cart::getSaved());
            echo json_encode($cart);
            exit;
        }

        if ($action === 'remove_saved') {
            $savedId = $input['savedId'] ?? '';
            Cart::removeSaved($savedId);
            $cart = Cart::get();
            $cart['saved'] = array_values(Cart::getSaved());
            echo json_encode($cart);
            exit;
        }

        $variantId = $input['variantId'] ?? '';
        $quantity = (int)($input['quantity'] ?? 1);
        $meta = $input['meta'] ?? [];

        if (empty($variantId)) {
            http_response_code(400);
            echo json_encode(['error' => 'Variant ID is required']);
            exit;
        }

        $cart = Cart::add($variantId, $quantity, $meta);
        echo json_encode($cart);
        exit;
    }

    if ($method === 'PATCH') {
        $lineId = $input['lineId'] ?? '';
        $quantity = (int)($input['quantity'] ?? 0);

        if (empty($lineId)) {
            http_response_code(400);
            echo json_encode(['error' => 'Line ID is required']);
            exit;
        }

        $cart = Cart::update($lineId, $quantity);
        echo json_encode($cart);
        exit;
    }

    if ($method === 'DELETE') {
        $lineId = $input['lineId'] ?? $_GET['lineId'] ?? '';
        if (empty($lineId)) {
            http_response_code(400);
            echo json_encode(['error' => 'Line ID is required']);
            exit;
        }

        $cart = Cart::remove($lineId);
        echo json_encode($cart);
        exit;
    }

    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed']);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}
