<?php
/**
 * DreamSheets - Shopping Cart Page (PHP)
 * Enhanced with Flipkart-inspired Layout & Professional Price Details Panel:
 * 1. Price Details Panel:
 *    - Price (X items), Discount, Coupons for you, Platform Fee, Delivery Charges, Total Amount, Savings message
 *    - Positioned on right side of cart on desktop, and directly below cart products on mobile.
 * 2. Price Calculation:
 *    - Original Item Total = Original Price × Quantity
 *    - Selling Item Total = Selling Price × Quantity
 *    - Product Discount = Original Item Total − Selling Item Total
 *    - Original Subtotal = Sum of all Original Item Totals
 *    - Selling Subtotal = Sum of all Selling Item Totals
 *    - Total Product Discount = Original Subtotal − Selling Subtotal
 *    - Coupon Discount = Validated coupon discount calculated by backend
 *    - Platform Fee = Configured platform fee
 *    - Delivery Charges = Shipping amount calculated from configured rules
 *    - Final Payable Amount = Selling Subtotal − Coupon Discount + Platform Fee + Delivery Charges + Applicable Taxes
 *    - Taxes handled correctly without charging tax twice
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/lib/Cart.php';
require_once __DIR__ . '/lib/Coupon.php';
require_once __DIR__ . '/lib/DemoData.php';

// Handle Action Queries (Remove, Save for Later, Move to Cart, Remove Saved, Update Qty, Buy Now, Coupon Actions)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'apply_coupon') {
    require_csrf_post();
    $code = sanitize_text($_POST['coupon_code'] ?? '', 40);
    $cart = Cart::get();
    $sSubtotal = 0;
    foreach (($cart['lines'] ?? []) as $line) {
        $uPrice = (float)($line['merchandise']['price']['amount'] ?? 999);
        $sSubtotal += ($uPrice * (int)($line['quantity'] ?? 1));
    }
    $res = Coupon::apply($code, $sSubtotal);
    if ($res['valid']) {
        $_SESSION['cart_notice'] = "Coupon '{$res['code']}' applied! You saved " . formatPrice($res['discount']) . ".";
    } else {
        $_SESSION['cart_error'] = $res['error'];
    }
    header("Location: /cart");
    exit;
}

if (isset($_GET['action'])) {
    $action = $_GET['action'];
    $lineId = $_GET['lineId'] ?? '';
    $savedId = $_GET['savedId'] ?? '';
    $variantId = $_GET['variantId'] ?? '';
    $quantity = isset($_GET['quantity']) ? max(1, (int)$_GET['quantity']) : 1;

    if ($action === 'remove_coupon') {
        Coupon::remove();
        $_SESSION['cart_notice'] = "Coupon removed.";
        header("Location: /cart");
        exit;
    } elseif ($action === 'remove' && !empty($lineId)) {
        Cart::remove($lineId);
        header("Location: /cart");
        exit;
    } elseif ($action === 'save' && !empty($lineId)) {
        Cart::saveForLater($lineId);
        header("Location: /cart");
        exit;
    } elseif ($action === 'move' && !empty($savedId)) {
        Cart::moveToCart($savedId);
        header("Location: /cart");
        exit;
    } elseif ($action === 'remove_saved' && !empty($savedId)) {
        Cart::removeSaved($savedId);
        header("Location: /cart");
        exit;
    } elseif ($action === 'update_qty' && !empty($lineId)) {
        Cart::update($lineId, $quantity);
        header("Location: /cart");
        exit;
    } elseif ($action === 'buy_now') {
        if (!empty($variantId)) {
            Cart::add($variantId, $quantity);
        }
        header("Location: /checkout");
        exit;
    }
}

// If direct checkout redirect is requested from cart
if (isset($_GET['checkout'])) {
    header("Location: /checkout");
    exit;
}

/**
 * ============================================================================
 * HEADLESS CHECKOUT ARCHITECTURE & RETURN NAVIGATION NOTE:
 * ============================================================================
 * When users proceed to checkout, they are redirected to Shopify's secure hosted
 * checkout environment (dreamsheets-store.myshopify.com/cart/c/...).
 * 
 * NOTE: The store-name link in the top-left header of Shopify's hosted checkout
 * page is controlled natively by Shopify and points to dreamsheets-store.myshopify.com.
 * To ensure users return to our custom DreamSheets storefront, our app:
 * 1. Appends return/cancel destination parameters (return_to, cancel_url, redirect_url)
 *    to checkoutUrl pointing to our custom storefront URL (SITE_URL / NEXT_PUBLIC_APP_URL).
 * 2. Provides clear in-app "Continue Shopping" paths back to /collections/all.
 * 3. Never links users to default Shopify theme storefront pages.
 * ============================================================================
 */
