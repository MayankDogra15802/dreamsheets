<?php
/**
 * DreamSheets - Custom Storefront Checkout (Hosted on Our Domain)
 * Provides a frictionless, luxurious checkout experience completely on our domain,
 * ensuring users never get redirected to third-party domains.
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/lib/Cart.php';
require_once __DIR__ . '/lib/Coupon.php';
require_once __DIR__ . '/lib/Shipping.php';
require_once __DIR__ . '/lib/OrderStore.php';

$cart = Cart::get();
$lines = $cart['lines'] ?? [];
$pricing = $cart['pricing'] ?? Cart::calculatePricing($lines);

// If cart is empty, redirect to cart page
if (empty($lines) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /cart");
    exit;
}

// Require customer login before checkout / payment
if (empty($_SESSION['customer_email'])) {
    $_SESSION['flash_notice'] = 'Please log in to complete your payment.';
    header("Location: /account.php?redirect=" . urlencode('/checkout'));
    exit;
}

$errors = [];
$customerEmail = $_SESSION['customer_email'] ?? '';
$customerName = $_SESSION['customer_name'] ?? '';

// Pre-fill fields if user is logged in
$nameParts = explode(' ', $customerName, 2);
$defaultFirstName = $nameParts[0] ?? '';
$defaultLastName = $nameParts[1] ?? '';

// Handle Checkout Form Submission (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_post();
    $action = $_POST['action'] ?? 'place_order';

    if ($action === 'apply_coupon') {
        $couponCode = trim($_POST['coupon_code'] ?? '');
        $res = Coupon::apply($couponCode, (float)$pricing['sellingSubtotal']);
        if (!$res['valid']) {
            $errors['coupon'] = $res['error'] ?? 'Invalid coupon code';
        } else {
            $_SESSION['flash_notice'] = "Coupon " . strtoupper($couponCode) . " applied successfully!";
        }
        header("Location: /checkout");
        exit;
    }

    if ($action === 'remove_coupon') {
        Coupon::remove();
        header("Location: /checkout");
        exit;
    }

    if ($action === 'place_order') {
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $apartment = trim($_POST['apartment'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $state = trim($_POST['state'] ?? '');
        $pin = trim($_POST['pin'] ?? '');
        $country = trim($_POST['country'] ?? 'India');
        $shippingMethod = $_POST['shipping_method'] ?? 'standard';
        $paymentMethod = $_POST['payment_method'] ?? 'upi';
        $gatewayPaymentId = trim($_POST['gateway_payment_id'] ?? '');
        $gatewayStatus = trim($_POST['gateway_status'] ?? '');

        if (!in_array($paymentMethod, ['upi', 'gpay', 'card', 'netbanking'], true)) {
            $errors['payment'] = 'Cash on Delivery is disabled. Only prepaid orders are accepted.';
        }

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address.';
        }
        if (empty($phone)) {
            $errors['phone'] = 'Please enter your contact phone number.';
        }
        if (empty($firstName)) {
            $errors['first_name'] = 'Please enter your first name.';
        }
        if (empty($address)) {
            $errors['address'] = 'Please enter your street delivery address.';
        }
        if (empty($city)) {
            $errors['city'] = 'Please enter your city.';
        }
        if (empty($state)) {
            $errors['state'] = 'Please select or enter your state.';
        }
        if (empty($pin)) {
            $errors['pin'] = 'Please enter your PIN / postal code.';
        }

        if (empty($lines)) {
            $errors['cart'] = 'Your cart is empty. Please add items to proceed.';
        }

        if (empty($errors)) {
            $subtotalAmount = (float)($pricing['sellingSubtotal'] ?? 0);
            $freeThreshold = defined('FREE_SHIPPING_THRESHOLD') ? (float)FREE_SHIPPING_THRESHOLD : 0.00;

            // Re-validate any active coupon against checkout email & phone (prevents 1-use coupon abuse)
            $activeCouponCode = $pricing['coupon']['code'] ?? '';
            $appliedCouponDiscount = (float)($pricing['couponDiscount'] ?? 0);
            $hasFreeShipCoupon = !empty($pricing['coupon']['free_shipping']);
            if (!empty($activeCouponCode)) {
                $couponCheck = Coupon::validate($activeCouponCode, $subtotalAmount, $email, $phone);
                if (!$couponCheck['valid']) {
                    Coupon::remove();
                    $errors['payment'] = $couponCheck['error'];
                } else {
                    $appliedCouponDiscount = (float)$couponCheck['discount'];
                    $hasFreeShipCoupon = !empty($couponCheck['coupon']['free_shipping']);
                }
            }

            // Dedicated PIN-code-wise shipping calculation (lib/Shipping.php + shipping_zones table)
            $isFreeStandard = (($freeThreshold > 0 && $subtotalAmount >= $freeThreshold) || $hasFreeShipCoupon);
            $shipCalc = Shipping::calculate($pin, $shippingMethod, $isFreeStandard, $city);
            $shippingCost = (float)$shipCalc['shipping_cost'];
            $shippingMethodName = $shipCalc['method_label'];
            $deliveryEstimate = $shipCalc['delivery_estimate'];

            // Recalculate final order totals strictly on server (never trust client prices)
            $orderFinalAmount = max(0.00, $subtotalAmount - $appliedCouponDiscount + (float)$pricing['platformFee'] + $shippingCost);

            // Server-side Razorpay signature & amount verification (Prepaid-only enforcement)
            $rzpOrderId = trim($_POST['razorpay_order_id'] ?? '');
            $rzpPaymentId = trim($_POST['gateway_payment_id'] ?? '');
            $gatewaySig = trim($_POST['gateway_signature'] ?? '');
            $pendingRzp = $_SESSION['razorpay_pending_order'] ?? null;
            $verifiedRzp = $_SESSION['razorpay_verified_payment'] ?? null;
            $expectedPaise = (int)round($orderFinalAmount * 100);
            $rzpSecret = defined('RAZORPAY_KEY_SECRET') ? RAZORPAY_KEY_SECRET : '';
            $expectedSig = ($rzpOrderId !== '' && $rzpPaymentId !== '' && $rzpSecret !== '')
                ? hash_hmac('sha256', $rzpOrderId . '|' . $rzpPaymentId, $rzpSecret)
                : '';

            $isRzpValid = (
                $gatewayStatus === 'PAID'
                && $expectedSig !== ''
                && hash_equals($expectedSig, $gatewaySig)
                && is_array($pendingRzp) && ($pendingRzp['order_id'] ?? '') === $rzpOrderId
                && (int)($pendingRzp['amount_paise'] ?? -1) === $expectedPaise
                && is_array($verifiedRzp) && ($verifiedRzp['order_id'] ?? '') === $rzpOrderId
                && ($verifiedRzp['payment_id'] ?? '') === $rzpPaymentId
            );

            if (!$isRzpValid) {
                $errors['payment'] = 'Payment verification failed on server. Please complete prepaid payment via Razorpay.';
            }
        }

        if (empty($errors)) {

            // Generate unique Order ID on our domain
            $orderId = 'DS-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));

            $orderItems = [];
            foreach ($lines as $line) {
                $merch = $line['merchandise'];
                $orderItems[] = [
                    'id' => $line['id'],
                    'title' => $merch['product']['title'] ?? 'Bedding Set',
                    'variantTitle' => $merch['title'] ?? 'Standard',
                    'quantity' => $line['quantity'],
                    'price' => (float)($merch['price']['amount'] ?? 999),
                    'total' => (float)($merch['price']['amount'] ?? 999) * (int)$line['quantity'],
                    'image' => $merch['image']['url'] ?? '/public/images/cat-bedsheet-sets.jpg',
                    'handle' => $merch['product']['handle'] ?? ''
                ];
            }

            $orderData = [
                'id' => $orderId,
                'orderNumber' => $orderId,
                'customer' => [
                    'firstName' => $firstName,
                    'lastName' => $lastName,
                    'fullName' => $firstName . ' ' . $lastName,
                    'email' => $email,
                    'phone' => $phone,
                    'address' => $address,
                    'apartment' => $apartment,
                    'city' => $city,
                    'state' => $state,
                    'pin' => $pin,
                    'country' => $country
                ],
                'shippingMethod' => $shippingMethodName,
                'shippingCost' => $shippingCost,
                'paymentMethod' => 'razorpay',
                'paymentStatus' => 'PAID',
                'paymentRef' => $rzpPaymentId ?: $gatewayPaymentId,
                'razorpayOrderId' => $rzpOrderId,
                'paymentMethodLabel' => 'Razorpay (Verified)',
                'pricing' => [
                    'sellingSubtotal' => (float)$pricing['sellingSubtotal'],
                    'productDiscount' => (float)$pricing['productDiscount'],
                    'couponDiscount' => (float)$pricing['couponDiscount'],
                    'platformFee' => (float)$pricing['platformFee'],
                    'shippingCost' => $shippingCost,
                    'totalAmount' => $orderFinalAmount,
                    'totalSavings' => (float)$pricing['totalSavings']
                ],
                'items' => $orderItems,
                'status' => 'Confirmed',
                'createdAt' => date('Y-m-d H:i:s'),
                'deliveryEstimate' => $deliveryEstimate ?? date('D, d M Y', strtotime('+4 days'))
            ];

            // Store in Session
            $_SESSION['last_order'] = $orderData;
            if (!isset($_SESSION['customer_orders'])) {
                $_SESSION['customer_orders'] = [];
            }
            $_SESSION['customer_orders'][$orderId] = $orderData;

            // Also keep customer email and name in session for account convenience
            if (empty($_SESSION['customer_email'])) {
                $_SESSION['customer_email'] = $email;
                $_SESSION['customer_name'] = $firstName . ' ' . $lastName;
            }

            // Persist order across storage layers (JSON backup + Relational Database)
            OrderStore::save($orderData);

            // Record coupon redemption if a coupon was used
            if (!empty($activeCouponCode)) {
                Coupon::recordRedemption($activeCouponCode, $orderId, $email, $phone, $appliedCouponDiscount);
            }

            // Send rate-limited order confirmation email (max 3 per recipient/IP per 24h)
            require_once __DIR__ . '/lib/Mailer.php';
            Mailer::sendOrderConfirmation($orderData);

            // Clear Cart, active coupon, and Razorpay session state
            Cart::clear();
            Coupon::remove();
            unset($_SESSION['razorpay_pending_order'], $_SESSION['razorpay_verified_payment']);

            // Redirect to Order Success Confirmation Page on our domain
            header("Location: /order-success?order_id=" . urlencode($orderId));
            exit;
        }
    }
}

$pageTitle = "Secure Checkout";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($pageTitle . ' | ' . SITE_NAME); ?></title>
  <link rel="stylesheet" href="/public/css/style.css">
  <style>
    :root {
      --checkout-bg: #FAF8F5;
      --checkout-card: #FFFFFF;
      --checkout-border: #E8E2D9;
      --checkout-text: #1C1C1A;
      --checkout-muted: #6B665E;
      --checkout-green: #1B3B2B;
      --checkout-gold: #C49A6C;
    }
    body.checkout-body {
      background-color: var(--checkout-bg);
      color: var(--checkout-text);
      font-family: var(--font-sans);
      margin: 0;
      padding: 0;
      min-height: 100vh;
    }
    .checkout-header {
      background: #FFFFFF;
      border-bottom: 1px solid var(--checkout-border);
      padding: 1rem 0;
      position: sticky;
      top: 0;
      z-index: 50;
    }
    .checkout-header-inner {
      max-width: 1200px;
      margin: 0 auto;
      padding: 0 1.5rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .checkout-logo {
      display: inline-flex;
      align-items: center;
      gap: 0.65rem;
      text-decoration: none;
      color: var(--checkout-text);
    }
    .checkout-logo .logo-badge {
      width: 36px;
      height: 36px;
      border-radius: 50%;
      background: var(--checkout-green);
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .checkout-logo .logo-text {
      font-family: var(--font-serif);
      font-size: 1.35rem;
      font-weight: 600;
      letter-spacing: -0.02em;
    }
    .checkout-badge-security {
      display: inline-flex;
      align-items: center;
      gap: 0.4rem;
      font-size: 0.82rem;
      color: var(--checkout-green);
      font-weight: 600;
      background: #EAF4EE;
      padding: 0.35rem 0.85rem;
      border-radius: 999px;
    }
    .checkout-container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 2rem 1.5rem 5rem;
    }
    .checkout-grid {
      display: grid;
      grid-template-columns: 1.25fr 0.95fr;
      gap: 2.5rem;
      align-items: start;
    }
    @media (max-width: 960px) {
      .checkout-grid {
        grid-template-columns: 1fr;
      }
      .checkout-summary-col {
        order: -1;
      }
    }
    .checkout-card {
      background: var(--checkout-card);
      border: 1px solid var(--checkout-border);
      border-radius: 1.25rem;
      padding: 1.75rem 2rem;
      box-shadow: 0 2px 12px rgba(0,0,0,0.02);
      margin-bottom: 1.5rem;
    }
    .checkout-card-title {
      font-family: var(--font-serif);
      font-size: 1.25rem;
      font-weight: 600;
      margin: 0 0 1.25rem;
      color: var(--checkout-text);
      display: flex;
      align-items: center;
      gap: 0.6rem;
    }
    .form-row {
      display: flex;
      gap: 1rem;
      margin-bottom: 1rem;
    }
    .form-col {
      flex: 1;
    }
    .form-group {
      margin-bottom: 1rem;
    }
    .form-label {
      display: block;
      font-size: 0.82rem;
      font-weight: 600;
      margin-bottom: 0.35rem;
      color: var(--checkout-text);
    }
    .form-input, .form-select {
      width: 100%;
      box-sizing: border-box;
      padding: 0.75rem 1rem;
      border-radius: 0.65rem;
      border: 1px solid var(--checkout-border);
      background: #FFFFFF;
      font-size: 0.92rem;
      outline: none;
      transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }
    .form-input:focus, .form-select:focus {
      border-color: var(--checkout-green);
      box-shadow: 0 0 0 3px rgba(27, 59, 43, 0.1);
    }
    .form-error {
      color: #D32F2F;
      font-size: 0.78rem;
      margin-top: 0.3rem;
      font-weight: 500;
    }
    .radio-card {
      border: 1px solid var(--checkout-border);
      border-radius: 0.75rem;
      padding: 1rem 1.25rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 0.75rem;
      cursor: pointer;
      transition: all 0.2s ease;
      background: #FFFFFF;
    }
    .radio-card:hover {
      border-color: var(--checkout-green);
    }
    .radio-card.active {
      border-color: var(--checkout-green);
      background: #F4F8F5;
      box-shadow: 0 0 0 1px var(--checkout-green);
    }
    .radio-left {
      display: flex;
      align-items: center;
      gap: 0.85rem;
    }
    .radio-left input[type="radio"] {
      accent-color: var(--checkout-green);
      width: 17px;
      height: 17px;
    }
    .order-item-row {
      display: flex;
      align-items: center;
      gap: 1rem;
      padding: 0.85rem 0;
      border-bottom: 1px solid #F0EAE1;
    }
    .order-item-img {
      position: relative;
      width: 58px;
      height: 58px;
      border-radius: 0.5rem;
      overflow: hidden;
      background: #EFECE6;
      flex-shrink: 0;
    }
    .order-item-img img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    .order-item-badge {
      position: absolute;
      top: -4px;
      right: -4px;
      background: var(--checkout-green);
      color: #fff;
      font-size: 0.7rem;
      font-weight: 700;
      width: 20px;
      height: 20px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: 0 1px 4px rgba(0,0,0,0.2);
    }
    .price-line {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 0.45rem 0;
      font-size: 0.9rem;
      color: var(--checkout-muted);
    }
    .price-line.total-line {
      border-top: 1px solid var(--checkout-border);
      padding-top: 0.85rem;
      margin-top: 0.5rem;
      font-size: 1.15rem;
      font-weight: 700;
      color: var(--checkout-text);
    }
    .btn-complete-order {
      width: 100%;
      background: var(--checkout-green);
      color: #FFFFFF;
      padding: 1rem 1.5rem;
      border: none;
      border-radius: 999px;
      font-size: 1rem;
      font-weight: 600;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 0.5rem;
      transition: background-color 0.2s ease, transform 0.1s ease;
      box-shadow: 0 4px 14px rgba(27, 59, 43, 0.25);
    }
    .btn-complete-order:hover {
      background: #142D21;
    }
    .btn-complete-order:active {
      transform: scale(0.99);
    }
    .checkout-nav-breadcrumbs {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      font-size: 0.82rem;
      color: var(--checkout-muted);
      margin-bottom: 1.5rem;
    }
    .checkout-nav-breadcrumbs a {
      color: var(--checkout-green);
      text-decoration: none;
      font-weight: 500;
    }
    .checkout-nav-breadcrumbs a:hover {
      text-decoration: underline;
    }
  </style>
</head>
<body class="checkout-body">

  <!-- Header with DreamSheets Logo pointing to our storefront domain -->
  <header class="checkout-header">
    <div class="checkout-header-inner">
      <a href="/" class="checkout-logo" title="Back to DreamSheets Home">
        <span class="logo-badge">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M5 13.5C5 11.5 7 10 12 10C17 10 19 11.5 19 13.5V17C19 18 18.2 18.8 17.2 18.8H6.8C5.8 18.8 5 18 5 17V13.5Z" />
            <path d="M7.5 10V7.8C7.5 6.8 8.3 6 9.3 6H14.7C15.7 6 16.5 6.8 16.5 7.8V10" stroke="#E5D3B3" />
            <path d="M5 14.2C8 13.3 16 13.3 19 14.2" />
          </svg>
        </span>
        <span class="logo-text">DreamSheets</span>
      </a>

      <div class="checkout-badge-security">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
          <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
          <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
        </svg>
        <span>100% Secure Checkout</span>
      </div>
    </div>
  </header>

  <!-- Checkout Content -->
  <div class="checkout-container">
    <div class="checkout-nav-breadcrumbs">
      <a href="/cart">&larr; Return to Bag</a>
      <span>/</span>
      <span style="font-weight: 600; color: var(--checkout-text);">Checkout</span>
      <span>/</span>
      <span>Order Confirmation</span>
    </div>

<?php
  // Generate server-signed payment intent tokens per PIN-code shipping zone
  $payNonce = bin2hex(random_bytes(16));
  $basePaySubtotal = (float)($pricing['sellingSubtotal'] - $pricing['couponDiscount'] + $pricing['platformFee']);
  $isFreeDeliveryFlag = !empty($pricing['isFreeDelivery']);
  $activeShippingZones = Shipping::getActiveZones();
  $zoneSigMap = [];
  foreach ($activeShippingZones as $sz) {
      $zId = (string)$sz['id'];
      $zStd = $isFreeDeliveryFlag ? 0.00 : max(0.00, (float)$sz['standard_fee']);
      $zExp = max(0.00, (float)$sz['express_fee']);
      $zoneSigMap[$zId] = [
          'standard' => sign_payment_intent(session_id(), max(0.00, $basePaySubtotal + $zStd), $payNonce),
          'express'  => sign_payment_intent(session_id(), max(0.00, $basePaySubtotal + $zExp), $payNonce),
      ];
  }
  $initialShipping = Shipping::calculate((string)($_POST['pin'] ?? ($customerData['pin'] ?? '')), 'standard', $isFreeDeliveryFlag, (string)($_POST['city'] ?? ($customerData['city'] ?? '')));
?>
    <form method="POST" id="checkoutForm">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="place_order">
      <input type="hidden" name="payment_nonce" id="payment_nonce" value="<?php echo htmlspecialchars($payNonce); ?>">
      <input type="hidden" name="razorpay_order_id" id="razorpay_order_id" value="">
      <input type="hidden" name="gateway_payment_id" id="gateway_payment_id" value="">
      <input type="hidden" name="gateway_status" id="gateway_status" value="">
      <input type="hidden" name="gateway_signature" id="gateway_signature" value="">

      <div class="checkout-grid">
        <!-- LEFT COLUMN: Customer Information, Shipping & Payment -->
        <div class="checkout-form-col">

          <!-- 1. Contact Information -->
          <div class="checkout-card">
            <h2 class="checkout-card-title">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
              </svg>
              Contact Information
            </h2>

            <div class="form-row">
              <div class="form-col">
                <label class="form-label" for="email">Email Address *</label>
                <input type="email" id="email" name="email" class="form-input" required 
                       placeholder="you@example.com" value="<?php echo htmlspecialchars($_POST['email'] ?? $customerEmail); ?>">
                <?php if (!empty($errors['email'])): ?>
                  <div class="form-error"><?php echo htmlspecialchars($errors['email']); ?></div>
                <?php endif; ?>
              </div>
              <div class="form-col">
                <label class="form-label" for="phone">Phone Number *</label>
                <input type="tel" id="phone" name="phone" class="form-input" required 
                       placeholder="+91 98765 43210" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                <?php if (!empty($errors['phone'])): ?>
                  <div class="form-error"><?php echo htmlspecialchars($errors['phone']); ?></div>
                <?php endif; ?>
              </div>
            </div>

            <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.82rem; color: var(--checkout-muted); cursor: pointer; margin-top: 0.5rem;">
              <input type="checkbox" name="newsletter" value="1" checked style="accent-color: var(--checkout-green);">
              Email me with news and exclusive bedroom style offers
            </label>
          </div>

          <!-- 2. Delivery Address -->
          <div class="checkout-card">
            <h2 class="checkout-card-title">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                <circle cx="12" cy="10" r="3"></circle>
              </svg>
              Shipping Address
            </h2>

            <div class="form-group">
              <label class="form-label" for="country">Country / Region</label>
              <select id="country" name="country" class="form-select">
                <option value="India" selected>🇮🇳 India</option>
                <option value="United States">🇺🇸 United States</option>
                <option value="United Kingdom">🇬🇧 United Kingdom</option>
                <option value="United Arab Emirates">🇦🇪 United Arab Emirates</option>
                <option value="Canada">🇨🇦 Canada</option>
                <option value="Australia">🇦🇺 Australia</option>
              </select>
            </div>

            <div class="form-row">
              <div class="form-col">
                <label class="form-label" for="first_name">First Name *</label>
                <input type="text" id="first_name" name="first_name" class="form-input" required 
                       placeholder="First name" value="<?php echo htmlspecialchars($_POST['first_name'] ?? $defaultFirstName); ?>">
                <?php if (!empty($errors['first_name'])): ?>
                  <div class="form-error"><?php echo htmlspecialchars($errors['first_name']); ?></div>
                <?php endif; ?>
              </div>
              <div class="form-col">
                <label class="form-label" for="last_name">Last Name</label>
                <input type="text" id="last_name" name="last_name" class="form-input" 
                       placeholder="Last name" value="<?php echo htmlspecialchars($_POST['last_name'] ?? $defaultLastName); ?>">
              </div>
            </div>

            <div class="form-row">
              <div class="form-col">
                <label class="form-label" for="pin">PIN Code *</label>
                <input type="text" id="pin" name="pin" class="form-input" required maxlength="6" inputmode="numeric"
                       placeholder="Check PIN code" value="<?php echo htmlspecialchars($_POST['pin'] ?? ''); ?>">
                <div id="pinLookupStatus" style="font-size: 0.74rem; color: var(--checkout-green); margin-top: 0.25rem; min-height: 1rem;"></div>
                <?php if (!empty($errors['pin'])): ?>
                  <div class="form-error"><?php echo htmlspecialchars($errors['pin']); ?></div>
                <?php endif; ?>
              </div>
              <div class="form-col">
                <label class="form-label" for="city">City *</label>
                <input type="text" id="city" name="city" class="form-input" required 
                       placeholder="Type city" value="<?php echo htmlspecialchars($_POST['city'] ?? ''); ?>">
                <?php if (!empty($errors['city'])): ?>
                  <div class="form-error"><?php echo htmlspecialchars($errors['city']); ?></div>
                <?php endif; ?>
              </div>
              <div class="form-col">
                <label class="form-label" for="state">State *</label>
                <input type="text" id="state" name="state" class="form-input" required 
                       placeholder="Type state" value="<?php echo htmlspecialchars($_POST['state'] ?? ''); ?>">
                <?php if (!empty($errors['state'])): ?>
                  <div class="form-error"><?php echo htmlspecialchars($errors['state']); ?></div>
                <?php endif; ?>
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="address">Street Address *</label>
              <input type="text" id="address" name="address" class="form-input" required 
                     placeholder="Flat, house no., building, apartment, street" value="<?php echo htmlspecialchars($_POST['address'] ?? ''); ?>">
              <?php if (!empty($errors['address'])): ?>
                <div class="form-error"><?php echo htmlspecialchars($errors['address']); ?></div>
              <?php endif; ?>
            </div>

            <div class="form-group">
              <label class="form-label" for="apartment">Apartment, Suite, Unit (Optional)</label>
              <input type="text" id="apartment" name="apartment" class="form-input" 
                     placeholder="Apartment, suite, landmark, etc." value="<?php echo htmlspecialchars($_POST['apartment'] ?? ''); ?>">
            </div>
          </div>

          <!-- Shipping Method & Prepaid Payment Method defaults -->
          <input type="hidden" name="shipping_method" value="standard">
          <input type="hidden" name="payment_method" value="upi">

        </div>

        <!-- RIGHT COLUMN: Order Summary Sidebar -->
        <div class="checkout-summary-col">
          <div style="position: sticky; top: 5.5rem;">
            <div class="checkout-card">
            <h2 class="checkout-card-title">
              <span>Order Summary</span>
              <span style="font-size: 0.82rem; font-family: var(--font-sans); color: var(--checkout-muted); font-weight: normal;">
                (<?php echo count($lines); ?> <?php echo count($lines) === 1 ? 'item' : 'items'; ?>)
              </span>
            </h2>

            <!-- Items List -->
            <div style="margin-bottom: 1.5rem; max-height: 280px; overflow-y: auto;">
              <?php foreach ($lines as $line): ?>
                <?php 
                  $merch = $line['merchandise'];
                  $lineTotal = (float)($merch['price']['amount'] ?? 999) * (int)$line['quantity'];
                ?>
                <div class="order-item-row">
                  <div class="order-item-img">
                    <img src="<?php echo htmlspecialchars($merch['image']['url'] ?? '/public/images/cat-bedsheet-sets.jpg'); ?>" 
                         alt="<?php echo htmlspecialchars($merch['product']['title'] ?? 'Bedding Item'); ?>">
                    <span class="order-item-badge"><?php echo $line['quantity']; ?></span>
                  </div>
                  <div style="flex: 1;">
                    <div style="font-size: 0.88rem; font-weight: 600; line-height: 1.25;">
                      <?php echo htmlspecialchars($merch['product']['title'] ?? 'Bedding Item'); ?>
                    </div>
                    <div style="font-size: 0.75rem; color: var(--checkout-muted); margin-top: 0.2rem;">
                      Size: <?php echo htmlspecialchars($merch['title'] ?? 'Standard'); ?>
                    </div>
                  </div>
                  <div style="font-size: 0.92rem; font-weight: 700; color: var(--checkout-green);">
                    <?php echo formatPrice($lineTotal); ?>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>

            <!-- Discount Code Input Box -->
            <div style="margin-bottom: 1rem;">
              <div style="display: flex; align-items: center; gap: 0.5rem; border: 1px solid var(--checkout-border); border-radius: 0.65rem; padding: 0.45rem 0.75rem; background: #fff;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--checkout-muted)" stroke-width="1.8" style="flex-shrink: 0;">
                  <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                  <line x1="7" y1="7" x2="7.01" y2="7"></line>
                </svg>
                <input type="text" id="checkoutCouponInput" placeholder="Discount code"
                       value="<?php echo htmlspecialchars($pricing['coupon']['code'] ?? ''); ?>"
                       style="border: none; outline: none; flex: 1; font-size: 0.88rem; background: transparent; color: var(--checkout-text); text-transform: uppercase;">
                <button type="button" id="checkoutApplyCouponBtn" onclick="applyCheckoutCoupon()"
                        style="border: none; background: transparent; color: #2563EB; font-weight: 700; font-size: 0.85rem; cursor: pointer; padding: 0.25rem 0.35rem;">
                  Apply
                </button>
              </div>
              <?php
                $autoCouponNotice = $_SESSION['dreamsheets_coupon_notice'] ?? '';
                unset($_SESSION['dreamsheets_coupon_notice']);
              ?>
              <div id="checkoutCouponMsg" style="font-size: 0.76rem; margin-top: 0.35rem; min-height: 1rem; color: <?php echo $autoCouponNotice !== '' ? '#DC2626' : 'var(--checkout-green)'; ?>;">
                <?php if (!empty($pricing['coupon']['code'])): ?>
                  ✓ Code <strong><?php echo htmlspecialchars($pricing['coupon']['code']); ?></strong> applied
                  <button type="button" onclick="removeCheckoutCoupon()" style="border:none; background:transparent; color:#DC2626; font-size:0.75rem; font-weight:600; cursor:pointer; margin-left:0.4rem; text-decoration:underline;">Remove</button>
                <?php elseif ($autoCouponNotice !== ''): ?>
                  <?php echo htmlspecialchars($autoCouponNotice); ?>
                <?php endif; ?>
              </div>
            </div>

            <!-- Price Breakdown -->
            <div style="border-top: 1px solid var(--checkout-border); padding-top: 1rem;">
              <div class="price-line">
                <span>Subtotal (<?php echo $pricing['totalQuantity'] ?? count($lines); ?> items)</span>
                <span id="summarySubtotalVal"><?php echo formatPrice($pricing['sellingSubtotal'] ?? 0); ?></span>
              </div>

              <?php if (!empty($pricing['productDiscount']) && $pricing['productDiscount'] > 0): ?>
                <div class="price-line" style="color: #2E7D32;">
                  <span>Product Savings</span>
                  <span>- <?php echo formatPrice($pricing['productDiscount']); ?></span>
                </div>
              <?php endif; ?>

              <div class="price-line" id="summaryDiscountRow" style="color: #2E7D32; <?php echo (!empty($pricing['couponDiscount']) && $pricing['couponDiscount'] > 0) ? '' : 'display:none;'; ?>">
                <span id="summaryDiscountLabel">Discount<?php echo !empty($pricing['coupon']['code']) ? ' (' . htmlspecialchars($pricing['coupon']['code']) . ')' : ''; ?></span>
                <span id="summaryDiscountVal">- <?php echo formatPrice($pricing['couponDiscount'] ?? 0); ?></span>
              </div>

              <div class="price-line">
                <span>Delivery</span>
                <span id="summaryShippingVal" style="color: #2E7D32; font-weight: 600;">
                  <?php echo ($pricing['isFreeDelivery'] ?? false) ? 'FREE' : formatPrice((float)($initialShipping['standard_fee'] ?? 40)); ?>
                </span>
              </div>

              <div class="price-line">
                <span>Taxes &amp; GST</span>
                <span style="font-size: 0.78rem; color: var(--checkout-muted);">Included</span>
              </div>

              <div class="price-line total-line">
                <div>
                  <div>Total</div>
                  <div style="font-size: 0.72rem; color: var(--checkout-muted); font-weight: normal;">(Inclusive of all taxes)</div>
                </div>
                <span id="summaryTotalVal" style="color: var(--checkout-green); font-size: 1.35rem;">
                  <?php echo formatPrice($pricing['totalAmount'] ?? 0); ?>
                </span>
              </div>

              <?php if (!empty($pricing['totalSavings']) && $pricing['totalSavings'] > 0): ?>
                <div style="background: #EAF4EE; color: #1B5E20; border-radius: 0.5rem; padding: 0.6rem 0.85rem; font-size: 0.82rem; font-weight: 600; display: flex; align-items: center; gap: 0.4rem; margin-top: 1rem;">
                  <span>🎉</span>
                  <span>You are saving <?php echo formatPrice($pricing['totalSavings']); ?> on this order!</span>
                </div>
              <?php endif; ?>
            </div>

            <!-- Guarantee Badges -->
            <div style="margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px dashed var(--checkout-border); font-size: 0.78rem; color: var(--checkout-muted); display: flex; flex-direction: column; gap: 0.6rem;">
              <div style="display: flex; align-items: center; gap: 0.5rem;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="var(--checkout-green)" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <span>100% Pure Combed Cotton &amp; Smooth Glaze Cotton</span>
              </div>
              <div style="display: flex; align-items: center; gap: 0.5rem;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="var(--checkout-green)" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <span>7-Day Easy Doorstep Replacement Guarantee</span>
              </div>
              <div style="display: flex; align-items: center; gap: 0.5rem;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="var(--checkout-green)" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <span>Dispatched securely via Shiprocket express network</span>
              </div>
            </div>

          </div>

          <!-- Actions (Below Right Summary Box) -->
          <div style="margin-top: 1rem;">
            <div id="checkoutPaymentError" style="display: <?php echo !empty($errors['payment']) ? 'block' : 'none'; ?>; background: #FEF2F2; color: #991B1B; border: 1px solid #FECACA; padding: 0.75rem 1rem; border-radius: 0.75rem; font-size: 0.84rem; margin-bottom: 0.85rem;">
              <?php echo !empty($errors['payment']) ? htmlspecialchars($errors['payment']) : ''; ?>
            </div>
            <button type="submit" id="btnCompletePayment" class="btn-complete-order" style="width: 100%; justify-content: center;">
              <span id="btnCompletePaymentText">Complete Payment</span>
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="5" y1="12" x2="19" y2="12"></line>
                <polyline points="12 5 19 12 12 19"></polyline>
              </svg>
            </button>
            <div style="text-align: center; margin-top: 0.85rem;">
              <a href="/cart" style="color: var(--checkout-green); font-size: 0.9rem; font-weight: 600; text-decoration: none;">
                &larr; Return to Shopping Bag
              </a>
            </div>
          </div>
          </div>
        </div>
      </div>
    </form>
  </div>

  <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
  <script>
    const razorpayKeyId = <?php echo json_encode(defined('RAZORPAY_KEY_ID') ? RAZORPAY_KEY_ID : ''); ?>;
    let baseTotal = <?php echo (float)($pricing['sellingSubtotal'] - $pricing['couponDiscount'] + $pricing['platformFee']); ?>;
    let isFreeStandard = <?php echo ($pricing['isFreeDelivery'] ?? false) ? 'true' : 'false'; ?>;
    const shippingZones = <?php echo json_encode($activeShippingZones); ?>;
    let zoneSigMap = <?php echo json_encode($zoneSigMap); ?>;
    const checkoutCsrfToken = <?php echo json_encode(csrf_token()); ?>;

    function matchShippingZoneByPin() {
      const pin = (document.getElementById('pin')?.value || '').replace(/[^0-9A-Za-z]/g, '').trim();
      const city = (document.getElementById('city')?.value || '').trim().toLowerCase();
      let wildcardZone = null;

      for (const z of shippingZones) {
        const tokens = String(z.pin_prefixes || '').split(',').map(t => t.trim()).filter(Boolean);
        for (const tok of tokens) {
          if (tok === '*' || tok.toUpperCase() === 'DEFAULT') {
            if (!wildcardZone) wildcardZone = z;
            continue;
          }
          if (pin !== '' && pin.toLowerCase().startsWith(tok.toLowerCase())) {
            return z;
          }
        }
      }

      if (pin === '' && city.includes('faridabad')) {
        const fbd = shippingZones.find(z => String(z.zone_name || '').toLowerCase().includes('faridabad'));
        if (fbd) return fbd;
      }

      return wildcardZone || shippingZones[0];
    }

    function selectShipping(type, elem) {
      document.querySelectorAll('input[name="shipping_method"]').forEach(r => r.closest('.radio-card')?.classList.remove('active'));
      if (elem) {
        elem.classList.add('active');
        const radio = elem.querySelector('input[type="radio"]');
        if (radio) radio.checked = true;
      }

      const zone = matchShippingZoneByPin();
      const shippingValElem = document.getElementById('summaryShippingVal');
      const totalValElem = document.getElementById('summaryTotalVal');
      const zStdFee = isFreeStandard ? 0 : Math.max(0, parseFloat(zone?.standard_fee ?? 40));
      const zExpFee = Math.max(0, parseFloat(zone?.express_fee ?? 99));

      let shipAmount = 0;
      if (type === 'express') {
        shipAmount = zExpFee;
        if (shippingValElem) {
          shippingValElem.textContent = '₹' + shipAmount.toFixed(2);
          shippingValElem.style.color = '';
        }
      } else {
        shipAmount = zStdFee;
        if (shippingValElem) {
          shippingValElem.textContent = isFreeStandard ? 'FREE' : ('₹' + zStdFee.toFixed(2));
          shippingValElem.style.color = '#2E7D32';
        }
      }

      const finalAmount = Math.max(0, baseTotal + shipAmount);
      if (totalValElem) {
        if (typeof window.formatMoney === 'function') {
          totalValElem.textContent = window.formatMoney(finalAmount);
        } else {
          totalValElem.textContent = '₹' + Math.round(finalAmount).toLocaleString('en-IN');
        }
      }
    }

    function selectPayment(type, elem) {
      document.querySelectorAll('input[name="payment_method"]').forEach(r => r.closest('.radio-card')?.classList.remove('active'));
      if (elem) {
        elem.classList.add('active');
        const radio = elem.querySelector('input[type="radio"]');
        if (radio) radio.checked = true;
      }

      const upiBox = document.getElementById('upiDetailsBox');
      if (upiBox) {
        upiBox.style.display = (type === 'upi') ? 'block' : 'none';
      }
    }

    function showCheckoutPaymentError(msg) {
      const errEl = document.getElementById('checkoutPaymentError');
      if (errEl) {
        errEl.textContent = msg;
        errEl.style.display = msg ? 'block' : 'none';
      }
    }

    function setPayButtonLoading(loading, label) {
      const btn = document.getElementById('btnCompletePayment');
      const txt = document.getElementById('btnCompletePaymentText');
      if (btn) btn.disabled = loading;
      if (txt) txt.textContent = label || (loading ? 'Starting Payment...' : 'Complete Payment');
    }

    async function initiateRazorpayCheckout() {
      showCheckoutPaymentError('');
      if (!razorpayKeyId || typeof Razorpay === 'undefined') {
        showCheckoutPaymentError('Payment gateway failed to load. Please refresh and try again.');
        return;
      }

      setPayButtonLoading(true, 'Creating Order...');
      try {
        const orderRes = await fetch('/api/create-order', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': checkoutCsrfToken },
          body: JSON.stringify({
            csrf_token: checkoutCsrfToken,
            currency: 'INR',
            pin: document.getElementById('pin')?.value || '',
            city: document.getElementById('city')?.value || '',
            email: document.getElementById('email')?.value || '',
            phone: document.getElementById('phone')?.value || ''
          })
        });
        const orderData = await orderRes.json();
        if (!orderRes.ok || !orderData.order_id) {
          setPayButtonLoading(false, 'Complete Payment');
          showCheckoutPaymentError(orderData.error || 'Unable to initialize Razorpay order.');
          return;
        }

        const fullName = [
          document.getElementById('first_name')?.value || '',
          document.getElementById('last_name')?.value || ''
        ].join(' ').trim();

        const options = {
          key: razorpayKeyId,
          amount: orderData.amount,
          currency: orderData.currency || 'INR',
          name: 'DreamSheets',
          description: 'DreamSheets Bedding Order',
          order_id: orderData.order_id,
          prefill: {
            name: fullName,
            email: document.getElementById('email')?.value || '',
            contact: document.getElementById('phone')?.value || ''
          },
          theme: { color: '#1B3B2B' },
          handler: async function(response) {
            setPayButtonLoading(true, 'Verifying Payment...');
            try {
              const verifyRes = await fetch('/api/verify-payment', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': checkoutCsrfToken },
                body: JSON.stringify({
                  csrf_token: checkoutCsrfToken,
                  razorpay_order_id: response.razorpay_order_id,
                  razorpay_payment_id: response.razorpay_payment_id,
                  razorpay_signature: response.razorpay_signature
                })
              });
              const verifyData = await verifyRes.json();
              if (!verifyRes.ok || !verifyData.ok) {
                setPayButtonLoading(false, 'Complete Payment');
                showCheckoutPaymentError(verifyData.error || 'Payment signature verification failed.');
                return;
              }
              document.getElementById('razorpay_order_id').value = response.razorpay_order_id;
              document.getElementById('gateway_payment_id').value = response.razorpay_payment_id;
              document.getElementById('gateway_signature').value = response.razorpay_signature;
              document.getElementById('gateway_status').value = 'PAID';
              document.getElementById('checkoutForm').submit();
            } catch (err) {
              setPayButtonLoading(false, 'Complete Payment');
              showCheckoutPaymentError('Network error while verifying payment. Please contact support if charged.');
            }
          },
          modal: {
            ondismiss: function() {
              setPayButtonLoading(false, 'Complete Payment');
              showCheckoutPaymentError('Payment cancelled. No order was placed.');
            }
          }
        };

        const rzp = new Razorpay(options);
        rzp.on('payment.failed', function(resp) {
          setPayButtonLoading(false, 'Complete Payment');
          const reason = resp?.error?.description || resp?.error?.reason || 'Payment failed at gateway.';
          showCheckoutPaymentError('Payment Failed: ' + reason);
        });
        setPayButtonLoading(false, 'Complete Payment');
        rzp.open();
      } catch (err) {
        setPayButtonLoading(false, 'Complete Payment');
        showCheckoutPaymentError('Unable to reach payment server. Please try again.');
      }
    }

    // Intercept checkout form submission (Prepaid-only Razorpay verification)
    const form = document.getElementById('checkoutForm');
    if (form) {
      form.addEventListener('submit', function(e) {
        const gatewayStatus = document.getElementById('gateway_status').value;

        // Require verified Razorpay payment completion before submitting
        if (gatewayStatus !== 'PAID') {
          e.preventDefault();
          if (form.checkValidity && !form.checkValidity()) {
            form.reportValidity();
            return false;
          }
          initiateRazorpayCheckout();
          return false;
        }
      });
    }

    // Auto-update shipping rates & zone badge on PIN or City change
    const pinInput = document.getElementById('pin');
    const cityInput = document.getElementById('city');
    function updateShippingByPin() {
      const zone = matchShippingZoneByPin();
      if (!zone) return;
      const badge = document.getElementById('faridabadBadge');
      const stdPrice = document.getElementById('stdShippingPrice');
      const stdDesc = document.getElementById('stdShippingDesc');
      const expPrice = document.getElementById('expShippingPrice');
      const expDesc = document.getElementById('expShippingDesc');

      const zStd = isFreeStandard ? 0 : Math.max(0, parseFloat(zone.standard_fee ?? 40));
      const zExp = Math.max(0, parseFloat(zone.express_fee ?? 99));

      if (badge) {
        badge.style.display = 'inline-flex';
        badge.textContent = '📍 Shipping Zone: ' + zone.zone_name;
      }
      if (stdPrice) stdPrice.textContent = isFreeStandard ? 'FREE' : ('₹' + zStd.toFixed(2));
      if (stdDesc && zone.standard_eta) stdDesc.textContent = zone.standard_eta;
      if (expPrice) expPrice.textContent = '₹' + zExp.toFixed(2);
      if (expDesc && zone.express_eta) expDesc.textContent = zone.express_eta;

      selectShipping('standard', null);
    }
    let lastLookedUpPin = '';
    async function lookupPinCodeAndAutofill(pinDigits) {
      const statusEl = document.getElementById('pinLookupStatus');
      if (pinDigits.length !== 6) {
        if (statusEl) statusEl.textContent = '';
        return;
      }
      if (pinDigits === lastLookedUpPin) return;
      lastLookedUpPin = pinDigits;
      if (statusEl) {
        statusEl.style.color = 'var(--checkout-muted)';
        statusEl.textContent = 'Checking PIN code...';
      }
      try {
        const res = await fetch('/api/pincode.php?pin=' + encodeURIComponent(pinDigits));
        const data = await res.json();
        if (data && data.ok) {
          const cityEl = document.getElementById('city');
          const stateEl = document.getElementById('state');
          if (cityEl && data.city) cityEl.value = data.city;
          if (stateEl && data.state) stateEl.value = data.state;
          updateShippingByPin();
          if (statusEl) {
            statusEl.style.color = 'var(--checkout-green)';
            const feeTxt = isFreeStandard ? 'FREE Delivery' : ('Delivery ₹' + Number(data.standard_fee || 40).toFixed(2));
            const locTxt = [data.city, data.state].filter(Boolean).join(', ');
            statusEl.textContent = locTxt ? ('✓ ' + locTxt + ' • ' + feeTxt) : ('✓ ' + data.zone_name + ' • ' + feeTxt);
          }
        } else if (statusEl) {
          statusEl.style.color = '#DC2626';
          statusEl.textContent = data?.error || 'Could not verify PIN code.';
        }
      } catch (e) {
        if (statusEl) statusEl.textContent = '';
      }
    }

    async function applyCheckoutCoupon() {
      const input = document.getElementById('checkoutCouponInput');
      const msgEl = document.getElementById('checkoutCouponMsg');
      const code = (input?.value || '').trim().toUpperCase();
      if (!code) {
        if (msgEl) { msgEl.style.color = '#DC2626'; msgEl.textContent = 'Please enter a discount code.'; }
        return;
      }
      if (msgEl) { msgEl.style.color = 'var(--checkout-muted)'; msgEl.textContent = 'Applying...'; }
      try {
        const res = await fetch('/api/coupon.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': checkoutCsrfToken },
          body: JSON.stringify({
            action: 'apply',
            code: code,
            email: document.getElementById('email')?.value || '',
            phone: document.getElementById('phone')?.value || '',
            payment_nonce: document.getElementById('payment_nonce')?.value || '',
            csrf_token: checkoutCsrfToken
          })
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
          if (msgEl) { msgEl.style.color = '#DC2626'; msgEl.textContent = data.error || 'Invalid discount code.'; }
          return;
        }
        syncCheckoutPricingState(data);
        if (msgEl) {
          msgEl.style.color = 'var(--checkout-green)';
          msgEl.innerHTML = '✓ Code <strong>' + code + '</strong> applied <button type="button" onclick="removeCheckoutCoupon()" style="border:none; background:transparent; color:#DC2626; font-size:0.75rem; font-weight:600; cursor:pointer; margin-left:0.4rem; text-decoration:underline;">Remove</button>';
        }
      } catch (e) {
        if (msgEl) { msgEl.style.color = '#DC2626'; msgEl.textContent = 'Network error applying discount code.'; }
      }
    }

    async function removeCheckoutCoupon() {
      const msgEl = document.getElementById('checkoutCouponMsg');
      const input = document.getElementById('checkoutCouponInput');
      try {
        const res = await fetch('/api/coupon.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': checkoutCsrfToken },
          body: JSON.stringify({
            action: 'remove',
            payment_nonce: document.getElementById('payment_nonce')?.value || '',
            csrf_token: checkoutCsrfToken
          })
        });
        const data = await res.json();
        if (data && data.ok) {
          syncCheckoutPricingState(data);
          if (input) input.value = '';
          if (msgEl) { msgEl.style.color = 'var(--checkout-muted)'; msgEl.textContent = 'Discount code removed.'; }
        }
      } catch (e) {}
    }

    function syncCheckoutPricingState(data) {
      baseTotal = Number(data.baseTotal || 0);
      isFreeStandard = Boolean(data.isFreeStandard);
      if (data.zoneSigMap && Object.keys(data.zoneSigMap).length > 0) {
        zoneSigMap = data.zoneSigMap;
      }
      const discRow = document.getElementById('summaryDiscountRow');
      const discLabel = document.getElementById('summaryDiscountLabel');
      const discVal = document.getElementById('summaryDiscountVal');
      const cpnDisc = Number(data.pricing?.couponDiscount || 0);
      const cpnCode = data.pricing?.coupon?.code || '';
      if (discRow) {
        if (cpnDisc > 0) {
          discRow.style.display = 'flex';
          if (discLabel) discLabel.textContent = 'Discount' + (cpnCode ? ' (' + cpnCode + ')' : '');
          if (discVal) discVal.textContent = '- ₹' + Math.round(cpnDisc).toLocaleString('en-IN');
        } else {
          discRow.style.display = 'none';
        }
      }
      updateShippingByPin();
    }

    if (pinInput) {
      pinInput.addEventListener('input', function() {
        const digits = (this.value || '').replace(/\D/g, '');
        if (digits !== this.value) this.value = digits;
        updateShippingByPin();
        if (digits.length === 6) {
          lookupPinCodeAndAutofill(digits);
        } else {
          lastLookedUpPin = '';
          const st = document.getElementById('pinLookupStatus');
          if (st) st.textContent = '';
        }
      });
    }
    if (cityInput) cityInput.addEventListener('input', updateShippingByPin);
    updateShippingByPin();
  </script>
</body>
</html>
