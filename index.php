<?php
/**
 * DreamSheets - Homepage (PHP Edition)
 */

$pageTitle = "Your Ultimate Bedding Destination";
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/lib/ShopifyStorefront.php';
require_once __DIR__ . '/lib/DemoData.php';
require_once __DIR__ . '/lib/Catalog.php';
require_once __DIR__ . '/includes/header.php';

// Fetch from Shopify if configured, else use DemoData
$categories = DemoData::getCategories();
$bestselling = [];
$topOfBed = [];
$pillowcases = [];
$towelsHome = [];
$kidsBedding = [];

if (isShopifyConfigured()) {
    try {
        $liveCols = ShopifyStorefront::fetchCollections(10);
        if (!empty($liveCols)) {
            // Map Shopify collections to category cards
            foreach ($categories as &$c) {
                foreach ($liveCols as $lc) {
                    if ($lc['handle'] === $c['handle'] || ($c['handle'] === 'pillows' && $lc['handle'] === 'pillowcases')) {
                        $c['name'] = $lc['title'];
                        $c['productCount'] = $lc['productsCount'] ?? $c['productCount'];
                        if (!empty($lc['image']['url'])) {
                            $c['image'] = $lc['image']['url'];
                        }
                    }
                }
            }
        }
        // Fetch products by exact collections for homepage sections
        $sheetCol = ShopifyStorefront::fetchCollectionByHandle('sheet-sets', 12);
        if (!empty($sheetCol['products']['nodes'])) {
            $bestselling = $sheetCol['products']['nodes'];
        } else {
            $liveProds = ShopifyStorefront::fetchProducts(20);
            if (!empty($liveProds)) {
                $bestselling = $liveProds;
            }
        }
        $pillowCol = ShopifyStorefront::fetchCollectionByHandle('pillowcases', 12);
        if (!empty($pillowCol['products']['nodes'])) {
            $pillowcases = $pillowCol['products']['nodes'];
        }
        $duvetCol = ShopifyStorefront::fetchCollectionByHandle('top-of-bed', 12);
        if (!empty($duvetCol['products']['nodes'])) {
            $topOfBed = $duvetCol['products']['nodes'];
        }
        $kidsCol = ShopifyStorefront::fetchCollectionByHandle('kids-bedsheet', 12);
        if (!empty($kidsCol['products']['nodes'])) {
            $kidsBedding = $kidsCol['products']['nodes'];
        }
    } catch (\Throwable $e) {
        error_log("[DreamSheets] Homepage Shopify error: " . $e->getMessage());
    }
} else {
    $bestselling = Catalog::filterCollection('double-bed', ['show' => 4])['products'] ?: DemoData::getBestsellingBedsheets();
    $topOfBed = Catalog::filterCollection('top-of-bed', ['show' => 4])['products'];
    $pillowcases = Catalog::filterCollection('cushion-pillow-cover', ['show' => 4])['products'] ?: DemoData::getPillowcases();
    $towelsHome = Catalog::filterCollection('bath-home', ['show' => 4])['products'];
    $kidsBedding = Catalog::filterCollection('kids-bedsheet', ['show' => 4])['products'] ?: DemoData::getKidsBedding();
}

