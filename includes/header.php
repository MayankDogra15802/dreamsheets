<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/Cart.php';

$cartCount = Cart::getCount();
$currentUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$currentPage = basename($_SERVER['PHP_SELF']);
$currentHandle = $_GET['handle'] ?? '';
$isHome = ($currentUri === '/' || $currentPage === 'index.php' || $currentUri === '/index.php');
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars(function_exists('getCurrentLanguage') ? getCurrentLanguage() : 'en'); ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' | ' . SITE_NAME : SITE_NAME . ' | ' . SITE_TAGLINE; ?></title>
  <meta name="description" content="Sleep in cloud-soft comfort with DreamSheets. Discover Double &amp; Single Bedsheets, Kids Bedsheets, Dewan Sets, Dohars, Comforters, Quilts, Cushion Covers, Towels, Doormats, and Curtains.">
  <link rel="stylesheet" href="/public/css/style.css">
  <link rel="stylesheet" href="/public/assets/css/locale-selector.css">
  <script>
    window.dsCountryData = <?php echo json_encode(function_exists('getCurrentCountryData') ? getCurrentCountryData() : ['code' => 'IN', 'symbol' => '₹', 'currency' => 'INR', 'locale' => 'en_IN', 'rate' => 1.0]); ?>;
    window.dsLanguageData = <?php echo json_encode(function_exists('getCurrentLanguageData') ? getCurrentLanguageData() : ['code' => 'en', 'name' => 'English']); ?>;
    window.dsCurrencySymbol = window.dsCountryData.symbol || '₹';
    window.dsCurrencyRate = Number(window.dsCountryData.rate || 1.0);
    window.dsCurrencyCode = window.dsCountryData.currency || 'INR';
    window.dsIsCustomerLoggedIn = <?php echo !empty($_SESSION['customer_email']) ? 'true' : 'false'; ?>;

    window.formatMoney = function(amountInINR) {
        const rate = window.dsCurrencyRate || 1.0;
        const sym = window.dsCurrencySymbol || '₹';
        const code = window.dsCurrencyCode || 'INR';
        const loc = window.dsCountryData?.locale || 'en-IN';
        const num = Number(amountInINR || 0);

        if (code === 'INR') {
            return sym + num.toLocaleString('en-IN', { maximumFractionDigits: 0 });
        }
        const converted = num * rate;
        if (code === 'JPY') {
            return sym + Math.round(converted).toLocaleString('ja-JP');
        }
        return sym + converted.toLocaleString(loc, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    };
  </script>
</head>
<body>

<?php if (!empty($_SESSION['flash_notice'])): ?>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      if (typeof window.showToast === 'function') {
        window.showToast(<?php echo json_encode($_SESSION['flash_notice']); ?>);
      }
    });
  </script>
  <?php unset($_SESSION['flash_notice']); ?>
<?php endif; ?>

<!-- Multi-Announcement Discount Ribbon (At Top of All Pages, Admin-controlled) -->
<?php
$dsRibbonSlides = [];
$dsRibbonBg = '#E6EEF4';
try {
    if (class_exists('Database')) {
        $hDb = Database::getConnection();
        if ($hDb) {
            $dsRibbonSlides = $hDb->query("SELECT message, coupon_code, bg_color FROM announcement_ribbons WHERE status = 'active' ORDER BY sort_order ASC, created_at ASC LIMIT 10")->fetchAll();
            if (!empty($dsRibbonSlides[0]['bg_color']) && preg_match('/^#[0-9a-fA-F]{6}$/', $dsRibbonSlides[0]['bg_color'])) {
                $dsRibbonBg = $dsRibbonSlides[0]['bg_color'];
            }
        }
    }
} catch (\Throwable $e) {}
if (empty($dsRibbonSlides)) {
    $dsRibbonSlides = [
        ['message' => 'Get 10% off on your first order', 'coupon_code' => 'WELCOME10'],
        ['message' => 'Get 30% off on orders above ₹999', 'coupon_code' => 'DREAM30'],
        ['message' => 'Flat ₹100 off on luxury cotton bedsheets', 'coupon_code' => 'FLAT100'],
        ['message' => 'Free Doorstep Delivery in Faridabad on orders above ₹999.', 'coupon_code' => ''],
    ];
}
?>
<div class="ds-announcement-bar" id="dsAnnouncementBar" aria-label="Promotional Offers" style="background-color: <?php echo htmlspecialchars($dsRibbonBg, ENT_QUOTES, 'UTF-8'); ?>;">
  <div class="ds-announcement-slider" id="dsAnnouncementSlider">
    <?php foreach ($dsRibbonSlides as $sl): ?>
      <div class="ds-announcement-slide">
        <span class="ds-announcement-text">
          <?php echo htmlspecialchars($sl['message'], ENT_QUOTES, 'UTF-8'); ?>
          <?php if (!empty($sl['coupon_code'])): ?>
            &ndash; Use code <strong><?php echo htmlspecialchars(strtoupper($sl['coupon_code']), ENT_QUOTES, 'UTF-8'); ?></strong>.
          <?php endif; ?>
        </span>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<script>
  (function() {
    const slider = document.getElementById('dsAnnouncementSlider');
    if (!slider) return;
    const total = slider.children.length;
    let idx = 0;
    setInterval(function() {
      idx = (idx + 1) % total;
      slider.style.transform = 'translateX(-' + (idx * 100) + '%)';
    }, 3800);
  })();