$pageTitle = "Shopping Bag";
require_once __DIR__ . '/includes/header.php';

$cart = Cart::get();
$lines = $cart['lines'] ?? [];
$savedItems = Cart::getSaved();

// Centralized calculation logic reusing Cart::calculatePricing
$pricing = $cart['pricing'] ?? Cart::calculatePricing($lines);
$originalSubtotal = $pricing['originalSubtotal'];
$sellingSubtotal = $pricing['sellingSubtotal'];
$totalProductDiscount = $pricing['totalProductDiscount'];
$totalItemsCount = $pricing['totalQuantity'];
$couponDiscount = $pricing['couponDiscount'];
$appliedCoupon = $pricing['coupon'];
$platformFee = $pricing['platformFee'];
$deliveryCharges = $pricing['deliveryCharges'];
$isFreeDelivery = $pricing['isFreeDelivery'];
$standardShippingFee = $pricing['standardShippingFee'];
$applicableTaxes = $pricing['applicableTaxes'];
$embeddedTaxAmount = $pricing['embeddedTaxAmount'];
$taxInclusive = $pricing['taxInclusive'];
$taxRate = $pricing['taxRate'];
$finalPayableAmount = $pricing['finalPayableAmount'];
$totalSavings = $pricing['totalSavings'];
$itemsBreakdown = $pricing['items'] ?? [];

// Recommended products for "Items you may have missed"
if (isShopifyConfigured()) {
    try {
        $recommendations = ShopifyStorefront::fetchProducts(5);
    } catch (\Throwable $e) {
        $recommendations = array_slice(DemoData::getBestsellingBedsheets(), 0, 5);
    }
} else {
    $recommendations = array_slice(DemoData::getBestsellingBedsheets(), 0, 5);
}
?>