// Helper to render product card
function renderProductCard($product) {
    $rawTitle = $product['rawTitle'] ?? $product['title'];
    $title = htmlspecialchars(function_exists('t_product_title') ? t_product_title($rawTitle) : $rawTitle);
    $handle = htmlspecialchars($product['handle']);
    $image = htmlspecialchars($product['featuredImage']['url'] ?? '/public/images/cat-bedsheet-sets.jpg');
    $rawFabric = $product['rawFabric'] ?? $product['fabric'] ?? $product['productType'] ?? 'Fine Bedding';
    $fabric = htmlspecialchars(function_exists('t_fabric') ? t_fabric($rawFabric) : $rawFabric);
    $price = $product['priceRange']['minVariantPrice']['amount'] ?? '999';
    $comparePrice = $product['compareAtPriceRange']['minVariantPrice']['amount'] ?? null;
    $discount = calculateDiscountPercentage($price, $comparePrice);
    
    $variants = $product['variants']['nodes'] ?? [];
    $defaultVariant = $variants[0] ?? null;
    $variantId = $defaultVariant['id'] ?? $product['id'];
    $isAvailable = !empty($defaultVariant['availableForSale']) || !empty($product['availableForSale']);
    ?>
    <div class="product-card">
      <div class="product-image-box">
        <a href="/products/<?php echo $handle; ?>">
          <img src="<?php echo $image; ?>" alt="<?php echo $title; ?>" loading="lazy">
        </a>
        <?php if ($discount && $discount > 0): ?>
          <span class="badge-discount"><?php echo sprintf(t('off_text', '%d%% OFF'), $discount); ?></span>
        <?php endif; ?>
        <span class="badge-stock <?php echo $isAvailable ? '' : 'out-of-stock'; ?>" style="<?php echo !$isAvailable ? 'background:#FEF2F2;color:#991B1B;border-color:#FCA5A5;' : ''; ?>">
          <?php echo $isAvailable ? t('badge_in_stock', 'In Stock') : 'Out of Stock'; ?>
        </span>
        <button type="button" class="wishlist-btn" data-product-id="<?php echo $product['id']; ?>" aria-label="Add to wishlist">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
          </svg>
        </button>
      </div>

      <div class="product-details">
        <div class="product-meta">
          <span><?php echo $fabric; ?></span>
          <span><?php echo count($variants); ?> <?php echo t('badge_options', 'OPTIONS'); ?></span>
        </div>
        <a href="/products/<?php echo $handle; ?>" class="product-title"><?php echo $title; ?></a>
        
        <div class="product-prices">
          <span class="price-current"><?php echo formatPrice($price); ?></span>
          <?php if ($comparePrice && $comparePrice > $price): ?>
            <span class="price-original"><?php echo formatPrice($comparePrice); ?></span>
          <?php endif; ?>
        </div>

        <!-- Variant Options (Size) -->
        <?php if (!empty($variants)): ?>
          <div class="variant-selector">
            <?php foreach ($variants as $idx => $v): 
              $vPrice = $v['price']['amount'] ?? $price;
              $vComp = $v['compareAtPrice']['amount'] ?? '';
              $vAvail = !empty($v['availableForSale']);
              $vTitle = $v['title'] !== 'Default Title' ? $v['title'] : 'Standard';
            ?>
              <button type="button" 
                      class="variant-pill <?php echo $idx === 0 ? 'active' : ''; ?>"
                      data-variant-id="<?php echo htmlspecialchars($v['id']); ?>"
                      data-price="<?php echo htmlspecialchars($vPrice); ?>"
                      data-compare-price="<?php echo htmlspecialchars($vComp); ?>"
                      data-available="<?php echo $vAvail ? '1' : '0'; ?>"
                      title="<?php echo htmlspecialchars($vTitle . ($vAvail ? '' : ' - Sold Out')); ?>">
                <?php echo htmlspecialchars($vTitle); ?>
              </button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <button type="button" 
                class="btn-add-cart" 
                <?php echo !$isAvailable ? 'disabled' : ''; ?>
                data-variant-id="<?php echo htmlspecialchars($variantId); ?>"
                data-title="<?php echo $title; ?>"
                data-price="<?php echo htmlspecialchars($price); ?>"
                data-compare-price="<?php echo htmlspecialchars($comparePrice ?? ''); ?>"
                data-image="<?php echo $image; ?>"
                data-handle="<?php echo $handle; ?>"
                data-product-id="<?php echo htmlspecialchars($product['id']); ?>">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
            <line x1="3" y1="6" x2="21" y2="6"></line>
            <path d="M16 10a4 4 0 0 1-8 0"></path>
          </svg>
          <span><?php echo $isAvailable ? t('btn_add_to_bag', 'Add to Cart') : 'Out of Stock'; ?></span>
        </button>
      </div>
    </div>
    <?php
}
?>

