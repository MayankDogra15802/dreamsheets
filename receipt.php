<?php
/**
 * DreamSheets - Professional Printable Delivery Receipt / Invoice Challan
 * Clean, printable design tailored for Faridabad self-delivery.
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/lib/OrderStore.php';

$orderId = $_GET['order_id'] ?? '';
$order = OrderStore::get($orderId);

if (!$order) {
    // Try from database directly
    $db = Database::getConnection();
    if ($db && $orderId) {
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
                    'country' => $row['country']
                ],
                'shippingMethod' => $row['shipping_method'],
                'shippingCost' => (float)$row['shipping_cost'],
                'paymentMethod' => $row['payment_method'],
                'paymentMethodLabel' => $row['payment_method'] === 'cod' ? 'Cash on Delivery (COD)' : 'Direct UPI',
                'deliveryEstimate' => $row['delivery_estimate'],
                'status' => $row['status'],
                'createdAt' => $row['created_at'],
                'pricing' => json_decode($row['pricing_json'], true) ?: ['totalAmount' => $row['total_amount']],
                'items' => json_decode($row['items_json'], true) ?: []
            ];
        }
    }
}

if (!$order) {
    http_response_code(404);
    echo "<h3>Order not found.</h3>";
    exit;
}

// IDOR Protection: Only allow Admin OR the owning authenticated customer OR the immediate session that placed the order
$isAdmin = !empty($_SESSION['admin_logged_in']);
$sessionEmail = strtolower(trim($_SESSION['customer_email'] ?? ''));
$orderEmail = strtolower(trim($order['customer']['email'] ?? ''));
$isOwnerByEmail = (!empty($sessionEmail) && !empty($orderEmail) && hash_equals($sessionEmail, $orderEmail));
$isSameSessionOrder = isset($_SESSION['customer_orders'][$order['id']]) || (($_SESSION['last_order']['id'] ?? '') === $order['id']);

if (!$isAdmin && !$isOwnerByEmail && !$isSameSessionOrder) {
    http_response_code(403);
    echo "<h3>403 Forbidden: You are not authorized to view this order receipt.</h3>";
    exit;
}

$c = $order['customer'];
$pricing = $order['pricing'] ?? [];
$isCod = strtolower($order['paymentMethod'] ?? '') === 'cod';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Delivery Challan - <?php echo htmlspecialchars($order['id']); ?> - DreamSheets</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <style>
    body {
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
      margin: 0;
      padding: 20px;
      color: #111;
      background: #f8f8f8;
    }
    .sheet {
      max-width: 780px;
      margin: 0 auto;
      background: #fff;
      padding: 30px;
      border: 1px solid #ddd;
      border-radius: 8px;
    }
    .header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      border-bottom: 2px solid #1B3B2B;
      padding-bottom: 15px;
    }
    .brand-title {
      font-size: 24px;
      font-weight: 700;
      color: #1B3B2B;
      margin: 0;
    }
    .badge {
      display: inline-block;
      padding: 4px 10px;
      border-radius: 4px;
      font-size: 12px;
      font-weight: 700;
      text-transform: uppercase;
    }
    .badge-fbd { background: #E6F4EA; color: #137333; }
    .badge-cod { background: #FEF7E0; color: #B06000; }
    .grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 20px;
      margin-top: 20px;
      font-size: 14px;
    }
    .box {
      border: 1px solid #eee;
      padding: 12px 16px;
      border-radius: 6px;
      background: #fafafa;
    }
    .box-title {
      font-size: 11px;
      text-transform: uppercase;
      font-weight: bold;
      color: #666;
      margin-bottom: 6px;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 25px;
      font-size: 14px;
    }
    th {
      background: #1B3B2B;
      color: #fff;
      text-align: left;
      padding: 8px 12px;
      font-weight: 600;
    }
    td {
      padding: 10px 12px;
      border-bottom: 1px solid #eee;
    }
    .total-box {
      margin-top: 20px;
      text-align: right;
    }
    .amount-highlight {
      font-size: 22px;
      font-weight: 800;
      color: #1B3B2B;
    }
    .footer-signatures {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 40px;
      margin-top: 50px;
      padding-top: 20px;
      border-top: 1px dashed #ccc;
      font-size: 13px;
    }
    .sig-line {
      border-top: 1px solid #000;
      margin-top: 40px;
      text-align: center;
      padding-top: 5px;
    }
    .print-bar {
      max-width: 780px;
      margin: 0 auto 15px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .btn-print {
      background: #1B3B2B;
      color: #fff;
      border: none;
      padding: 8px 20px;
      border-radius: 6px;
      font-weight: 600;
      cursor: pointer;
    }
    @media print {
      body { background: #fff; padding: 0; }
      .sheet { border: none; padding: 0; }
      .print-bar { display: none; }
    }
  </style>
</head>
<body>

<div class="print-bar">
  <a href="<?php echo !empty($_SESSION['admin_logged_in']) ? get_admin_home_url() . '?tab=orders' : '/account.php#orders'; ?>" style="color: #1B3B2B; text-decoration: none; font-weight: 600;">&larr; Back</a>
  <button class="btn-print" onclick="window.print()">🖨️ Print Delivery Challan / Invoice</button>
</div>

<div class="sheet">
  <div class="header">
    <div>
      <h1 class="brand-title">DreamSheets</h1>
      <div style="font-size: 12px; color: #666;">Luxury Home Bedding &bull; Direct Dispatch Hub</div>
    </div>
    <div style="text-align: right;">
      <span class="badge badge-fbd">Faridabad Self-Delivery</span>
      <div style="margin-top: 4px; font-weight: bold; font-size: 15px;">Order # <?php echo htmlspecialchars($order['id']); ?></div>
      <div style="font-size: 12px; color: #666;"><?php echo date('d M Y, h:i A', strtotime($order['createdAt'] ?? 'now')); ?></div>
    </div>
  </div>

  <div class="grid">
    <div class="box">
      <div class="box-title">Deliver To (Customer)</div>
      <div style="font-weight: bold; font-size: 15px;"><?php echo htmlspecialchars($c['fullName'] ?? ''); ?></div>
      <div style="margin-top: 4px; color: #222;">
        <?php echo htmlspecialchars($c['address'] ?? ''); ?>
        <?php echo !empty($c['apartment']) ? ', ' . htmlspecialchars($c['apartment']) : ''; ?><br>
        <?php echo htmlspecialchars($c['city'] ?? ''); ?>, <?php echo htmlspecialchars($c['state'] ?? ''); ?> - <strong><?php echo htmlspecialchars($c['pin'] ?? ''); ?></strong>
      </div>
      <div style="margin-top: 6px; font-weight: 700; color: #0d5929;">
        📞 Phone: <?php echo htmlspecialchars($c['phone'] ?? ''); ?>
      </div>
    </div>

    <div class="box">
      <div class="box-title">Delivery &amp; Collection Details</div>
      <div>
        <strong>Speed:</strong> <?php echo htmlspecialchars($order['shippingMethod'] ?? 'Standard'); ?>
      </div>
      <div style="margin-top: 4px;">
        <strong>Slot:</strong> <?php echo htmlspecialchars($order['deliveryEstimate'] ?? 'Today / Next-Day'); ?>
      </div>
      <div style="margin-top: 8px;">
        <strong>Payment Mode:</strong>
        <?php if ($isCod): ?>
          <span class="badge badge-cod">Cash on Delivery (Collect at Doorstep)</span>
        <?php else: ?>
          <span class="badge badge-fbd">Prepaid / Direct UPI</span>
        <?php endif; ?>
      </div>
      <div style="margin-top: 6px;">
        <strong>Dispatch Hub:</strong> Faridabad Main Fulfillment Hub
      </div>
    </div>
  </div>

  <table>
    <thead>
      <tr>
        <th>Item Description</th>
        <th style="width: 15%;">Variant / Size</th>
        <th style="width: 10%; text-align: center;">Qty</th>
        <th style="width: 15%; text-align: right;">Unit Price</th>
        <th style="width: 15%; text-align: right;">Total</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach (($order['items'] ?? []) as $it): ?>
        <tr>
          <td><strong><?php echo htmlspecialchars($it['title']); ?></strong></td>
          <td><?php echo htmlspecialchars($it['variantTitle']); ?></td>
          <td style="text-align: center;"><?php echo (int)$it['quantity']; ?></td>
          <td style="text-align: right;">₹<?php echo number_format($it['price'], 2); ?></td>
          <td style="text-align: right; font-weight: 600;">₹<?php echo number_format($it['total'], 2); ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <div class="total-box">
    <div style="font-size: 13px; color: #555;">Delivery Charge: ₹<?php echo number_format($order['shippingCost'] ?? 0, 2); ?></div>
    <div style="margin-top: 5px;">
      <?php if ($isCod): ?>
        <span style="font-size: 14px; font-weight: bold; margin-right: 10px; color: #B06000;">
          TOTAL CASH / UPI TO COLLECT AT DOORSTEP:
        </span>
        <span class="amount-highlight" style="color: #B06000;">₹<?php echo number_format($pricing['totalAmount'] ?? 0, 2); ?></span>
      <?php else: ?>
        <span style="font-size: 14px; font-weight: bold; margin-right: 10px; color: #137333;">
          PREPAID ONLINE VIA GOOGLE PAY (COLLECT ₹0.00):
        </span>
        <span class="amount-highlight" style="color: #137333;">₹<?php echo number_format($pricing['totalAmount'] ?? 0, 2); ?> [PAID]</span>
      <?php endif; ?>
    </div>
  </div>

  <div class="footer-signatures">
    <div>
      <div>Customer Confirmation / Received In Good Condition:</div>
      <div class="sig-line">Customer Signature &amp; Date</div>
    </div>
    <div>
      <div>Delivered by (DreamSheets Staff):</div>
      <div class="sig-line">Rider Name &amp; Signature</div>
    </div>
  </div>
</div>

</body>
</html>