<div class="container" style="padding-top: 2.5rem; padding-bottom: 5rem;">
  <!-- Flash Notices & Alerts -->
  <?php if (!empty($_SESSION['cart_notice'])): ?>
    <div style="background: #E8F4EC; border: 1px solid #C4E2CD; color: var(--forest-green); padding: 0.85rem 1.25rem; border-radius: 0.75rem; margin-bottom: 1.5rem; font-size: 0.9rem; display: flex; align-items: center; justify-content: space-between;">
      <span><strong>Notice:</strong> <?php echo htmlspecialchars($_SESSION['cart_notice']); ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background: none; border: none; font-size: 1.1rem; cursor: pointer; color: var(--forest-green);">&times;</button>
    </div>
    <?php unset($_SESSION['cart_notice']); ?>
  <?php endif; ?>

  <?php if (!empty($_SESSION['cart_error'])): ?>
    <div style="background: #FDF2F2; border: 1px solid #F8B4B4; color: #9B1C1C; padding: 0.85rem 1.25rem; border-radius: 0.75rem; margin-bottom: 1.5rem; font-size: 0.9rem; display: flex; align-items: center; justify-content: space-between;">
      <span><strong>Coupon Error:</strong> <?php echo htmlspecialchars($_SESSION['cart_error']); ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background: none; border: none; font-size: 1.1rem; cursor: pointer; color: #9B1C1C;">&times;</button>
    </div>
    <?php unset($_SESSION['cart_error']); ?>
  <?php endif; ?>

  <div style="display: flex; align-items: baseline; justify-content: space-between; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 0.75rem;">
    <div>
      <h1 style="font-family: var(--font-serif); font-size: 2.25rem; font-weight: 600; color: var(--text-dark); margin: 0;">
        <?php echo t('nav_bag', 'Shopping Bag'); ?>
        <?php if (!empty($lines)): ?>
          <span style="font-size: 1.15rem; font-family: var(--font-sans); font-weight: 500; color: var(--text-muted); margin-left: 0.5rem;">
            (<?php echo $totalItemsCount; ?> <?php echo $totalItemsCount === 1 ? 'item' : 'items'; ?>)
          </span>
        <?php endif; ?>
      </h1>
      <p style="font-size: 0.88rem; color: var(--text-muted); margin-top: 0.25rem;">
        Review your luxury bedding selections with secure checkout and express delivery.
      </p>
    </div>
    <a href="/" style="font-size: 0.88rem; font-weight: 600; color: var(--forest-green); text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem;">
      &larr; Continue Shopping / Back to DreamSheets Storefront
    </a>
  </div>

  <?php if (empty($lines) && empty($savedItems)): ?>
    <div style="text-align: center; padding: 4.5rem 1.5rem; background: #ffffff; border: 1px solid var(--border-color); border-radius: 1.5rem; margin-top: 1.5rem;">
      <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="var(--gold-accent)" stroke-width="1.5" style="margin: 0 auto;">
        <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
        <line x1="3" y1="6" x2="21" y2="6"></line>
        <path d="M16 10a4 4 0 0 1-8 0"></path>
      </svg>
      <h2 style="font-family: var(--font-serif); font-size: 1.6rem; margin-top: 1.25rem; color: var(--text-dark);">
        <?php echo t('empty_bag', 'Your bag is empty'); ?>
      </h2>
      <p style="font-size: 0.92rem; color: var(--text-muted); margin-top: 0.5rem; max-width: 480px; margin-left: auto; margin-right: auto;">
        Explore our 100% cotton double &amp; single bedsheets, dohars, cushion covers, towels, doormats, and curtains.
      </p>
      <a href="/" class="btn-primary" style="margin-top: 1.75rem; display: inline-block; padding: 0.85rem 2rem;">
        Continue Shopping / Back to DreamSheets Storefront &rarr;
      </a>
    </div>
  <?php else: ?>
    <!-- 2-COLUMN GRID (Desktop: Cart Left, Price Details Right; Mobile: Price Details below cart products) -->
    <div class="cart-page-grid">
      <!-- COLUMN 1: Active Cart Item Cards -->
      <div class="cart-items-column">
        <?php if (empty($lines)): ?>
          <div style="background: #ffffff; border: 1px solid var(--border-color); border-radius: 1rem; padding: 2rem; text-align: center; margin-bottom: 2rem;">
            <p style="font-family: var(--font-serif); font-size: 1.25rem; margin-bottom: 0.5rem;">Your active bag is empty</p>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1rem;">Items you saved for later are listed below.</p>
            <a href="/collections/all" class="btn-primary" style="display: inline-block; padding: 0.6rem 1.4rem; font-size: 0.85rem;">Browse Bedding</a>
          </div>
        <?php else: ?>
          <!-- Header Delivery Info Strip (Flipkart-Inspired) -->
          <div class="cart-header-strip">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--forest-green)" stroke-width="2">
                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                <circle cx="12" cy="10" r="3"></circle>
              </svg>
              <span>Deliver to: <strong>Faridabad - 121010</strong></span>
            </div>
            <span style="font-size: 0.78rem; color: var(--forest-green); font-weight: 600; background: #E8F4EC; padding: 3px 8px; border-radius: 4px;">
              <?php echo $isFreeDelivery ? 'FREE Express Delivery' : 'Standard Delivery'; ?>
            </span>
          </div>

          <!-- Active Cart Item Cards -->
          <?php foreach ($lines as $line): 
            $merch = $line['merchandise'];
            $lineId = $line['id'];
            $itemCalc = $itemsBreakdown[$lineId] ?? null;
            $sellingPrice = $itemCalc['sellingPrice'] ?? (float)($merch['price']['amount'] ?? 999);
            $originalPrice = $itemCalc['originalPrice'] ?? $sellingPrice;
            $qty = $itemCalc['quantity'] ?? (int)($line['quantity'] ?? 1);
            $originalItemTotal = $itemCalc['originalItemTotal'] ?? ($originalPrice * $qty);
            $sellingItemTotal = $itemCalc['sellingItemTotal'] ?? ($sellingPrice * $qty);
            $itemProductDiscount = $itemCalc['productDiscount'] ?? ($originalItemTotal - $sellingItemTotal);

            $discountPercent = calculateDiscountPercentage($sellingPrice, $originalPrice);
            $productHandle = $merch['product']['handle'] ?? 'bedsheets';
            $productTitle = function_exists('t_product_title') ? t_product_title($merch['product']['title'] ?? 'Bedding Item') : ($merch['product']['title'] ?? 'Bedding Item');
            $variantTitle = $merch['title'] !== 'Default Title' ? (function_exists('t_size') ? t_size($merch['title']) : $merch['title']) : 'Standard Set';
            $variantId = $merch['id'] ?? '';
          ?>
            <div class="cart-item-card" data-line-id="<?php echo htmlspecialchars($lineId); ?>">
              <div class="cart-item-body">
                <!-- LEFT SIDE: Product image + Quantity dropdown below image + Delivery -->
                <div class="cart-item-left">
                  <a href="/products/<?php echo htmlspecialchars($productHandle); ?>" class="cart-item-img-link" title="<?php echo htmlspecialchars($productTitle); ?>">
                    <img src="<?php echo htmlspecialchars($merch['image']['url'] ?? '/public/images/cat-bedsheet-sets.jpg'); ?>" alt="<?php echo htmlspecialchars($productTitle); ?>">
                  </a>

                  <!-- Quantity Dropdown directly below image -->
                  <div class="cart-qty-wrapper">
                    <select class="cart-qty-select" aria-label="Quantity" onchange="onQuantityDropdownChange('<?php echo htmlspecialchars($lineId); ?>', this.value)">
                      <?php 
                        $maxDropdown = max(10, $qty);
                        for ($i = 1; $i <= $maxDropdown; $i++): 
                      ?>
                        <option value="<?php echo $i; ?>" <?php echo $i === $qty ? 'selected' : ''; ?>>
                          Qty: <?php echo $i; ?>
                        </option>
                      <?php endfor; ?>
                    </select>
                    <span class="cart-qty-chevron">
                      <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    </span>
                  </div>

                  <div class="cart-item-delivery">
                    Delivery by <?php echo date('D, M j', strtotime('+4 days')); ?>
                  </div>
                </div>

                <!-- RIGHT SIDE: Product name, variant, seller, price -->
                <div class="cart-item-right">
                  <h3 class="cart-item-title">
                    <a href="/products/<?php echo htmlspecialchars($productHandle); ?>">
                      <?php echo htmlspecialchars($productTitle); ?>
                    </a>
                  </h3>
                  <div class="cart-item-variant">
                    Size: <strong><?php echo htmlspecialchars($variantTitle); ?></strong>
                  </div>

                  <div class="cart-item-seller">
                    <span>Seller: DreamSheets Studio</span>
                    <span class="assured-badge">
                      <svg width="12" height="12" viewBox="0 0 24 24" fill="#B8955A" stroke="#B8955A" stroke-width="1"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                      Assured
                    </span>
                  </div>

                  <!-- Price & Discount Row -->
                  <div class="cart-item-pricing">
                    <?php if ($discountPercent && $discountPercent > 0): ?>
                      <span class="discount-pill">&darr; <?php echo $discountPercent; ?>% OFF</span>
                      <span class="original-price"><?php echo formatPrice($originalItemTotal); ?></span>
                    <?php endif; ?>
                    <span class="active-price"><?php echo formatPrice($sellingItemTotal); ?></span>
                  </div>

                  <?php if ($itemProductDiscount > 0): ?>
                    <div class="cart-item-savings">
                      You save <?php echo formatPrice($itemProductDiscount); ?> on this item
                    </div>
                  <?php endif; ?>
                </div>
              </div>

              <!-- BOTTOM ACTION BAR: 3 buttons separated by borders -->
              <div class="cart-actions-bar">
                <button type="button" class="cart-bar-btn" onclick="saveItemForLater('<?php echo htmlspecialchars($lineId); ?>')" title="Save this item for later purchase">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path>
                  </svg>
                  <span>Save for later</span>
                </button>

                <button type="button" class="cart-bar-btn" onclick="removeCartItem('<?php echo htmlspecialchars($lineId); ?>')" title="Remove item from bag">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="3 6 5 6 21 6"></polyline>
                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                  </svg>
                  <span>Remove</span>
                </button>

                <button type="button" class="cart-bar-btn buy-now-btn" onclick="buyItemNow('<?php echo htmlspecialchars($lineId); ?>', '<?php echo htmlspecialchars($variantId); ?>', <?php echo $qty; ?>)" title="Proceed straight to checkout with this product">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1">
                    <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
                  </svg>
                  <span>Buy this now</span>
                </button>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- COLUMN 2: Professional Price Details Panel (Right side on Desktop, Below products on Mobile) -->
      <div class="cart-summary-column">
        <div class="price-details-card">
          <!-- Card Header -->
          <div class="price-details-header">
            <?php echo t('price_details_title', 'PRICE DETAILS'); ?>
          </div>

          <!-- Card Body -->
          <div class="price-details-body">
            <!-- 1. Price (X items) -->
            <div class="price-detail-row">
              <span class="detail-label">Price (<?php echo $totalItemsCount; ?> <?php echo $totalItemsCount === 1 ? 'item' : 'items'; ?>)</span>
              <span class="detail-value"><?php echo formatPrice($originalSubtotal); ?></span>
            </div>

            <!-- 2. Discount -->
            <div class="price-detail-row">
              <span class="detail-label">Discount</span>
              <span class="detail-value <?php echo $totalProductDiscount > 0 ? 'discount-text' : ''; ?>">
                <?php if ($totalProductDiscount > 0): ?>
                  - <?php echo formatPrice($totalProductDiscount); ?>
                <?php else: ?>
                  <?php echo formatPrice(0); ?>
                <?php endif; ?>
              </span>
            </div>

            <!-- 3. Coupons for you -->
            <div class="price-detail-row">
              <div class="detail-label-group">
                <span class="detail-label">Coupons for you</span>
                <?php if ($appliedCoupon): ?>
                  <span class="applied-coupon-tag">
                    <strong><?php echo htmlspecialchars($appliedCoupon['code']); ?></strong>
                    <a href="/cart.php?action=remove_coupon" class="remove-coupon-link" title="Remove coupon">&times; Remove</a>
                  </span>
                <?php else: ?>
                  <button type="button" class="btn-toggle-coupon" onclick="toggleCouponBox()">Apply Coupon</button>
                <?php endif; ?>
              </div>
              <span class="detail-value <?php echo $couponDiscount > 0 ? 'discount-text' : ''; ?>">
                <?php if ($couponDiscount > 0): ?>
                  - <?php echo formatPrice($couponDiscount); ?>
                <?php else: ?>
                  <span style="color: var(--text-muted); font-size: 0.88rem;">--</span>
                <?php endif; ?>
              </span>
            </div>

            <?php
              $autoCouponNotice = $_SESSION['dreamsheets_coupon_notice'] ?? '';
              unset($_SESSION['dreamsheets_coupon_notice']);
            ?>
            <?php if ($autoCouponNotice !== ''): ?>
              <div style="background:#FEF2F2; color:#991B1B; border:1px solid #FECACA; border-radius:0.5rem; padding:0.5rem 0.75rem; font-size:0.78rem; font-weight:600; margin:0.35rem 0 0.65rem;">
                <?php echo htmlspecialchars($autoCouponNotice); ?>
              </div>
            <?php endif; ?>

            <!-- Expandable Coupon Input Box -->
            <div id="couponBox" class="coupon-box-wrapper" style="<?php echo (!$appliedCoupon && !empty($_SESSION['cart_error'])) ? 'display: block;' : 'display: none;'; ?>">
              <form method="POST" action="/cart.php" class="coupon-form-inline" id="couponForm">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="apply_coupon">
                <div class="coupon-input-group">
                  <input type="text" name="coupon_code" id="couponCodeInput" placeholder="Enter coupon code (e.g. SLEEPWELL)" class="coupon-input-text" autocomplete="off" required>
                  <button type="submit" class="coupon-apply-btn">Apply</button>
                </div>
              </form>
              <div class="available-coupons-chips">
                <span class="coupon-chip" onclick="applyQuickCoupon('SLEEPWELL')" title="Flat ₹79 off on orders above ₹499">SLEEPWELL (-₹79)</span>
                <span class="coupon-chip" onclick="applyQuickCoupon('DREAM25')" title="25% off on orders above ₹799">DREAM25 (25% OFF)</span>
                <span class="coupon-chip" onclick="applyQuickCoupon('FLAT100')" title="Flat ₹100 off on orders above ₹999">FLAT100 (-₹100)</span>
              </div>
            </div>

            <?php if ($platformFee > 0): ?>
            <!-- 4. Platform Fee -->
            <div class="price-detail-row">
              <span class="detail-label">Platform Fee</span>
              <span class="detail-value"><?php echo formatPrice($platformFee); ?></span>
            </div>
            <?php endif; ?>

            <!-- 5. Delivery Charges -->
            <div class="price-detail-row">
              <span class="detail-label">Delivery Charges</span>
              <span class="detail-value">
                <?php if ($isFreeDelivery): ?>
                  <span class="strikethrough-fee"><?php echo formatPrice($standardShippingFee); ?></span>
                  <span class="free-delivery-badge">FREE</span>
                <?php else: ?>
                  <span><?php echo formatPrice($deliveryCharges); ?></span>
                <?php endif; ?>
              </span>
            </div>

            <!-- Applicable Taxes row (only if taxes are exclusive; if inclusive, note is shown below) -->
            <?php if (!$taxInclusive && $applicableTaxes > 0): ?>
              <div class="price-detail-row">
                <span class="detail-label">Applicable Taxes (GST <?php echo round($taxRate * 100); ?>%)</span>
                <span class="detail-value">+ <?php echo formatPrice($applicableTaxes); ?></span>
              </div>
            <?php endif; ?>

            <!-- Separator -->
            <div class="price-details-divider"></div>

            <!-- 6. Total Amount / Final Payable Amount -->
            <div class="price-detail-row total-amount-row">
              <div>
                <span class="total-label">Total Amount</span>
                <?php if ($taxInclusive): ?>
                  <div class="taxes-inclusive-note">(Inclusive of all taxes &amp; GST &bull; Includes <?php echo formatPrice($embeddedTaxAmount); ?> GST)</div>
                <?php endif; ?>
              </div>
              <span class="total-amount-value"><?php echo formatPrice($finalPayableAmount); ?></span>
            </div>

            <!-- 7. Savings Message -->
            <?php if ($totalSavings > 0): ?>
              <div class="savings-alert-box">
                <span class="savings-badge-icon">%</span>
                <span>You'll save <?php echo formatPrice($totalSavings); ?> on this order!</span>
              </div>
            <?php endif; ?>

            <!-- Place Order / Checkout Button -->
            <!-- 
              HEADLESS CHECKOUT ARCHITECTURE NOTE:
              In a headless Shopify integration, clicking "Place Order" directs the customer
              to Shopify's secure hosted checkout (dreamsheets-store.myshopify.com/cart/c/...).
              NOTE: The store-name link in the top-left header of Shopify's hosted checkout
              page is controlled natively by Shopify and points to dreamsheets-store.myshopify.com.
              Our app appends return/cancel parameters (return_to, cancel_url, redirect_url)
              pointing to our custom DreamSheets storefront (SITE_URL / NEXT_PUBLIC_APP_URL / localhost)
              so users return directly to our custom UI instead of Shopify's default Horizon theme.
            -->
            <div style="margin-top: 1.5rem;">
              <?php if (!empty($lines)): ?>
                <a href="/checkout" class="btn-place-order" style="text-decoration: none;">
                  Proceed to Checkout &rarr;
                </a>
              <?php else: ?>
                <a href="/collections/all" class="btn-place-order" style="text-decoration: none;">
                  Explore Bedding Collections &rarr;
                </a>
              <?php endif; ?>

              <a href="/" class="btn-return-storefront" style="display: block; text-align: center; margin-top: 0.85rem; padding: 0.75rem 1rem; border: 1px solid var(--border-color); border-radius: 999px; font-size: 0.85rem; font-weight: 600; color: var(--text-dark); background: #ffffff; text-decoration: none; transition: all 0.2s ease;">
                &larr; Continue Shopping / Back to DreamSheets Storefront
              </a>
              <p style="font-size: 0.78rem; color: var(--text-muted); text-align: center; margin-top: 0.65rem; line-height: 1.4;">
                🔒 Safe and secure checkout on our official store domain.
              </p>
            </div>
          </div>
        </div>

        <!-- Trust & Security Box (Below Price Details Card) -->
        <div class="cart-trust-shield">
          <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#878787" stroke-width="1.6">
            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
            <path d="m9 12 2 2 4-4"></path>
          </svg>
          <span>Safe and secure payments. Easy returns. 100% Authentic products.</span>
        </div>
      </div>
    </div>

    <!-- SAVED FOR LATER SECTION (Full Width Below Active Cart) -->
    <?php if (!empty($savedItems)): ?>
      <div class="saved-for-later-section" style="margin-top: 3.5rem;">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.25rem;">
          <div>
            <h2 style="font-family: var(--font-serif); font-size: 1.4rem; font-weight: 600; color: var(--text-dark); margin: 0;">
              Saved For Later (<?php echo count($savedItems); ?>)
            </h2>
            <p style="font-size: 0.82rem; color: var(--text-muted); margin-top: 0.2rem;">
              Items saved aside &mdash; ready to move back to your shopping bag anytime.
            </p>
          </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr; gap: 1rem;">
          <?php foreach ($savedItems as $savedId => $sItem): 
            $sPrice = (float)($sItem['price'] ?? 999);
            $sQty = (int)($sItem['quantity'] ?? 1);
            $sCompare = !empty($sItem['compareAtPrice']) ? (float)$sItem['compareAtPrice'] : $sPrice;
            $sDisc = calculateDiscountPercentage($sPrice, $sCompare);
            $sTitle = htmlspecialchars($sItem['title'] ?? 'Bedding Item');
            $sHandle = htmlspecialchars($sItem['handle'] ?? 'bedsheets');
            $sVariant = htmlspecialchars($sItem['variantTitle'] ?? 'Standard');
          ?>
            <div class="cart-item-card saved-item-card" data-saved-id="<?php echo htmlspecialchars($savedId); ?>">
              <div class="cart-item-body">
                <div class="cart-item-left">
                  <a href="/products/<?php echo $sHandle; ?>" class="cart-item-img-link" title="<?php echo $sTitle; ?>">
                    <img src="<?php echo htmlspecialchars($sItem['image'] ?? '/public/images/cat-bedsheet-sets.jpg'); ?>" alt="<?php echo $sTitle; ?>">
                  </a>
                  <span style="font-size: 0.78rem; font-weight: 600; color: var(--text-muted); margin-top: 0.5rem; text-align: center;">
                    Qty: <?php echo $sQty; ?>
                  </span>
                </div>

                <div class="cart-item-right">
                  <h3 class="cart-item-title">
                    <a href="/products/<?php echo $sHandle; ?>"><?php echo $sTitle; ?></a>
                  </h3>
                  <div class="cart-item-variant">Size: <strong><?php echo $sVariant; ?></strong></div>

                  <div class="cart-item-seller">
                    <span>Seller: DreamSheets Studio</span>
                    <span class="assured-badge">
                      <svg width="12" height="12" viewBox="0 0 24 24" fill="#B8955A" stroke="#B8955A" stroke-width="1"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                      Assured
                    </span>
                  </div>

                  <div class="cart-item-pricing">
                    <?php if ($sDisc && $sDisc > 0): ?>
                      <span class="discount-pill">&darr; <?php echo $sDisc; ?>% OFF</span>
                      <span class="original-price"><?php echo formatPrice($sCompare * $sQty); ?></span>
                    <?php endif; ?>
                    <span class="active-price"><?php echo formatPrice($sPrice * $sQty); ?></span>
                  </div>
                </div>
              </div>

              <div class="cart-actions-bar">
                <button type="button" class="cart-bar-btn buy-now-btn" onclick="moveSavedToCart('<?php echo htmlspecialchars($savedId); ?>')" title="Move this item back to your active cart">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="9" cy="21" r="1"></circle>
                    <circle cx="20" cy="21" r="1"></circle>
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                  </svg>
                  <span>Move to Cart</span>
                </button>

                <button type="button" class="cart-bar-btn" onclick="removeSavedItem('<?php echo htmlspecialchars($savedId); ?>')" title="Permanently delete from saved list">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="3 6 5 6 21 6"></polyline>
                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                  </svg>
                  <span>Remove</span>
                </button>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <!-- RECOMMENDATIONS: "Items you may have missed" (Flipkart Inspired) -->
    <?php if (!empty($recommendations)): ?>
      <div class="recommendations-section" style="margin-top: 3.5rem;">
        <div style="border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem; margin-bottom: 1.5rem;">
          <h2 style="font-family: var(--font-serif); font-size: 1.35rem; font-weight: 600; color: var(--text-dark); margin: 0;">
            Items you may have missed
          </h2>
          <p style="font-size: 0.82rem; color: var(--text-muted); margin-top: 0.2rem;">
            Customers who viewed your bedding essentials also loved these handcrafted pieces.
          </p>
        </div>

        <div class="rec-grid">
          <?php foreach ($recommendations as $rec): 
            $recPrice = (float)($rec['priceRange']['minVariantPrice']['amount'] ?? 999);
            $recComp = (float)($rec['compareAtPriceRange']['minVariantPrice']['amount'] ?? ($recPrice * 1.35));
            $recDisc = calculateDiscountPercentage($recPrice, $recComp) ?? 25;
            $recVarId = $rec['variants']['nodes'][0]['id'] ?? 'demo-rec-1';
          ?>
            <div class="rec-card">
              <a href="/products/<?php echo htmlspecialchars($rec['handle']); ?>" class="rec-img-wrap">
                <img src="<?php echo htmlspecialchars($rec['featuredImage']['url']); ?>" alt="<?php echo htmlspecialchars($rec['title']); ?>">
              </a>
              <div class="rec-info">
                <a href="/products/<?php echo htmlspecialchars($rec['handle']); ?>" class="rec-title">
                  <?php echo htmlspecialchars($rec['title']); ?>
                </a>
                <div class="rec-pricing">
                  <span class="rec-price"><?php echo formatPrice($recPrice); ?></span>
                  <span class="rec-comp"><?php echo formatPrice($recComp); ?></span>
                  <span class="rec-disc"><?php echo $recDisc; ?>% off</span>
                </div>
                <div class="rec-tag">
                  <svg width="10" height="10" viewBox="0 0 24 24" fill="#B8955A" stroke="#B8955A"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                  Assured
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>