<!-- 1. Interactive 4-Slide Category Hero Carousel -->
<?php
$heroSlides = [
    [
        'eyebrow' => 'COLLECTION 01 / 04',
        'title' => "Bedsheets &amp;<br>Dewan Sets",
        'desc' => 'Breathable 100% Cotton, Glaze Cotton, Woolen &amp; Synthetic sheets across Flat, Fitted &amp; Elasticated styles.',
        'bg' => '/public/images/hero-bedroom.jpg',
        'cta_label' => 'Shop Bedsheets',
        'cta_href' => '/collections/double-bed',
        'subcats' => [
            ['name' => 'Double Bed', 'href' => '/collections/double-bed', 'img' => '/public/images/cat-bedsheet-sets.jpg'],
            ['name' => 'Single Bedsheet', 'href' => '/collections/single-bedsheet', 'img' => '/public/images/promo-luxury-sheets.jpg'],
            ['name' => 'Kids Bedsheet', 'href' => '/collections/kids-bedsheet', 'img' => '/public/images/cat-kids.jpg'],
            ['name' => 'Dewan Set', 'href' => '/collections/dewan-set', 'img' => '/public/images/cat-dewan-set.jpg'],
        ],
    ],
    [
        'eyebrow' => 'COLLECTION 02 / 04',
        'title' => "Top of Bed<br>Essentials",
        'desc' => 'Reversible Cotton &amp; Polyester Dohars, AC Blankets, Jaipuri Quilts / Razai, Comforters &amp; Layered Top Sheets.',
        'bg' => '/public/images/cat-dohar.jpg',
        'cta_label' => 'Shop Top of Bed',
        'cta_href' => '/collections/top-of-bed',
        'subcats' => [
            ['name' => 'Dohar / Blanket', 'href' => '/collections/dohar-blanket', 'img' => '/public/images/cat-dohar.jpg'],
            ['name' => 'Comforter', 'href' => '/collections/comforter', 'img' => '/public/images/cat-duvet.jpg'],
            ['name' => 'Quilts / Razai', 'href' => '/collections/quilts-razai', 'img' => '/public/images/cat-razai.jpg'],
            ['name' => 'Top Sheet', 'href' => '/collections/top-sheet', 'img' => '/public/images/promo-linen-sheets.jpg'],
        ],
    ],
    [
        'eyebrow' => 'COLLECTION 03 / 04',
        'title' => "Cushions &amp;<br>Pillow Covers",
        'desc' => 'Tailored Button, Overlap Flaps, Chained &amp; Velcro covers plus Compressed &amp; Expanded pillow fillers.',
        'bg' => '/public/images/cat-pillow.jpg',
        'cta_label' => 'Shop Cushions &amp; Pillows',
        'cta_href' => '/collections/cushion-pillow-cover',
        'subcats' => [
            ['name' => 'Cushion &amp; Pillow Cover', 'href' => '/collections/cushion-pillow-cover', 'img' => '/public/images/cat-pillow-covers.jpg'],
            ['name' => 'Cushion &amp; Pillow', 'href' => '/collections/cushion-pillow', 'img' => '/public/images/cat-pillow.jpg'],
        ],
    ],
    [
        'eyebrow' => 'COLLECTION 04 / 04',
        'title' => "Bath &amp; Home<br>Living",
        'desc' => 'Combed cotton Hand &amp; Bath Towel combos, Anti-slip Geometric Doormats &amp; Natural Drape Curtains.',
        'bg' => '/public/images/cat-curtains.jpg',
        'cta_label' => 'Shop Bath &amp; Home',
        'cta_href' => '/collections/bath-home',
        'subcats' => [
            ['name' => 'Towels &amp; Napkins', 'href' => '/collections/towels-napkins', 'img' => '/public/images/cat-towels.jpg'],
            ['name' => 'Doormats', 'href' => '/collections/doormats', 'img' => '/public/images/cat-doormats.jpg'],
            ['name' => 'Curtains', 'href' => '/collections/curtains', 'img' => '/public/images/cat-curtains.jpg'],
        ],
    ],
];
?>
<section class="hero-section hero-carousel" id="heroCarousel" aria-roledescription="carousel" aria-label="Featured Collections">
  <!-- Quality Seal Badge -->
  <div class="hero-seal">
    <svg width="84" height="84" viewBox="0 0 100 100">
      <circle cx="50" cy="50" r="46" fill="#1B3B2B" />
      <circle cx="50" cy="50" r="42" fill="none" stroke="#B8955A" stroke-width="1.2" stroke-dasharray="3 3" />
      <defs>
        <path id="sealPath" d="M 50, 50 m -31, 0 a 31,31 0 1,1 62,0 a 31,31 0 1,1 -62,0" />
      </defs>
      <text fill="#FAF8F4" font-size="7.4" font-weight="600" letter-spacing="2.1">
        <textPath href="#sealPath" startOffset="0%">DREAMSHEETS • PREMIUM QUALITY •</textPath>
      </text>
      <circle cx="50" cy="50" r="19" fill="#B8955A" />
      <circle cx="50" cy="50" r="14" fill="#D5B376" />
      <circle cx="50" cy="50" r="6" fill="#FAF8F4" opacity="0.5" />
    </svg>
  </div>

  <!-- Left / Right Slider Arrow Controls -->
  <button type="button" class="hero-arrow hero-arrow-prev" id="heroPrevBtn" aria-label="Previous slide">&lsaquo;</button>
  <button type="button" class="hero-arrow hero-arrow-next" id="heroNextBtn" aria-label="Next slide">&rsaquo;</button>

  <div class="hero-slides-track" id="heroSlidesTrack">
    <?php foreach ($heroSlides as $sIdx => $slide): ?>
      <div class="hero-slide" data-slide-index="<?php echo $sIdx; ?>">
        <img src="<?php echo htmlspecialchars($slide['bg']); ?>" alt="<?php echo strip_tags($slide['title']); ?>" class="hero-bg-img">
        <div class="hero-gradient-overlay"></div>

        <div class="container hero-slide-container">
          <div class="hero-content">
            <span class="hero-slide-eyebrow"><?php echo $slide['eyebrow']; ?></span>
            <h<?php echo $sIdx === 0 ? '1' : '2'; ?> class="hero-title"><?php echo $slide['title']; ?></h<?php echo $sIdx === 0 ? '1' : '2'; ?>>
            <p class="hero-desc"><?php echo $slide['desc']; ?></p>

            <!-- Mini Photo Cards showcasing Sub-Categories on the Slide -->
            <div class="hero-subcat-grid">
              <?php foreach ($slide['subcats'] as $sc): ?>
                <a href="<?php echo htmlspecialchars($sc['href']); ?>" class="hero-subcat-card">
                  <img src="<?php echo htmlspecialchars($sc['img']); ?>" alt="<?php echo strip_tags($sc['name']); ?>" width="44" height="44">
                  <span><?php echo $sc['name']; ?></span>
                </a>
              <?php endforeach; ?>
            </div>

            <div class="hero-ctas">
              <a href="<?php echo htmlspecialchars($slide['cta_href']); ?>" class="btn-primary"><?php echo $slide['cta_label']; ?> &rarr;</a>
              <a href="/collections/all" class="btn-secondary">Explore All 12 Categories</a>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Bottom 4 Pagination Dots -->
  <div class="hero-dots" id="heroDots" role="tablist" aria-label="Slide pagination">
    <?php foreach ($heroSlides as $sIdx => $slide): ?>
      <button type="button" class="hero-dot <?php echo $sIdx === 0 ? 'active' : ''; ?>" data-go-slide="<?php echo $sIdx; ?>" aria-label="Go to slide <?php echo $sIdx + 1; ?>"></button>
    <?php endforeach; ?>
  </div>
