<?php
/**
 * DreamSheets - Order Details View ("Get More Details")
 * Clean card-based order breakdown replacing the legacy print receipt page.
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/lib/OrderStore.php';

$orderId = trim((string)($_GET['order_id'] ?? ''));
$order = $orderId !== '' ? OrderStore::get($orderId) : null;

if (!$order && !empty($_SESSION['last_order']) && ($orderId === '' || ($_SESSION['last_order']['id'] ?? '') === $orderId)) {
    $order = $_SESSION['last_order'];
}

if (!$order && $orderId !== '') {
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

// Strict IDOR protection: allow only admin, owning customer email, or originating session
if ($order) {
    $isAdmin = !empty($_SESSION['admin_logged_in']);
    $sessionEmail = strtolower(trim($_SESSION['customer_email'] ?? ''));
    $orderEmail = strtolower(trim($order['customer']['email'] ?? ''));
    $isOwnerByEmail = ($sessionEmail !== '' && $orderEmail !== '' && hash_equals($sessionEmail, $orderEmail));
    $isSameSessionOrder = isset($_SESSION['customer_orders'][$order['id']]) || (($_SESSION['last_order']['id'] ?? '') === $order['id']);
    if (!$isAdmin && !$isOwnerByEmail && !$isSameSessionOrder) {
        http_response_code(403);
        $order = null;
    }
}

$pageTitle = $order ? ('Order ' . $order['id']) : 'Order Details';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($pageTitle . ' | ' . SITE_NAME); ?></title>
  <link rel="stylesheet" href="/public/css/style.css">
  <style>
    * { box-sizing: border-box; }
    body.od-body {
      margin: 0;
      background: #F4F5F7;
      color: #111827;
      font-family: var(--font-sans, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif);
      min-height: 100vh;
    }
    .od-wrap {
      width: 100%;
      max-width: 1120px;
      margin: 2rem auto 4rem;
      padding: 0 1.5rem;
    }
    .od-shell {
      background: #FFFFFF;
      border: 1px solid #E5E7EB;
      border-radius: 14px;
      padding: 1.5rem 1.75rem 2rem;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
    }
    .od-topbar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 1.25rem;
    }
    .od-back {
      display: inline-flex;
      align-items: center;
      gap: 0.45rem;
      text-decoration: none;
      color: #111827;
      font-size: 1.15rem;
      font-weight: 700;
    }
    .od-back:hover { color: #1B3B2B; }
    .od-card {
      background: #FFFFFF;
      border: 1px solid #E5E7EB;
      border-radius: 10px;
      padding: 1.1rem 1.25rem;
      margin-bottom: 1rem;
    }
    .od-card:last-child { margin-bottom: 0; }
    .od-card-title {
      font-size: 0.95rem;
      font-weight: 700;
      color: #111827;
      margin: 0 0 0.85rem;
    }
    .od-kv-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 1rem;
      padding: 0.72rem 0;
      border-bottom: 1px solid #F3F4F6;
      font-size: 0.9rem;
    }
    .od-kv-row:first-child { padding-top: 0.1rem; }
    .od-kv-row:last-child { border-bottom: none; padding-bottom: 0.1rem; }
    .od-kv-label { color: #6B7280; }
    .od-kv-sub { font-size: 0.76rem; color: #9CA3AF; margin-top: 0.15rem; }
    .od-kv-val { color: #111827; font-weight: 500; text-align: right; }
    .od-copy-btn {
      border: none;
      background: transparent;
      color: #6B7280;
      cursor: pointer;
      padding: 0.15rem 0.25rem;
      vertical-align: middle;
      display: inline-flex;
      align-items: center;
    }
    .od-copy-btn:hover { color: #111827; }
    .od-item {
      display: flex;
      align-items: center;
      gap: 1rem;
      padding: 0.85rem 0;
      border-bottom: 1px solid #F3F4F6;
    }
    .od-item:first-of-type { padding-top: 0.15rem; }
    .od-item:last-of-type { border-bottom: none; padding-bottom: 0.15rem; }
    .od-item-thumb {
      width: 58px;
      height: 58px;
      border-radius: 8px;
      object-fit: cover;
      border: 1px solid #E5E7EB;
      background: #F9FAFB;
      flex-shrink: 0;
    }
    .od-sum-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: 0.9rem;
      color: #4B5563;
      padding: 0.35rem 0;
    }
    .od-sum-total {
      display: flex;
      justify-content: space-between;
      align-items: center;
      border-top: 1px solid #E5E7EB;
      margin-top: 0.65rem;
      padding-top: 0.8rem;
      font-size: 0.98rem;
      font-weight: 700;
      color: #111827;
    }
  </style>
</head>
<body class="od-body">

  <div class="od-wrap">
    <div class="od-shell">
      <?php if ($order): ?>
        <?php
          $createdAt = strtotime((string)($order['createdAt'] ?? 'now')) ?: time();
          $dateStr = date('n/j/Y', $createdAt);
          $timeStr = date('g:i:s A', $createdAt);
          $c = $order['customer'] ?? [];
          $p = $order['pricing'] ?? [];
          $shipCost = (float)($order['shippingCost'] ?? ($p['shippingCost'] ?? 0));
          $cpnDisc = (float)($p['couponDiscount'] ?? 0);
          $subtotal = (float)($p['sellingSubtotal'] ?? 0);
          $totalAmt = (float)($p['totalAmount'] ?? 0);
          $isPaid = strtoupper((string)($order['paymentStatus'] ?? '')) === 'PAID';
        ?>
        <div class="od-topbar">
          <a href="/order-success?order_id=<?php echo urlencode($order['id']); ?>" class="od-back">
            <span>&lsaquo;</span>
            <span>#<?php echo htmlspecialchars($order['orderNumber'] ?? $order['id']); ?></span>
          </a>
          <a href="/" style="font-size: 0.85rem; font-weight: 600; color: #1B3B2B; text-decoration: none;">
            Storefront Home
          </a>
        </div>

        <!-- 1. Order Metadata Card -->
        <div class="od-card">
          <div class="od-kv-row">
            <div style="font-weight: 700; color: #111827;">Order Name</div>
            <div style="font-weight: 700; color: #111827;">#<?php echo htmlspecialchars($order['orderNumber'] ?? $order['id']); ?></div>
          </div>

          <div class="od-kv-row">
            <div>
              <div class="od-kv-label">Order ID</div>
              <div class="od-kv-sub">Use this to track your order</div>
            </div>
            <div class="od-kv-val">
              <span id="odOrderId"><?php echo htmlspecialchars($order['id']); ?></span>
              <button type="button" class="od-copy-btn" onclick="copyOdId()" title="Copy Order ID">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                  <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                </svg>
              </button>
            </div>
          </div>

          <?php if (!empty($order['paymentRef'])): ?>
          <div class="od-kv-row">
            <div class="od-kv-label">Payment ID</div>
            <div class="od-kv-val" style="font-family: monospace; font-size: 0.85rem;">
              <?php echo htmlspecialchars($order['paymentRef']); ?>
            </div>
          </div>
          <?php endif; ?>

          <div class="od-kv-row">
            <div class="od-kv-label">Date</div>
            <div class="od-kv-val"><?php echo htmlspecialchars($dateStr); ?></div>
          </div>

          <div class="od-kv-row">
            <div class="od-kv-label">Time</div>
            <div class="od-kv-val"><?php echo htmlspecialchars($timeStr); ?></div>
          </div>

          <div class="od-kv-row">
            <div class="od-kv-label">Order Status</div>
            <div class="od-kv-val" style="color: #2563EB; font-weight: 600;">
              <?php echo htmlspecialchars($order['status'] ?? 'Confirmed'); ?>
            </div>
          </div>

          <div class="od-kv-row">
            <div class="od-kv-label">Payment Status</div>
            <div class="od-kv-val" style="color: <?php echo $isPaid ? '#16A34A' : '#D97706'; ?>; font-weight: 600;">
              <?php echo $isPaid ? 'Paid' : htmlspecialchars($order['paymentStatus'] ?? 'Pending'); ?>
            </div>
          </div>
        </div>

        <!-- 2. Items Ordered Card -->
        <div class="od-card">
          <h2 class="od-card-title">Items Ordered</h2>
          <?php foreach (($order['items'] ?? []) as $it): ?>
            <div class="od-item">
              <img src="<?php echo htmlspecialchars($it['image'] ?? '/public/images/cat-bedsheet-sets.jpg'); ?>"
                   alt="<?php echo htmlspecialchars($it['title'] ?? 'Item'); ?>" class="od-item-thumb">
              <div style="flex: 1; min-width: 0;">
                <div style="font-size: 0.92rem; font-weight: 600; color: #111827;">
                  <?php echo htmlspecialchars($it['title'] ?? 'Bedding Item'); ?>
                </div>
                <div style="font-size: 0.84rem; color: #6B7280; margin-top: 0.2rem;">
                  ₹<?php echo number_format((float)($it['price'] ?? 0), 2); ?> &nbsp;&nbsp; Qty: <?php echo (int)($it['quantity'] ?? 1); ?>
                  <?php if (!empty($it['variantTitle'])): ?>
                    &nbsp;&bull;&nbsp; <?php echo htmlspecialchars($it['variantTitle']); ?>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- 3. Shipping Address Card (Billing Address intentionally removed) -->
        <div class="od-card">
          <h2 class="od-card-title">Shipping Address</h2>
          <div style="font-size: 0.88rem; color: #4B5563; line-height: 1.65;">
            <strong style="color: #111827;"><?php echo htmlspecialchars($c['fullName'] ?? 'Customer'); ?></strong><br>
            <?php echo htmlspecialchars($c['address'] ?? ''); ?>
            <?php if (!empty($c['apartment'])): ?>
              , <?php echo htmlspecialchars($c['apartment']); ?>
            <?php endif; ?><br>
            <?php echo htmlspecialchars(trim(($c['city'] ?? '') . ', ' . ($c['state'] ?? ''), ', ')); ?>,
            <?php echo htmlspecialchars($c['country'] ?? 'India'); ?>
            <?php echo htmlspecialchars($c['pin'] ?? ''); ?><br>
            <?php echo htmlspecialchars($c['phone'] ?? ''); ?>
          </div>
        </div>

        <!-- 4. Order Summary Card -->
        <div class="od-card">
          <h2 class="od-card-title">Order Summary</h2>
          <div class="od-sum-row">
            <span>Subtotal</span>
            <span>₹<?php echo number_format($subtotal, 2); ?></span>
          </div>
          <?php if ($cpnDisc > 0): ?>
            <div class="od-sum-row" style="color: #16A34A;">
              <span>Discount</span>
              <span>-₹<?php echo number_format($cpnDisc, 2); ?></span>
            </div>
          <?php endif; ?>
          <div class="od-sum-row">
            <span>Shipping</span>
            <span><?php echo $shipCost <= 0 ? 'Free' : ('₹' . number_format($shipCost, 2)); ?></span>
          </div>
          <div class="od-sum-row">
            <span>Tax</span>
            <span>Included</span>
          </div>
          <div class="od-sum-total">
            <span>Total</span>
            <span>₹<?php echo number_format($totalAmt, 2); ?></span>
          </div>
        </div>

      <?php else: ?>
        <div class="od-card" style="text-align: center; padding: 2.5rem 1.5rem;">
          <h2 style="margin: 0 0 0.5rem;">Order Details Unavailable</h2>
          <p style="color: #6B7280; font-size: 0.9rem; margin: 0 0 1.25rem;">
            Please sign in with the account that placed this order to view full details.
          </p>
          <a href="/account.php" style="display: inline-block; background: #1B3B2B; color: #fff; padding: 0.7rem 1.4rem; border-radius: 999px; text-decoration: none; font-weight: 600; font-size: 0.88rem;">
            View My Account
          </a>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <script>
    function copyOdId() {
      const txt = document.getElementById('odOrderId')?.textContent?.trim();
      if (!txt || !navigator.clipboard) return;
      navigator.clipboard.writeText(txt);
    }
  </script>
</body>
</html>
