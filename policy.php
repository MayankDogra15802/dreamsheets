<?php
/**
 * DreamSheets - Store Policies (PHP)
 */

require_once __DIR__ . '/config/config.php';

$type = $_GET['type'] ?? 'shipping';
$policies = [
    'shipping' => [
        'title' => 'Shipping & Delivery Policy',
        'points' => [
            'All orders are processed and packed within 24–48 business hours at our textile warehouse.',
            'We ship pan-India via our logistics partner Shiprocket, reaching most metropolitan areas within 3–5 business days.',
            'Complimentary standard delivery applies automatically to qualifying orders above ₹1,499.',
            'Real-time AWB tracking numbers are shared immediately upon courier pickup.'
        ]
    ],
    'returns' => [
        'title' => 'Returns & Exchange Policy',
        'points' => [
            'We offer a hassle-free 7-day return or exchange policy for all unwashed, unused bedding in its original packaging with tags intact.',
            'If you notice any transit damage or stitching flaws, contact us at care@dreamsheets.in within 48 hours of delivery.',
            'Approved refunds are remitted to your original payment mode (or bank transfer for COD) within 5–7 working days.'
        ]
    ],
    'privacy' => [
        'title' => 'Privacy Policy',
        'points' => [
            'DreamSheets respects your personal privacy. Customer checkout and payment data are encrypted and managed securely via Shopify.',
            'Your contact details are solely used for order dispatch, shipment notifications, and customer support.'
        ]
    ]
];

$selected = $policies[$type] ?? $policies['shipping'];
$pageTitle = $selected['title'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="padding-top: 3.5rem; padding-bottom: 5rem; max-width: 820px;">
  <p class="section-subtitle" style="text-align: left;">DREAMSHEETS POLICIES</p>
  <h1 style="font-family: var(--font-serif); font-size: 2.25rem; font-weight: 600; color: var(--text-dark); margin-top: 0.25rem;">
    <?php echo htmlspecialchars($selected['title']); ?>
  </h1>

  <div style="background: #ffffff; border: 1px solid var(--border-color); border-radius: 1.5rem; padding: 2rem; margin-top: 2rem;">
    <ul style="padding-left: 1.25rem; display: flex; flex-direction: column; gap: 1rem; color: #4E544E; font-size: 0.95rem; line-height: 1.7;">
      <?php foreach ($selected['points'] as $pt): ?>
        <li><?php echo htmlspecialchars($pt); ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