</section>

<script>
(function() {
  const carousel = document.getElementById('heroCarousel');
  const track = document.getElementById('heroSlidesTrack');
  const dotsWrap = document.getElementById('heroDots');
  if (!carousel || !track) return;

  const total = track.children.length;
  let current = 0;
  let timer = null;

  function goToSlide(idx) {
    current = (idx + total) % total;
    track.style.transform = 'translateX(-' + (current * 100) + '%)';
    if (dotsWrap) {
      dotsWrap.querySelectorAll('.hero-dot').forEach((d, i) => {
        d.classList.toggle('active', i === current);
      });
    }
  }

  function startAuto() {
    stopAuto();
    timer = setInterval(() => goToSlide(current + 1), 5200);
  }
  function stopAuto() {
    if (timer) { clearInterval(timer); timer = null; }
  }

  document.getElementById('heroPrevBtn')?.addEventListener('click', () => { goToSlide(current - 1); startAuto(); });
  document.getElementById('heroNextBtn')?.addEventListener('click', () => { goToSlide(current + 1); startAuto(); });
  dotsWrap?.addEventListener('click', (e) => {
    const dot = e.target.closest('[data-go-slide]');
    if (!dot) return;
    goToSlide(parseInt(dot.dataset.goSlide, 10) || 0);
    startAuto();
  });

  carousel.addEventListener('mouseenter', stopAuto);
  carousel.addEventListener('mouseleave', startAuto);

  let touchStartX = 0;
  carousel.addEventListener('touchstart', (e) => { touchStartX = e.changedTouches[0]?.clientX || 0; }, { passive: true });
  carousel.addEventListener('touchend', (e) => {
    const dx = (e.changedTouches[0]?.clientX || 0) - touchStartX;
    if (Math.abs(dx) > 45) {
      goToSlide(dx < 0 ? current + 1 : current - 1);
      startAuto();
    }
  }, { passive: true });

  startAuto();
})();
</script>