</script>

<!-- Hover Dim & Blur Backdrop for Mega-Menu -->
<div id="navBlurBackdrop" class="nav-blur-backdrop" aria-hidden="true"></div>

<!-- Sticky Header matching Reference Screenshot -->
<header class="site-header">
  <div class="container header-inner">
    <!-- Left: Logo -->
    <a href="/" class="site-logo">
      <span class="logo-badge">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
          <path d="M5 13.5C5 11.5 7 10 12 10C17 10 19 11.5 19 13.5V17C19 18 18.2 18.8 17.2 18.8H6.8C5.8 18.8 5 18 5 17V13.5Z" />
          <path d="M7.5 10V7.8C7.5 6.8 8.3 6 9.3 6H14.7C15.7 6 16.5 6.8 16.5 7.8V10" stroke="#E5D3B3" />
          <path d="M5 14.2C8 13.3 16 13.3 19 14.2" />
        </svg>
      </span>
      <span class="logo-text">DreamSheets</span>
    </a>

    <!-- Center: Navigation Menu (Layers-Style Mega-Menu) -->
    <nav class="nav-menu" aria-label="Primary Navigation">
      <a href="/" class="nav-link <?php echo $isHome ? 'active' : ''; ?>" data-i18n="nav_home"><?php echo t('nav_home', 'Home'); ?></a>

      <!-- Bedsheets Mega-Menu -->
      <div class="nav-item-dropdown">
        <a href="/collections/double-bed" class="nav-link nav-dropdown-trigger <?php echo in_array($currentHandle, ['double-bed', 'single-bedsheet', 'kids-bedsheet', 'dewan-set', 'sheet-sets', 'bedsheets'], true) ? 'active' : ''; ?>">
          <span>Bedsheets</span>
          <svg class="dropdown-caret" width="8" height="8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
        </a>
        <div class="nav-dropdown-menu nav-mega-menu">
          <div class="container nav-mega-grid">
            <div class="nav-mega-col">
              <div class="nav-mega-heading">SHOP BY CATEGORY &rsaquo;</div>
              <a href="/collections/double-bed" class="nav-mega-link">Double Bed</a>
              <a href="/collections/single-bedsheet" class="nav-mega-link">Single Bedsheet</a>
              <a href="/collections/kids-bedsheet" class="nav-mega-link">Kids Bedsheet <span class="nav-mega-pill">Cute Prints</span></a>
              <a href="/collections/dewan-set" class="nav-mega-link">Dewan Set</a>
              <a href="/collections/all" class="nav-mega-link" style="font-weight:600;color:var(--forest-green);">View All Products &rarr;</a>
            </div>
            <div class="nav-mega-col">
              <div class="nav-mega-heading">SHOP BY TYPE &rsaquo;</div>
              <a href="/collections/double-bed?type%5B%5D=Flat" class="nav-mega-link">Flat Bedsheets</a>
              <a href="/collections/double-bed?type%5B%5D=Fitted" class="nav-mega-link">Fitted Bedsheets</a>
              <a href="/collections/double-bed?type%5B%5D=Elasticated" class="nav-mega-link">Elasticated Sheets</a>
              <a href="/collections/kids-bedsheet?type%5B%5D=Fitted" class="nav-mega-link">Kids Fitted Sheets</a>
            </div>
            <div class="nav-mega-col">
              <div class="nav-mega-heading">SHOP BY FABRIC &rsaquo;</div>
              <a href="/collections/double-bed?fabric%5B%5D=100%25+Cotton" class="nav-mega-link">100% Cotton</a>
              <a href="/collections/double-bed?fabric%5B%5D=Combed+Cotton" class="nav-mega-link">Combed Cotton</a>
              <a href="/collections/single-bedsheet?fabric%5B%5D=Glaze+Cotton" class="nav-mega-link">Glaze Cotton</a>
              <a href="/collections/double-bed?fabric%5B%5D=Egyptian+Cotton" class="nav-mega-link">Egyptian Cotton</a>
            </div>
            <div class="nav-mega-col">
              <div class="nav-mega-heading">SHOP BY SIZE &rsaquo;</div>
              <a href="/collections/double-bed?size%5B%5D=Double" class="nav-mega-link">Double Bed Set</a>
              <a href="/collections/double-bed?size%5B%5D=Queen" class="nav-mega-link">Queen Bed Set</a>
              <a href="/collections/double-bed?size%5B%5D=King" class="nav-mega-link">King Bed Set</a>
              <a href="/collections/single-bedsheet?size%5B%5D=Single" class="nav-mega-link">Single Bed Set</a>
            </div>
          </div>
        </div>
      </div>

      <!-- Top of Bed Mega-Menu -->
      <div class="nav-item-dropdown">
        <a href="/collections/top-of-bed" class="nav-link nav-dropdown-trigger <?php echo in_array($currentHandle, ['top-of-bed', 'comforter', 'dohar-blanket', 'quilts-razai', 'top-sheet'], true) ? 'active' : ''; ?>">
          <span>Top of Bed</span>
          <svg class="dropdown-caret" width="8" height="8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
        </a>
        <div class="nav-dropdown-menu nav-mega-menu">
          <div class="container nav-mega-grid">
            <div class="nav-mega-col">
              <div class="nav-mega-heading">SHOP BY CATEGORY &rsaquo;</div>
              <a href="/collections/dohar-blanket" class="nav-mega-link">Dohar / Blanket</a>
              <a href="/collections/comforter" class="nav-mega-link">Comforter <span class="nav-mega-pill">All-Season</span></a>
              <a href="/collections/quilts-razai" class="nav-mega-link">Quilts / Razai</a>
              <a href="/collections/top-sheet" class="nav-mega-link">Top Sheet</a>
            </div>
            <div class="nav-mega-col">
              <div class="nav-mega-heading">SHOP BY TYPE &rsaquo;</div>
              <a href="/collections/dohar-blanket?type%5B%5D=Cotton+Dohar" class="nav-mega-link">Cotton Dohar</a>
              <a href="/collections/dohar-blanket?type%5B%5D=Polyester+Dohar" class="nav-mega-link">Polyester Dohar</a>
              <a href="/collections/dohar-blanket?type%5B%5D=AC+Blanket" class="nav-mega-link">AC Blanket</a>
              <a href="/collections/quilts-razai?type%5B%5D=Jaipuri+Razai" class="nav-mega-link">Jaipuri Razai</a>
            </div>
            <div class="nav-mega-col">
              <div class="nav-mega-heading">SHOP BY SIZE &rsaquo;</div>
              <a href="/collections/top-of-bed?size%5B%5D=Single" class="nav-mega-link">Single Bed</a>
              <a href="/collections/top-of-bed?size%5B%5D=Double" class="nav-mega-link">Double Bed</a>
            </div>
            <div class="nav-mega-col">
              <div class="nav-mega-heading">SHOP BY FABRIC &rsaquo;</div>
              <a href="/collections/top-of-bed?fabric%5B%5D=100%25+Cotton" class="nav-mega-link">100% Cotton</a>
              <a href="/collections/top-of-bed?fabric%5B%5D=Cotton" class="nav-mega-link">Pure Cotton</a>
              <a href="/collections/top-of-bed?fabric%5B%5D=Microfibre" class="nav-mega-link">Soft Microfibre</a>
            </div>
          </div>
        </div>
      </div>

      <!-- Cushions & Pillows Mega-Menu -->
      <div class="nav-item-dropdown">
        <a href="/collections/cushion-pillow-cover" class="nav-link nav-dropdown-trigger <?php echo in_array($currentHandle, ['cushion-pillow-cover', 'cushion-pillow', 'pillowcases', 'pillows'], true) ? 'active' : ''; ?>">
          <span>Cushions &amp; Pillows</span>
          <svg class="dropdown-caret" width="8" height="8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
        </a>
        <div class="nav-dropdown-menu nav-mega-menu">
          <div class="container nav-mega-grid">
            <div class="nav-mega-col">
              <div class="nav-mega-heading">SHOP BY CATEGORY &rsaquo;</div>
              <a href="/collections/cushion-pillow-cover" class="nav-mega-link">Cushion &amp; Pillow Cover</a>
              <a href="/collections/cushion-pillow" class="nav-mega-link">Cushion &amp; Pillow (Fillers)</a>
            </div>
            <div class="nav-mega-col">
              <div class="nav-mega-heading">CLOSURE &amp; FILL TYPE &rsaquo;</div>
              <a href="/collections/cushion-pillow-cover?type%5B%5D=Button" class="nav-mega-link">Button Closure</a>
              <a href="/collections/cushion-pillow-cover?type%5B%5D=Flaps" class="nav-mega-link">Overlap Flaps</a>
              <a href="/collections/cushion-pillow-cover?type%5B%5D=Chained" class="nav-mega-link">Concealed Zip / Chained</a>
              <a href="/collections/cushion-pillow-cover?type%5B%5D=Velcro" class="nav-mega-link">Velcro Closure</a>
              <a href="/collections/cushion-pillow?type%5B%5D=Compressed" class="nav-mega-link">Compressed Pillows</a>
              <a href="/collections/cushion-pillow?type%5B%5D=Expanded" class="nav-mega-link">Expanded Cushion Fillers</a>
            </div>
            <div class="nav-mega-col">
              <div class="nav-mega-heading">OCCASION &amp; SIZE &rsaquo;</div>
              <a href="/collections/cushion-pillow-cover?occasion%5B%5D=Festive" class="nav-mega-link">Festive &amp; Party Collection</a>
              <a href="/collections/cushion-pillow-cover?size%5B%5D=Small" class="nav-mega-link">Small Covers &amp; Pillows</a>
              <a href="/collections/cushion-pillow-cover?size%5B%5D=Medium" class="nav-mega-link">Medium Covers &amp; Pillows</a>
              <a href="/collections/cushion-pillow-cover?size%5B%5D=Large" class="nav-mega-link">Large Covers &amp; Pillows</a>
            </div>
          </div>
        </div>
      </div>

      <!-- Bath & Home Mega-Menu -->
      <div class="nav-item-dropdown">
        <a href="/collections/towels-napkins" class="nav-link nav-dropdown-trigger <?php echo in_array($currentHandle, ['towels-napkins', 'doormats', 'curtains', 'bath-home'], true) ? 'active' : ''; ?>">
          <span>Bath &amp; Home</span>
          <svg class="dropdown-caret" width="8" height="8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
        </a>
        <div class="nav-dropdown-menu nav-mega-menu">
          <div class="container nav-mega-grid">
            <div class="nav-mega-col">
              <div class="nav-mega-heading">SHOP BY CATEGORY &rsaquo;</div>
              <a href="/collections/towels-napkins" class="nav-mega-link">Towels &amp; Napkins</a>
              <a href="/collections/doormats" class="nav-mega-link">Doormats</a>
              <a href="/collections/curtains" class="nav-mega-link">Curtains</a>
            </div>
            <div class="nav-mega-col">
              <div class="nav-mega-heading">TOWELS &amp; COMBO SETS &rsaquo;</div>
              <a href="/collections/towels-napkins?type%5B%5D=Hand" class="nav-mega-link">Hand Towels &amp; Napkins</a>
              <a href="/collections/towels-napkins?type%5B%5D=Bathing" class="nav-mega-link">Plush Bath Towels</a>
              <a href="/collections/towels-napkins?type%5B%5D=Set+%2F+Combo+(Small+%2B+Big)" class="nav-mega-link">Family Towel Combo Sets</a>
            </div>
            <div class="nav-mega-col">
              <div class="nav-mega-heading">DOORMATS &amp; CURTAINS &rsaquo;</div>
              <a href="/collections/doormats?type%5B%5D=Anti-Slip" class="nav-mega-link">Anti-Slip Doormats</a>
              <a href="/collections/curtains?size%5B%5D=5+ft+(Window)" class="nav-mega-link">5 ft Window Curtains</a>
              <a href="/collections/curtains?size%5B%5D=7+ft+(Door)" class="nav-mega-link">7 ft Door Curtains</a>
            </div>
          </div>
        </div>
      </div>

      <a href="/about" class="nav-link <?php echo ($currentUri === '/about' || $currentPage === 'about.php') ? 'active' : ''; ?>" data-i18n="nav_about"><?php echo t('nav_about', 'About Us'); ?></a>
      <a href="/blogs" class="nav-link <?php echo ($currentUri === '/blogs' || $currentPage === 'blogs.php') ? 'active' : ''; ?>" data-i18n="nav_blogs"><?php echo t('nav_blogs', 'Blogs'); ?></a>
    </nav>

    <!-- Right: Action Icons (Selectors, Search, Wishlist, Account, Cart) -->
    <div class="header-actions">
      <!-- Language Selector -->
      <div class="locale-selectors-group">
        <?php include __DIR__ . '/language-selector.php'; ?>
      </div>

      <!-- 1. Search -->
      <a href="/search" class="action-btn" aria-label="Search bedsheets">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="11" cy="11" r="8"></circle>
          <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
        </svg>
      </a>

      <!-- 2. Wishlist -->
      <a href="/wishlist" class="action-btn" aria-label="Saved Favourites">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
          <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
        </svg>
        <span id="headerWishlistCount" class="badge-count badge-wishlist" style="display: none;">0</span>
      </a>

      <!-- 3. Minimalist User Profile Icon (With Dropdown Menu) -->
      <?php include __DIR__ . '/login-dropdown.php'; ?>

      <!-- 4. Shopping Cart -->
      <button type="button" id="cartToggle" class="action-btn" aria-label="Open Shopping Bag">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
          <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
          <line x1="3" y1="6" x2="21" y2="6"></line>
          <path d="M16 10a4 4 0 0 1-8 0"></path>
        </svg>
        <span id="headerCartCount" class="badge-count" style="<?php echo $cartCount > 0 ? '' : 'display: none;'; ?>">
          <?php echo $cartCount; ?>
        </span>
      </button>

      <!-- Mobile Hamburger -->
      <button type="button" id="mobileToggle" class="action-btn mobile-toggle" aria-label="Open Navigation">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <line x1="3" y1="12" x2="21" y2="12"></line>
          <line x1="3" y1="6" x2="21" y2="6"></line>
          <line x1="3" y1="18" x2="21" y2="18"></line>
        </svg>
      </button>
    </div>
  </div>
