<?php
/**
 * DreamSheets - Order Success Confirmation Page (Hosted on Our Domain)
 * Displays order details, confirmation message, and immediate return navigation
 * back to the storefront home page.
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/lib/OrderStore.php';

$orderId = trim((string)($_GET['order_id'] ?? ''));
$lastOrder = $_SESSION['last_order'] ?? null;

// If orderId is provided, look in customer_orders session array, then OrderStore / DB
if ($orderId !== '' && isset($_SESSION['customer_orders'][$orderId])) {
    $order = $_SESSION['customer_orders'][$orderId];
} elseif ($lastOrder && ($orderId === '' || ($lastOrder['id'] ?? '') === $orderId)) {
    $order = $lastOrder;
} elseif ($orderId !== '') {
    $order = OrderStore::get($orderId);
    if (!$order) {
        $db = Database::getConnection();
        if ($db) {
            $stmt = $db->prepare("SELECT * FROM orders WHERE id = :id OR order_number = :num LIMIT 1");
            $stmt->execute([':id' => $orderId, ':num' => $orderId]);
            $row = $stmt->fetch();
            if ($row) {
                $order = [
                    'id' => $row['id'],
                    'orderNumber' => $row['order_number'],
                    'customer' => [
                        'firstName' => explode(' ', trim((string)$row['customer_name']))[0] ?? 'Customer',
                        'fullName' => $row['customer_name'],
                        'phone' => $row['customer_phone'],
                        'email' => $row['customer_email'],
                        'address' => $row['address'],
                        'apartment' => $row['apartment'],
                        'city' => $row['city'],
                        'state' => $row['state'],
                        'pin' => $row['pin'],
                        'country' => $row['country'] ?? 'India',
                    ],
                    'shippingMethod' => $row['shipping_method'],
                    'shippingCost' => (float)$row['shipping_cost'],
                    'paymentMethod' => $row['payment_method'],
                    'paymentStatus' => $row['payment_status'] ?? 'PAID',
                    'deliveryEstimate' => $row['delivery_estimate'],
                    'status' => $row['status'],
                    'createdAt' => $row['created_at'],
                    'pricing' => json_decode((string)$row['pricing_json'], true) ?: ['totalAmount' => (float)$row['total_amount']],
                    'items' => json_decode((string)$row['items_json'], true) ?: [],
                ];
            }
        }
    }
} else {
    $order = null;
}

if ($order) {
    $isAdmin = !empty($_SESSION['admin_logged_in']);
    $sessionEmail = strtolower(trim($_SESSION['customer_email'] ?? ''));
    $orderEmail = strtolower(trim($order['customer']['email'] ?? ''));
    $isOwnerByEmail = (!empty($sessionEmail) && !empty($orderEmail) && hash_equals($sessionEmail, $orderEmail));
    $isSameSessionOrder = isset($_SESSION['customer_orders'][$order['id']]) || (($_SESSION['last_order']['id'] ?? '') === $order['id']);
    if (!$isAdmin && !$isOwnerByEmail && !$isSameSessionOrder) {
        $order = null;
    }
}

$pageTitle = "Order Confirmed";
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
      --ds-bg: #F8F6F2;
      --ds-card: #FFFFFF;
      --ds-border: #E8E2D8;
      --ds-text: #1B1B19;
      --ds-muted: #6C665D;
      --ds-green: #1B3B2B;
      --ds-green-soft: #EAF4EE;
      --ds-gold: #B98E5B;
    }
    * { box-sizing: border-box; }
    body.success-body {
      background: var(--ds-bg);
      color: var(--ds-text);
      font-family: var(--font-sans);
      margin: 0;
      min-height: 100vh;
    }
    .success-header {
      background: #FFFFFF;
      border-bottom: 1px solid var(--ds-border);
      padding: 1rem 0;
    }
    .success-header-inner {
      max-width: 1100px;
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
      color: var(--ds-text);
    }
    .checkout-logo .logo-badge {
      width: 36px;
      height: 36px;
      border-radius: 50%;
      background: var(--ds-green);
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .checkout-logo .logo-text {
      font-family: var(--font-serif);
      font-size: 1.35rem;
      font-weight: 600;
    }
    .success-wrap {
      max-width: 1100px;
      margin: 2.25rem auto 4.5rem;
      padding: 0 1.5rem;
    }
    .success-grid {
      display: grid;
      grid-template-columns: 1.25fr 0.85fr;
      gap: 1.75rem;
      align-items: start;
    }
    @media (max-width: 900px) {
      .success-grid { grid-template-columns: 1fr; }
    }
    .ds-card {
      background: var(--ds-card);
      border: 1px solid var(--ds-border);
      border-radius: 1.25rem;
      padding: 1.75rem;
      box-shadow: 0 8px 28px rgba(27, 59, 43, 0.04);
    }
    .hero-confirm {
      display: flex;
      align-items: flex-start;
      gap: 1.15rem;
      padding-bottom: 1.5rem;
      border-bottom: 1px solid var(--ds-border);
    }
    .check-badge {
      width: 52px;
      height: 52px;
      border-radius: 50%;
      background: var(--ds-green-soft);
      color: var(--ds-green);
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
      border: 1px solid #CBE4D5;
    }
    .order-id-pill {
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      margin-top: 0.75rem;
      padding: 0.35rem 0.85rem;
      background: #FAF8F4;
      border: 1px solid var(--ds-border);
      border-radius: 999px;
      font-size: 0.82rem;
      font-weight: 600;
      color: var(--ds-muted);
    }
    .order-id-pill strong {
      color: var(--ds-green);
      font-family: monospace;
      font-size: 0.88rem;
    }
    .copy-btn {
      border: none;
      background: transparent;
      color: var(--ds-green);
      font-size: 0.75rem;
      font-weight: 700;
      cursor: pointer;
      padding: 0.1rem 0.35rem;
      border-radius: 4px;
    }
    .copy-btn:hover { background: var(--ds-green-soft); }

    /* 4-Step Timeline */
    .timeline {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 0.5rem;
      margin: 1.5rem 0;
      padding: 1.1rem 1rem;
      background: #FAF8F4;
      border: 1px solid #EFEAE1;
      border-radius: 1rem;
    }
    .tl-step {
      text-align: center;
      position: relative;
    }
    .tl-step:not(:last-child)::after {
      content: "";
      position: absolute;
      top: 12px;
      left: calc(50% + 14px);
      width: calc(100% - 28px);
      height: 2px;
      background: #DDD6CA;
      z-index: 1;
    }
    .tl-dot {
      position: relative;
      z-index: 2;
      width: 26px;
      height: 26px;
      border-radius: 50%;
      margin: 0 auto 0.45rem;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 0.75rem;
      font-weight: 700;
      background: #EAE5DC;
      color: var(--ds-muted);
    }
    .tl-step.done .tl-dot {
      background: var(--ds-green);
      color: #fff;
    }
    .tl-label {
      font-size: 0.75rem;
      font-weight: 700;
      color: var(--ds-muted);
    }
    .tl-step.done .tl-label { color: var(--ds-green); }

    /* Info Cards */
    .info-two-col {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 1rem;
      margin-top: 1.25rem;
    }
    @media (max-width: 600px) {
      .info-two-col { grid-template-columns: 1fr; }
    }
    .info-box {
      background: #FAF8F4;
      border: 1px solid #EFEAE1;
      border-radius: 0.95rem;
      padding: 1.15rem 1.25rem;
    }
    .info-eyebrow {
      font-size: 0.72rem;
      text-transform: uppercase;
      letter-spacing: 0.08em;
      color: var(--ds-muted);
      font-weight: 700;
      margin-bottom: 0.45rem;
    }
    .verified-pill {
      display: inline-flex;
      align-items: center;
      gap: 0.35rem;
      margin-top: 0.5rem;
      background: #DCFCE7;
      color: #166534;
      padding: 0.25rem 0.65rem;
      border-radius: 999px;
      font-size: 0.74rem;
      font-weight: 700;
      word-break: break-all;
    }

    /* Right Summary Column */
    .summary-item {
      display: flex;
      align-items: center;
      gap: 0.9rem;
      padding: 0.85rem 0;
      border-bottom: 1px solid #F1ECE3;
    }
    .summary-item:last-child { border-bottom: none; }
    .summary-thumb {
      position: relative;
      width: 56px;
      height: 56px;
      border-radius: 0.65rem;
      background: #EFECE6;
      flex-shrink: 0;
      border: 1px solid var(--ds-border);
    }
    .summary-thumb img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      border-radius: 0.6rem;
    }
    .summary-qty {
      position: absolute;
      top: -6px;
      right: -6px;
      background: var(--ds-green);
      color: #fff;
      font-size: 0.7rem;
      font-weight: 700;
      width: 20px;
      height: 20px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .price-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: 0.9rem;
      color: var(--ds-muted);
      margin-bottom: 0.55rem;
    }
    .price-row.total {
      border-top: 1px solid var(--ds-border);
      padding-top: 0.9rem;
      margin-top: 0.75rem;
      margin-bottom: 0;
      font-size: 1.1rem;
      font-weight: 700;
      color: var(--ds-text);
    }

    .actions-bar {
      display: flex;
      align-items: center;
      gap: 0.85rem;
      margin-top: 1.75rem;
      flex-wrap: wrap;
    }
    .btn-primary-ds {
      display: inline-flex;
      align-items: center;
      gap: 0.45rem;
      background: var(--ds-green);
      color: #fff;
      padding: 0.8rem 1.65rem;
      border-radius: 999px;
      font-weight: 600;
      font-size: 0.9rem;
      text-decoration: none;
    }
    .btn-primary-ds:hover { background: #132C20; }
    .btn-outline-ds {
      display: inline-flex;
      align-items: center;
      gap: 0.45rem;
      background: #fff;
      color: var(--ds-green);
      border: 1px solid var(--ds-border);
      padding: 0.8rem 1.35rem;
      border-radius: 999px;
      font-weight: 600;
      font-size: 0.88rem;
      text-decoration: none;
    }
    .btn-outline-ds:hover { border-color: var(--ds-green); background: #FAF8F4; }
  </style>
</head>
<body class="success-body">

  <header class="success-header">
    <div class="success-header-inner">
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

      <a href="/" style="font-size: 0.86rem; font-weight: 600; color: var(--ds-green); text-decoration: none;">
        &larr; Continue Shopping
      </a>
    </div>
  </header>

  <main class="success-wrap">
    <?php if ($order): ?>
      <div class="success-grid">
        <!-- LEFT: Confirmation, Timeline & Shipping Details -->
        <div class="ds-card">
          <div class="hero-confirm">
            <div class="check-badge">
              <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="20 6 9 17 4 12"></polyline>
              </svg>
            </div>
            <div>
              <div style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.1em; color: var(--ds-green); font-weight: 700;">
                Order Confirmed
              </div>
              <h1 style="font-family: var(--font-serif); font-size: 2rem; font-weight: 600; margin: 0.25rem 0 0.35rem; line-height: 1.15;">
                Thank you, <?php echo htmlspecialchars($order['customer']['firstName'] ?: 'Guest'); ?>!
              </h1>
              <p style="font-size: 0.9rem; color: var(--ds-muted); margin: 0; line-height: 1.45;">
                Your payment is verified and your bedding order is queued for dispatch.
                <?php if (!empty($order['customer']['email'])): ?>
                  Confirmation sent to <strong><?php echo htmlspecialchars($order['customer']['email']); ?></strong>.
                <?php endif; ?>
              </p>
              <div class="order-id-pill">
                <span>Order ID:</span>
                <strong id="orderIdVal"><?php echo htmlspecialchars($order['id']); ?></strong>
                <button type="button" class="copy-btn" onclick="copyOrderId()">Copy</button>
              </div>
            </div>
          </div>

          <!-- 4-Step Progress Bar -->
          <div class="timeline">
            <div class="tl-step done">
              <div class="tl-dot">✓</div>
              <div class="tl-label">Confirmed</div>
            </div>
            <div class="tl-step">
              <div class="tl-dot">2</div>
              <div class="tl-label">Packed</div>
            </div>
            <div class="tl-step">
              <div class="tl-dot">3</div>
              <div class="tl-label">Shipped</div>
            </div>
            <div class="tl-step">
              <div class="tl-dot">4</div>
              <div class="tl-label">Delivered</div>
            </div>
          </div>

          <!-- Shipping & Payment Two-Column Info -->
          <div class="info-two-col">
            <div class="info-box">
              <div class="info-eyebrow">Shipping Address</div>
              <div style="font-weight: 700; font-size: 0.95rem; margin-bottom: 0.3rem;">
                <?php echo htmlspecialchars($order['customer']['fullName'] ?? 'Customer'); ?>
              </div>
              <div style="font-size: 0.85rem; color: var(--ds-muted); line-height: 1.5;">
                <?php echo htmlspecialchars($order['customer']['address'] ?? ''); ?>
                <?php if (!empty($order['customer']['apartment'])): ?>
                  , <?php echo htmlspecialchars($order['customer']['apartment']); ?>
                <?php endif; ?>
                <br>
                <?php echo htmlspecialchars($order['customer']['city'] ?? ''); ?>,
                <?php echo htmlspecialchars($order['customer']['state'] ?? ''); ?> –
                <strong><?php echo htmlspecialchars($order['customer']['pin'] ?? ''); ?></strong>
                <br>
                Phone: <?php echo htmlspecialchars($order['customer']['phone'] ?? ''); ?>
              </div>
            </div>

            <div class="info-box">
              <div class="info-eyebrow">Delivery &amp; Payment</div>
              <div style="font-weight: 700; font-size: 0.92rem; color: var(--ds-green);">
                <?php echo htmlspecialchars($order['shippingMethod'] ?? 'Standard Delivery'); ?>
              </div>
              <div style="font-size: 0.83rem; color: var(--ds-muted); margin-top: 0.25rem; line-height: 1.4;">
                ETA: <strong><?php echo htmlspecialchars($order['deliveryEstimate'] ?? '3–5 business days'); ?></strong>
              </div>
              <div style="margin-top: 0.7rem; font-size: 0.84rem; font-weight: 600;">
                <?php echo htmlspecialchars($order['paymentMethodLabel'] ?? 'Razorpay (Verified)'); ?>
              </div>
              <?php if (($order['paymentStatus'] ?? '') === 'PAID'): ?>
                <div class="verified-pill">
                  <span>✓ PAID</span>
                  <?php if (!empty($order['paymentRef'])): ?>
                    <span style="font-weight: 500; opacity: 0.85;">• <?php echo htmlspecialchars($order['paymentRef']); ?></span>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <div class="actions-bar">
            <a href="/" class="btn-primary-ds">Continue Shopping &rarr;</a>
            <a href="/order-details?order_id=<?php echo urlencode($order['id']); ?>" class="btn-outline-ds">
              Get More Details
            </a>
            <a href="/account.php" class="btn-outline-ds">My Orders</a>
          </div>
        </div>

        <!-- RIGHT: Receipt & Price Breakdown -->
        <aside class="ds-card">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
            <h2 style="font-family: var(--font-serif); font-size: 1.25rem; font-weight: 600; margin: 0;">Order Summary</h2>
            <span style="font-size: 0.8rem; color: var(--ds-muted);">
              <?php echo count($order['items'] ?? []); ?> <?php echo count($order['items'] ?? []) === 1 ? 'item' : 'items'; ?>
            </span>
          </div>

          <div>
            <?php foreach (($order['items'] ?? []) as $it): ?>
              <div class="summary-item">
                <div class="summary-thumb">
                  <img src="<?php echo htmlspecialchars($it['image'] ?? '/public/images/cat-bedsheet-sets.jpg'); ?>" alt="<?php echo htmlspecialchars($it['title']); ?>">
                  <span class="summary-qty"><?php echo (int)$it['quantity']; ?></span>
                </div>
                <div style="flex: 1; min-width: 0;">
                  <div style="font-size: 0.88rem; font-weight: 600; line-height: 1.3;"><?php echo htmlspecialchars($it['title']); ?></div>
                  <div style="font-size: 0.76rem; color: var(--ds-muted); margin-top: 0.15rem;">
                    Size: <?php echo htmlspecialchars($it['variantTitle'] ?? 'Standard'); ?>
                  </div>
                </div>
                <div style="font-size: 0.92rem; font-weight: 700; color: var(--ds-green);">
                  <?php echo formatPrice($it['total'] ?? 0); ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <?php
            $p = $order['pricing'] ?? [];
            $shipCost = (float)($order['shippingCost'] ?? ($p['shippingCost'] ?? 0));
            $cpnDisc = (float)($p['couponDiscount'] ?? 0);
            $prodDisc = (float)($p['productDiscount'] ?? 0);
          ?>
          <div style="border-top: 1px solid var(--ds-border); padding-top: 1rem; margin-top: 0.75rem;">
            <div class="price-row">
              <span>Subtotal</span>
              <span><?php echo formatPrice($p['sellingSubtotal'] ?? 0); ?></span>
            </div>
            <?php if ($prodDisc > 0): ?>
              <div class="price-row" style="color: #166534;">
                <span>Product Savings</span>
                <span>- <?php echo formatPrice($prodDisc); ?></span>
              </div>
            <?php endif; ?>
            <?php if ($cpnDisc > 0): ?>
              <div class="price-row" style="color: #166534;">
                <span>Coupon Discount</span>
                <span>- <?php echo formatPrice($cpnDisc); ?></span>
              </div>
            <?php endif; ?>
            <div class="price-row">
              <span>Delivery</span>
              <span style="color: #166534; font-weight: 600;">
                <?php echo $shipCost <= 0 ? 'FREE' : formatPrice($shipCost); ?>
              </span>
            </div>
            <div class="price-row">
              <span>Taxes &amp; GST</span>
              <span>Included</span>
            </div>
            <div class="price-row total">
              <span>Total Paid</span>
              <span style="color: var(--ds-green); font-size: 1.35rem;">
                <?php echo formatPrice($p['totalAmount'] ?? 0); ?>
              </span>
            </div>
          </div>

          <div style="margin-top: 1.25rem; padding-top: 1rem; border-top: 1px dashed var(--ds-border); font-size: 0.78rem; color: var(--ds-muted); text-align: center;">
            Need help with your order? Email <a href="mailto:support@dreamsheets.in" style="color: var(--ds-green); font-weight: 600;">support@dreamsheets.in</a>
          </div>
        </aside>
      </div>
    <?php else: ?>
      <div class="ds-card" style="max-width: 560px; margin: 2rem auto; text-align: center;">
        <h1 style="font-family: var(--font-serif); font-size: 1.75rem; margin-bottom: 0.5rem;">Order Not Found</h1>
        <p style="font-size: 0.9rem; color: var(--ds-muted); margin-bottom: 1.5rem;">
          We couldn't find that order in your current session. Sign in to view your full order history.
        </p>
        <div class="actions-bar" style="justify-content: center;">
          <a href="/account.php" class="btn-primary-ds">View My Account</a>
          <a href="/" class="btn-outline-ds">Continue Shopping</a>
        </div>
      </div>
    <?php endif; ?>
  </main>

  <script>
    function copyOrderId() {
      const txt = document.getElementById('orderIdVal')?.textContent?.trim();
      if (!txt || !navigator.clipboard) return;
      navigator.clipboard.writeText(txt).then(() => {
        const btn = document.querySelector('.copy-btn');
        if (btn) {
          btn.textContent = 'Copied!';
          setTimeout(() => { btn.textContent = 'Copy'; }, 1500);
        }
      });
    }
  </script>
</body>
</html>