<!-- 2. Horizontal Category Ticker -->
<div class="category-ticker-wrapper" aria-label="Bedding Categories">
  <div class="ticker-track">
    <?php 
    // Loop twice cleanly for smooth continuous CSS marquee across all 12 categories
    $tickerCats = [
        ['/collections/double-bed', 'Double Bed'],
        ['/collections/single-bedsheet', 'Single Bedsheet'],
        ['/collections/kids-bedsheet', 'Kids Bedsheet'],
        ['/collections/dewan-set', 'Dewan Set'],
        ['/collections/dohar-blanket', 'Dohar / Blanket'],
        ['/collections/quilts-razai', 'Quilts / Razai'],
        ['/collections/top-sheet', 'Top Sheet'],
        ['/collections/cushion-pillow-cover', 'Cushion & Pillow Cover'],
        ['/collections/cushion-pillow', 'Cushion & Pillow'],
        ['/collections/towels-napkins', 'Towels & Napkins'],
        ['/collections/doormats', 'Doormats'],
        ['/collections/curtains', 'Curtains'],
    ];
    for ($i = 0; $i < 2; $i++): 
      foreach ($tickerCats as $tc): ?>
      <div class="ticker-item"><a href="<?php echo $tc[0]; ?>"><?php echo htmlspecialchars($tc[1]); ?></a><svg class="ticker-star" width="12" height="12" viewBox="0 0 24 24"><path d="M12 2L14.5 9.5L22 12L14.5 14.5L12 22L9.5 14.5L2 12L9.5 9.5L12 2Z"/></svg></div>
    <?php endforeach; endfor; ?>
  </div>
</div>

<!-- 3. Shop By Category (Matching Screenshot 2) -->
<section class="section-category">
  <div class="container">
    <div class="section-header">
      <p class="section-subtitle"><?php echo t('cat_our_collections', 'OUR COLLECTIONS'); ?></p>
      <h2 class="section-title"><?php echo t('cat_shop_by', 'Shop By'); ?> <span><?php echo t('cat_category', 'Category'); ?></span></h2>
      <p class="section-desc">
        <?php echo t('cat_subtitle', 'Discover beautiful bedding essentials designed to bring comfort, elegance and style to your bedroom.'); ?>
      </p>
    </div>

    <div class="category-grid">
      <?php foreach ($categories as $cat): ?>
        <?php $catCnt = (int)$cat['productCount']; ?>
        <a href="<?php echo htmlspecialchars($cat['href']); ?>" class="category-card">
          <div class="category-circle">
            <div class="category-circle-inner">
              <img src="<?php echo htmlspecialchars($cat['image']); ?>" alt="<?php echo htmlspecialchars($cat['name']); ?>">
            </div>
          </div>
          <h3 class="category-name"><?php echo htmlspecialchars($cat['name']); ?></h3>
          <p class="category-count"><?php echo $catCnt === 1 ? '1 Product' : sprintf(t('products_count', '%d Products'), $catCnt); ?></p>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 4. Our Bestselling Bedsheets Section -->
<section class="section-products">
  <div class="container">
    <div class="section-bar">
      <div>
        <p class="section-subtitle" style="text-align: left;"><?php echo t('sec_customer_favs', 'CUSTOMER FAVOURITES'); ?></p>
        <h2 class="section-title" style="text-align: left; font-size: 1.85rem; margin-top: 0.25rem;"><?php echo t('sec_bestsellers', 'Our Bestselling Bedsheets'); ?></h2>
      </div>
      <a href="/collections/double-bed" class="view-all-link"><?php echo t('sec_view_all', 'View All'); ?> &rarr;</a>
    </div>

    <div class="products-grid">
      <?php foreach ($bestselling as $p) { renderProductCard($p); } ?>
    </div>
  </div>
</section>

<?php if (!empty($topOfBed)): ?>
<!-- 5. Top of Bed Essentials Section -->
<section class="section-products" style="background-color: var(--bg-warm); padding: 4rem 0;">
  <div class="container">
    <div class="section-bar">
      <div>
        <p class="section-subtitle" style="text-align: left;">TOP OF BED ESSENTIALS</p>
        <h2 class="section-title" style="text-align: left; font-size: 1.85rem; margin-top: 0.25rem;">Comforters, Dohars &amp; Quilts</h2>
      </div>
      <a href="/collections/top-of-bed" class="view-all-link"><?php echo t('sec_view_all', 'View All'); ?> &rarr;</a>
    </div>

    <div class="products-grid">
      <?php foreach ($topOfBed as $p) { renderProductCard($p); } ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (!empty($pillowcases)): ?>