</header>

<!-- Mobile Navigation Drawer -->
<div id="mobileMenu" class="cart-drawer-overlay">
  <div class="cart-drawer">
    <div class="cart-header">
      <a href="/" class="site-logo">
        <span class="logo-badge">DS</span>
        <span class="logo-text">DreamSheets</span>
      </a>
      <button type="button" id="closeMobileMenu" class="close-btn" aria-label="Close menu">&times;</button>
    </div>
    <div class="cart-body" style="padding: 1.5rem;">
      <nav style="display: flex; flex-direction: column; gap: 0.85rem;">
        <a href="/" style="font-size: 1rem; font-weight: 500;"><?php echo t('nav_home', 'Home'); ?></a>
        <a href="/collections/all" style="font-size: 1rem; font-weight: 500;"><?php echo t('nav_shop', 'Shop All'); ?></a>
        <hr style="border: 0; border-top: 1px solid var(--border-color); margin: 0.25rem 0;">
        <span style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.08em; color: var(--text-muted); font-weight: 600;">Categories</span>
        <a href="/collections/double-bed" style="font-size: 0.95rem; font-weight: 500;">Double Bed</a>
        <a href="/collections/single-bedsheet" style="font-size: 0.95rem; font-weight: 500;">Single Bedsheet</a>
        <a href="/collections/kids-bedsheet" style="font-size: 0.95rem; font-weight: 500;">Kids Bedsheet</a>
        <a href="/collections/dewan-set" style="font-size: 0.95rem; font-weight: 500;">Dewan Set</a>
        <a href="/collections/dohar-blanket" style="font-size: 0.95rem; font-weight: 500;">Dohar / Blanket</a>
        <a href="/collections/comforter" style="font-size: 0.95rem; font-weight: 500;">Comforter</a>
        <a href="/collections/quilts-razai" style="font-size: 0.95rem; font-weight: 500;">Quilts / Razai</a>
        <a href="/collections/top-sheet" style="font-size: 0.95rem; font-weight: 500;">Top Sheet</a>
        <a href="/collections/cushion-pillow-cover" style="font-size: 0.95rem; font-weight: 500;">Cushion &amp; Pillow Cover</a>
        <a href="/collections/cushion-pillow" style="font-size: 0.95rem; font-weight: 500;">Cushion &amp; Pillow</a>
        <a href="/collections/towels-napkins" style="font-size: 0.95rem; font-weight: 500;">Towels &amp; Napkins</a>
        <a href="/collections/doormats" style="font-size: 0.95rem; font-weight: 500;">Doormats</a>
        <a href="/collections/curtains" style="font-size: 0.95rem; font-weight: 500;">Curtains</a>
        <hr style="border: 0; border-top: 1px solid var(--border-color); margin: 0.25rem 0;">
        <a href="/about" style="font-size: 0.95rem; font-weight: 500;"><?php echo t('nav_about', 'About Us'); ?></a>
        <a href="/blogs" style="font-size: 0.95rem; font-weight: 500;"><?php echo t('nav_blogs', 'Blogs'); ?></a>
        <hr style="border: 0; border-top: 1px solid var(--border-color); margin: 0.25rem 0;">
        <a href="/account.php" style="font-size: 0.9rem; font-weight: 500; color: var(--forest-green);"><?php echo t('nav_account', 'Customer Account'); ?></a>
      </nav>
    </div>
  </div>
