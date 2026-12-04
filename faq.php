<?php
/**
 * DreamSheets - Frequently Asked Questions (PHP)
 */

$pageTitle = "Frequently Asked Questions";
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/header.php';

$faqs = [
    [
        'q' => 'What mattress sizes do DreamSheets bedsheets accommodate?',
        'a' => 'Our sheet sets are available in Single (60×90 in), Double (90×100 in), Queen (90×108 in), and King (108×108 in) with deep pockets to accommodate mattress depths up to 10 inches.'
    ],
    [
        'q' => 'Do you support Cash on Delivery (COD)?',
        'a' => 'Yes! We support Cash on Delivery (COD) as well as secure online prepaid payments (UPI, Credit/Debit Cards, Net Banking) via our Shopify checkout.'
    ],
    [
        'q' => 'How can I track my shipment?',
        'a' => 'Once your package is picked up by Shiprocket, you receive an automated WhatsApp/SMS tracking link with your AWB number. You can also view live delivery updates in your DreamSheets Account.'
    ],
    [
        'q' => 'What is the recommended washing care for 100% cotton sheets?',
        'a' => 'We recommend washing separately in cold water on a delicate cycle using mild liquid detergent. Line dry in shade or tumble dry on low to preserve fibre softness.'
    ]
];
?>

<div class="container" style="padding-top: 3.5rem; padding-bottom: 5rem; max-width: 820px;">
  <p class="section-subtitle" style="text-align: left;">CUSTOMER HELP</p>
  <h1 style="font-family: var(--font-serif); font-size: 2.25rem; font-weight: 600; color: var(--text-dark); margin-top: 0.25rem;">
    Frequently Asked Questions
  </h1>

  <div style="margin-top: 2.5rem; display: flex; flex-direction: column; gap: 1rem;">
    <?php foreach ($faqs as $item): ?>
      <div style="background: #ffffff; border: 1px solid var(--border-color); border-radius: 1.25rem; padding: 1.5rem;">
        <h3 style="font-family: var(--font-serif); font-size: 1.15rem; font-weight: 600; color: var(--forest-green);"><?php echo htmlspecialchars($item['q']); ?></h3>
        <p style="font-size: 0.9rem; color: #4E544E; margin-top: 0.5rem; line-height: 1.6;"><?php echo htmlspecialchars($item['a']); ?></p>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