<!-- 6. Cushions & Pillow Covers Section -->
<section class="section-products">
  <div class="container">
    <div class="section-bar">
      <div>
        <p class="section-subtitle" style="text-align: left;"><?php echo t('sec_tailored_finish', 'TAILORED FINISH'); ?></p>
        <h2 class="section-title" style="text-align: left; font-size: 1.85rem; margin-top: 0.25rem;">Cushions &amp; Pillow Covers</h2>
      </div>
      <a href="/collections/cushion-pillow-cover" class="view-all-link"><?php echo t('sec_view_all', 'View All'); ?> &rarr;</a>
    </div>

    <div class="products-grid">
      <?php foreach ($pillowcases as $p) { renderProductCard($p); } ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (!empty($towelsHome)): ?>
<!-- 7. Towels, Doormats & Curtains Section -->
<section class="section-products" style="background-color: var(--bg-warm); padding: 4rem 0;">
  <div class="container">
    <div class="section-bar">
      <div>
        <p class="section-subtitle" style="text-align: left;">BATH &amp; HOME LIVING</p>
        <h2 class="section-title" style="text-align: left; font-size: 1.85rem; margin-top: 0.25rem;">Towels, Doormats &amp; Curtains</h2>
      </div>
      <a href="/collections/bath-home" class="view-all-link"><?php echo t('sec_view_all', 'View All'); ?> &rarr;</a>
    </div>

    <div class="products-grid">
      <?php foreach ($towelsHome as $p) { renderProductCard($p); } ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (!empty($kidsBedding)): ?>
<!-- 8. Kids Bedsheets Section -->
<section class="section-products">
  <div class="container">
    <div class="section-bar">
      <div>
        <p class="section-subtitle" style="text-align: left;"><?php echo t('sec_organic_cotton', 'GENTLE ORGANIC COTTON'); ?></p>
        <h2 class="section-title" style="text-align: left; font-size: 1.85rem; margin-top: 0.25rem;">Kids Bedsheets</h2>
      </div>
      <a href="/collections/kids-bedsheet" class="view-all-link"><?php echo t('sec_view_all', 'View All'); ?> &rarr;</a>
    </div>

    <div class="products-grid">
      <?php foreach ($kidsBedding as $p) { renderProductCard($p); } ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- 9. Promotional Banners -->
<section class="section-promos">
  <div class="container">
    <div class="promos-grid">
      <div class="promo-card">
        <img src="/public/images/promo-luxury-sheets.jpg" alt="Double & Single Bedsheets">
        <div class="promo-overlay"></div>
        <div class="promo-content">
          <span class="promo-badge"><?php echo t('promo_1_badge', PROMO_1_DISCOUNT); ?></span>
          <h3 class="promo-heading">Double &amp; Single Bedsheets</h3>
          <p class="promo-text">Soft 100% Cotton, Glaze Cotton, Woolen &amp; Synthetic sheets in Flat &amp; Fitted styles.</p>
          <a href="/collections/double-bed" class="btn-primary"><?php echo t('btn_shop_now', 'Shop Now'); ?> &rarr;</a>
        </div>
      </div>

      <div class="promo-card">
        <img src="/public/images/cat-dohar.jpg" alt="Dohars, Comforters & Razais">
        <div class="promo-overlay"></div>
        <div class="promo-content">
          <span class="promo-badge"><?php echo t('promo_2_badge', PROMO_2_DISCOUNT); ?></span>
          <h3 class="promo-heading">Dohars, Comforters &amp; Razais</h3>
          <p class="promo-text">Cozy all-season dohars, AC blankets, quilted razais &amp; layered top sheets.</p>
          <a href="/collections/top-of-bed" class="btn-primary"><?php echo t('btn_explore_col', 'Explore Collection'); ?> &rarr;</a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- 10. Brand Story Section -->