<script>
/**
 * DreamSheets Cart Page Management Handlers
 */
async function onQuantityDropdownChange(lineId, qty) {
  try {
    const res = await fetch('/api/cart.php', {
      method: 'PATCH',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ lineId: lineId, quantity: parseInt(qty, 10) })
    });
    if (res.ok) {
      window.location.reload();
    } else {
      window.location.href = `/cart.php?action=update_qty&lineId=${encodeURIComponent(lineId)}&quantity=${qty}`;
    }
  } catch (err) {
    window.location.href = `/cart.php?action=update_qty&lineId=${encodeURIComponent(lineId)}&quantity=${qty}`;
  }
}

async function removeCartItem(lineId) {
  if (!confirm('Are you sure you want to remove this item from your cart?')) {
    return;
  }
  try {
    const res = await fetch('/api/cart.php', {
      method: 'DELETE',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ lineId: lineId })
    });
    if (res.ok) {
      window.location.reload();
    } else {
      window.location.href = `/cart.php?action=remove&lineId=${encodeURIComponent(lineId)}`;
    }
  } catch (err) {
    window.location.href = `/cart.php?action=remove&lineId=${encodeURIComponent(lineId)}`;
  }
}

async function saveItemForLater(lineId) {
  try {
    const res = await fetch('/api/cart.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'save_for_later', lineId: lineId })
    });
    if (res.ok) {
      window.location.reload();
    } else {
      window.location.href = `/cart.php?action=save&lineId=${encodeURIComponent(lineId)}`;
    }
  } catch (err) {
    window.location.href = `/cart.php?action=save&lineId=${encodeURIComponent(lineId)}`;
  }
}