</div>

<!-- Slide-over Shopping Cart Drawer -->
<div id="cartDrawerOverlay" class="cart-drawer-overlay">
  <div class="cart-drawer">
    <div class="cart-header">
      <h3>Your Bag</h3>
      <button type="button" id="closeCartDrawer" class="close-btn">&times;</button>
    </div>
    <div id="cartDrawerItems" class="cart-body">
      <!-- Dynamic cart items via app.js -->
    </div>
    <div class="cart-footer" id="cartDrawerFooter">
      <div id="cartDrawerPriceDetails" class="drawer-price-details" style="display: none;">
        <div class="drawer-price-header">PRICE DETAILS</div>
        <div class="drawer-price-row">
          <span>Price (<span id="drawerPriceCount">0 items</span>)</span>
          <span id="drawerOriginalPrice" class="drawer-price-val">₹0</span>
        </div>
        <div class="drawer-price-row">
          <span>Discount</span>
          <span id="drawerDiscount" class="drawer-price-val discount-text">- ₹0</span>
        </div>
        <div class="drawer-price-row" id="drawerCouponRow" style="display: none;">
          <span>Coupons for you</span>
          <span id="drawerCoupon" class="drawer-price-val discount-text">- ₹0</span>
        </div>
        <div class="drawer-price-row">
          <span>Platform Fee</span>
          <span id="drawerPlatformFee" class="drawer-price-val">₹10</span>
        </div>
        <div class="drawer-price-row">
          <span>Delivery Charges</span>
          <span id="drawerDelivery" class="drawer-price-val">FREE</span>
        </div>
        <div class="drawer-price-divider"></div>
        <div class="drawer-price-row total-row">
          <div>
            <span class="drawer-total-label">Total Amount</span>
            <div style="font-size: 0.72rem; color: #878787;">(Inclusive of all taxes &amp; GST)</div>
          </div>
          <span id="cartDrawerSubtotal" class="drawer-total-val" style="color: var(--forest-green); font-weight: 700; font-size: 1.25rem;">₹0</span>
        </div>
        <div id="drawerSavingsAlert" class="drawer-savings-box" style="display: none;">
          <span class="savings-badge-icon">%</span>
          <span id="drawerSavingsText">You'll save ₹0 on this order!</span>
        </div>
      </div>

      <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-top: 1rem;">
        <a href="/checkout" id="cartDrawerCheckoutBtn" class="btn-checkout" style="text-align: center; text-decoration: none;">
          Proceed to Checkout &rarr;
        </a>
        <a href="/cart" class="btn-view-full-cart" style="text-align: center; text-decoration: none; padding: 0.6rem; font-size: 0.82rem; font-weight: 600; color: var(--forest-green); border: 1px solid var(--forest-green); border-radius: 999px; background: #ffffff;">
          View Full Cart Page &rarr;
        </a>
        <a href="/" onclick="if(window.closeCartDrawer){window.closeCartDrawer();}" class="btn-drawer-return-storefront" style="text-align: center; text-decoration: none; padding: 0.5rem; font-size: 0.78rem; font-weight: 600; color: var(--text-muted); background: transparent;">
          &larr; Continue Shopping / Back to DreamSheets Storefront
        </a>
      </div>
    </div>
  </div>
</div>