<section class="section-story">
  <div class="container">
    <div class="story-box">
      <div class="story-images">
        <div class="story-img-wrap">
          <img src="/public/images/cat-bedsheet-sets.jpg" alt="DreamSheets craft">
        </div>
        <div class="story-img-wrap offset">
          <img src="/public/images/cat-duvet-covers.jpg" alt="DreamSheets comfort">
        </div>
      </div>
      <div class="story-copy">
        <p class="section-subtitle" style="text-align: left;"><?php echo t('story_subtitle', 'OUR HERITAGE & CRAFT'); ?></p>
        <h2><?php echo t('story_title', 'Our Journey to Perfect Comfort'); ?></h2>
        <p>
          <?php echo t('story_desc', 'At DreamSheets, we believe that a beautiful bedroom begins with exceptional comfort. We bring together thoughtfully selected fabrics, beautiful designs and everyday luxury to transform your sleeping experience.'); ?>
        </p>
        <a href="/about.php" class="btn-primary" style="margin-top: 1.5rem;"><?php echo t('story_btn', 'Discover Our Story'); ?> &rarr;</a>
      </div>
    </div>
  </div>
</section>

<!-- 11. Why Choose DreamSheets -->
<section class="section-why">
  <div class="container">
    <div class="section-header" style="margin-bottom: 0;">
      <p class="section-subtitle"><?php echo t('why_subtitle', 'THE DREAMSHEETS PROMISE'); ?></p>
      <h2 class="section-title"><?php echo t('why_title', 'Why Choose DreamSheets?'); ?></h2>
    </div>

    <div class="why-grid">
      <div class="why-card">
        <div class="why-icon">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
          </svg>
        </div>
        <h3><?php echo t('why_1_title', 'Premium Fabric Quality'); ?></h3>
        <p>Combed 100% cotton, smooth glaze cotton, and breathable fabrics woven for lasting comfort.</p>
      </div>

      <div class="why-card">
        <div class="why-icon">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="10"></circle>
            <path d="M12 8v8M8 12h8"></path>
          </svg>
        </div>
        <h3><?php echo t('why_2_title', 'Beautiful Designs'); ?></h3>
        <p><?php echo t('why_2_desc', 'Timeless botanicals, serene neutrals and subtle piping curated for modern bedrooms.'); ?></p>
      </div>

      <div class="why-card">
        <div class="why-icon">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
          </svg>
        </div>
        <h3><?php echo t('why_3_title', 'Secure Payments'); ?></h3>
        <p><?php echo t('why_3_desc', 'Protected Shopify checkout supporting UPI, cards, net banking, and Cash on Delivery.'); ?></p>
      </div>

      <div class="why-card">
        <div class="why-icon">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <rect x="1" y="3" width="15" height="13"></rect>
            <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon>
            <circle cx="5.5" cy="18.5" r="2.5"></circle>
            <circle cx="18.5" cy="18.5" r="2.5"></circle>
          </svg>
        </div>
        <h3><?php echo t('why_4_title', 'Reliable Delivery'); ?></h3>
        <p><?php echo t('why_4_desc', 'Fast dispatch across India via Shiprocket with live tracking updates to your doorstep.'); ?></p>
      </div>
    </div>
  </div>
</section>

<!-- 12. Newsletter Section -->
<section class="section-newsletter">
  <div class="container">
    <div class="newsletter-box">
      <p class="section-subtitle"><?php echo t('news_subtitle', 'JOIN OUR COMMUNITY'); ?></p>
      <h2><?php echo t('news_title', 'Make Your Home More Beautiful'); ?></h2>
      <p><?php echo t('news_desc', 'Subscribe to DreamSheets for new collections, exclusive seasonal discounts and bedding inspiration.'); ?></p>

      <form class="newsletter-form" onsubmit="handleMainNewsletter(event)">
        <input type="email" id="mainNewsletterEmail" required class="newsletter-input" placeholder="<?php echo htmlspecialchars(t('news_placeholder', 'Enter your email address')); ?>">
        <button type="submit" class="btn-primary"><?php echo t('news_btn', 'Subscribe'); ?> &rarr;</button>
      </form>
    </div>
  </div>
</section>

<script>
async function handleMainNewsletter(e) {
    e.preventDefault();
    const email = document.getElementById('mainNewsletterEmail').value;
    try {
        const res = await fetch('/api/newsletter.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email, source: 'homepage' })
        });
        const data = await res.json();
        if (window.showToast) window.showToast(data.message || 'Subscribed!');
        document.getElementById('mainNewsletterEmail').value = '';
    } catch {
        if (window.showToast) window.showToast('Unable to subscribe. Try again.');
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