async function moveSavedToCart(savedId) {
  try {
    const res = await fetch('/api/cart.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'move_to_cart', savedId: savedId })
    });
    if (res.ok) {
      window.location.reload();
    } else {
      window.location.href = `/cart.php?action=move&savedId=${encodeURIComponent(savedId)}`;
    }
  } catch (err) {
    window.location.href = `/cart.php?action=move&savedId=${encodeURIComponent(savedId)}`;
  }
}

async function removeSavedItem(savedId) {
  if (!confirm('Are you sure you want to remove this saved item?')) {
    return;
  }
  try {
    const res = await fetch('/api/cart.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'remove_saved', savedId: savedId })
    });
    if (res.ok) {
      window.location.reload();
    } else {
      window.location.href = `/cart.php?action=remove_saved&savedId=${encodeURIComponent(savedId)}`;
    }
  } catch (err) {
    window.location.href = `/cart.php?action=remove_saved&savedId=${encodeURIComponent(savedId)}`;
  }
}

function buyItemNow(lineId, variantId, qty) {
  window.location.href = '/checkout';
}

function toggleCouponBox() {
  const box = document.getElementById('couponBox');
  if (box) {
    const isHidden = (box.style.display === 'none' || box.style.display === '');
    box.style.display = isHidden ? 'block' : 'none';
    if (isHidden) {
      const input = document.getElementById('couponCodeInput');
      if (input) input.focus();
    }
  }
}

function applyQuickCoupon(code) {
  const input = document.getElementById('couponCodeInput');
  const form = document.getElementById('couponForm');
  if (input && form) {
    input.value = code;
    form.submit();
  }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
