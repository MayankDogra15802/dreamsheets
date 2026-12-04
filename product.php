<?php
/**
 * DreamSheets - Product Details Page
 * Includes Specifications, Pack Contains, 5 Accordions, Admin-Managed Customer Reviews,
 * "Why Choose DreamSheets?" (Prepaid / COD Not Available), and "You May Also Like" (no reviews).
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/lib/ShopifyStorefront.php';
require_once __DIR__ . '/lib/DemoData.php';
require_once __DIR__ . '/lib/Catalog.php';

$handle = trim((string)($_GET['handle'] ?? ''));
$product = Catalog::findByHandle($handle) ?? DemoData::findByHandle($handle);

if (!$product) {
    $pageTitle = "Product Not Found";
    require_once __DIR__ . '/includes/header.php';
    ?>
    <div class="container" style="padding-top: 5rem; padding-bottom: 6rem; text-align: center;">
      <h1 style="font-family: var(--font-serif); font-size: 2.25rem; color: var(--text-dark);">Bedding Item Not Found</h1>
      <p style="color: var(--text-muted); margin-top: 0.75rem; font-size: 1rem;">
        The requested product could not be located in our catalogue.
      </p>
      <a href="/collections/all" class="btn-primary" style="margin-top: 2rem; display: inline-block; padding: 0.85rem 2rem;">
        Explore All Collections &rarr;
      </a>
    </div>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = $product['title'];
require_once __DIR__ . '/includes/header.php';

$rawTitle = $product['rawTitle'] ?? $product['title'];
$title = htmlspecialchars(function_exists('t_product_title') ? t_product_title($rawTitle) : $rawTitle);
$price = $product['priceRange']['minVariantPrice']['amount'] ?? '999';
$comparePrice = $product['compareAtPriceRange']['minVariantPrice']['amount'] ?? null;
$discount = calculateDiscountPercentage($price, $comparePrice);
$rawFabric = $product['rawFabric'] ?? $product['fabric'] ?? $product['productType'] ?? '100% Cotton';
$fabric = htmlspecialchars(function_exists('t_fabric') ? t_fabric($rawFabric) : $rawFabric);
$variants = $product['variants']['nodes'] ?? [];
$images = $product['images']['nodes'] ?? [['url' => $product['featuredImage']['url'] ?? '/public/images/cat-bedsheet-sets.jpg']];

$firstVariant = $variants[0] ?? null;
$firstVariantId = $firstVariant['id'] ?? $product['id'];
$isAvailable = !empty($firstVariant['availableForSale']) || !empty($product['availableForSale']);

$reviews = Catalog::getProductReviews((string)$product['id']);
$avgRating = 0;
if (!empty($reviews)) {
    $avgRating = round(array_sum(array_map(fn($r) => (int)$r['rating'], $reviews)) / count($reviews), 1);
}
$groupSiblings = Catalog::getGroupSiblings($product);
$relatedProducts = Catalog::getRelatedProducts((string)$product['id'], 10);
?>

<style>
  @media (min-width: 1024px) {
    .product-detail-box { grid-template-columns: 1.05fr 1fr !important; }
  }
  .product-detail-box > div {
    min-width: 0;
  }
  .spec-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.85rem 1.25rem;
    margin-top: 1.5rem;
    padding-top: 1.25rem;
    border-top: 1px solid var(--border-color);
    font-size: 0.88rem;
  }
  .spec-label {
    font-weight: 700;
    color: var(--text-dark);
    font-size: 0.82rem;
  }
  .spec-val {
    color: var(--text-muted);
    margin-top: 0.15rem;
  }
  .ds-accordion {
    border-top: 1px solid var(--border-color);
    padding: 0.9rem 0;
  }
  .ds-accordion:last-of-type {
    border-bottom: 1px solid var(--border-color);
  }
  .ds-accordion summary {
    list-style: none;
    display: flex;
    align-items: center;
    justify-content: space-between;
    cursor: pointer;
    font-weight: 600;
    font-size: 0.94rem;
    color: var(--text-dark);
  }
  .ds-accordion summary::-webkit-details-marker { display: none; }
  .ds-accordion-body {
    margin-top: 0.65rem;
    font-size: 0.88rem;
    color: var(--text-muted);
    line-height: 1.6;
  }
  .why-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 2rem 1.5rem;
    margin-top: 2rem;
    text-align: center;
  }
  @media (max-width: 680px) {
    .why-grid { grid-template-columns: repeat(2, 1fr); }
  }
  .why-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.65rem;
    font-size: 0.9rem;
    font-weight: 600;
    color: var(--text-dark);
  }
  .why-icon {
    width: 54px;
    height: 54px;
    border-radius: 50%;
    background: #EAF4EE;
    color: var(--forest-green);
    display: flex;
    align-items: center;
    justify-content: center;
  }
  .reviews-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    gap: 1rem;
    margin-top: 1.25rem;
  }
  .review-card {
    background: #FFFFFF;
    border: 1px solid var(--border-color);
    border-radius: 1rem;
    padding: 1.15rem;
  }
</style>

<div class="container" style="padding-top: 2.25rem; padding-bottom: 4.5rem;">
  <nav style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 1.75rem;">
    <a href="/" style="color: var(--text-muted);"><?php echo t('nav_home', 'Home'); ?></a> /
    <a href="/collections/<?php echo htmlspecialchars($product['categorySlug'] ?? 'all'); ?>" style="color: var(--text-muted);">
      <?php echo htmlspecialchars($product['productType'] ?? 'Collection'); ?>
    </a> /
    <span style="color: var(--text-dark); font-weight: 600;"><?php echo $title; ?></span>
  </nav>

  <div class="product-detail-box" style="display: grid; grid-template-columns: 1fr; gap: 3rem;">
    <!-- Images Gallery -->
    <div>
      <div style="aspect-ratio: 1/1; border-radius: 1.5rem; overflow: hidden; background: var(--bg-warm); border: 1px solid var(--border-color); position: relative;">
        <img id="mainProductImage" src="<?php echo htmlspecialchars($images[0]['url'] ?? '/public/images/cat-bedsheet-sets.jpg'); ?>" alt="<?php echo $title; ?>" style="width: 100%; height: 100%; object-fit: cover;">
        <?php if ($discount): ?>
          <span class="badge-discount" style="font-size: 0.75rem; padding: 0.35rem 0.75rem;"><?php echo sprintf(t('off_text', '%d%% OFF'), $discount); ?></span>
        <?php endif; ?>
      </div>

      <?php if (count($images) > 1): ?>
        <div style="display: flex; gap: 0.75rem; margin-top: 1rem; overflow-x: auto; padding-bottom: 0.5rem;">
          <?php foreach ($images as $img): ?>
            <button type="button" onclick="document.getElementById('mainProductImage').src = '<?php echo htmlspecialchars($img['url']); ?>'" style="width: 72px; height: 72px; flex-shrink: 0; border-radius: 0.75rem; overflow: hidden; border: 1px solid var(--border-color); background: none; cursor: pointer; padding: 0;">
              <img src="<?php echo htmlspecialchars($img['url']); ?>" alt="thumbnail" style="width: 100%; height: 100%; object-fit: cover;">
            </button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- Details & Specifications -->
    <div>
      <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--gold-muted); letter-spacing: 0.14em;">
        <?php echo htmlspecialchars($product['productType'] ?? 'DreamSheets Bedding'); ?> &bull; <?php echo $fabric; ?>
      </div>

      <h1 style="font-family: var(--font-serif); font-size: 2.15rem; font-weight: 600; margin-top: 0.45rem; color: var(--text-dark);">
        <?php echo $title; ?>
      </h1>

      <div style="display: flex; align-items: baseline; gap: 0.75rem; margin-top: 0.9rem; flex-wrap: wrap;">
        <span class="price-current" style="font-size: 1.75rem; font-weight: 700; color: var(--forest-green);"><?php echo formatPrice($price); ?></span>
        <?php if ($comparePrice && $comparePrice > $price): ?>
          <span class="price-original" style="font-size: 1.05rem;"><?php echo formatPrice($comparePrice); ?></span>
        <?php endif; ?>
        <span style="font-size: 0.75rem; color: var(--text-muted);">(<?php echo t('inclusive_taxes', 'Inclusive of all taxes'); ?>)</span>
        <span id="productStockBadge" class="badge-stock <?php echo $isAvailable ? 'in-stock' : 'out-of-stock'; ?>" style="font-size: 0.75rem; padding: 0.25rem 0.75rem;">
          <?php echo $isAvailable ? t('badge_in_stock', 'In Stock') : 'Out of Stock'; ?>
        </span>
      </div>

      <!-- Color - Design Thumbnail Swatches (Grouped like LayersIndia) -->
      <?php if (!empty($groupSiblings)): ?>
        <div style="margin-top: 1.35rem;">
          <div style="font-size: 0.82rem; font-weight: 600; color: var(--text-dark); margin-bottom: 0.55rem;">
            Color - Design: <strong><?php echo htmlspecialchars(($product['colour'] ?? 'Classic') . ' - ' . ($product['pattern'] ?? 'Printed')); ?></strong>
          </div>
          <div style="display: flex; align-items: center; gap: 0.45rem;">
            <button type="button" onclick="document.getElementById('colorSwatchStrip').scrollBy({left:-180,behavior:'smooth'})" style="width:28px; height:28px; border-radius:50%; border:1px solid var(--border-color); background:#fff; cursor:pointer; font-weight:700; flex-shrink:0;">&lsaquo;</button>
            <div id="colorSwatchStrip" style="display:flex; gap:0.55rem; overflow-x:auto; scrollbar-width:none; padding:2px;">
              <?php foreach ($groupSiblings as $sib): ?>
                <?php $isCurrentSib = ($sib['id'] === $product['id']); ?>
                <a href="/products/<?php echo htmlspecialchars($sib['handle']); ?>"
                   title="<?php echo htmlspecialchars(($sib['colour'] ?? '') . ' - ' . ($sib['pattern'] ?? '') . ' (' . $sib['title'] . ')'); ?>"
                   style="width:58px; height:58px; border-radius:0.55rem; overflow:hidden; flex-shrink:0; border:2px solid <?php echo $isCurrentSib ? 'var(--forest-green)' : 'var(--border-color)'; ?>; display:block;">
                  <img src="<?php echo htmlspecialchars($sib['featuredImage']['url']); ?>" alt="<?php echo htmlspecialchars($sib['title']); ?>" style="width:100%; height:100%; object-fit:cover;">
                </a>
              <?php endforeach; ?>
            </div>
            <button type="button" onclick="document.getElementById('colorSwatchStrip').scrollBy({left:180,behavior:'smooth'})" style="width:28px; height:28px; border-radius:50%; border:1px solid var(--border-color); background:#fff; cursor:pointer; font-weight:700; flex-shrink:0;">&rsaquo;</button>
          </div>
        </div>
      <?php endif; ?>

      <!-- Size / Variant Selector -->
      <?php if (!empty($variants)): ?>
        <div style="margin-top: 1.5rem;">
          <label style="display: block; font-size: 0.78rem; font-weight: 700; text-transform: uppercase; margin-bottom: 0.5rem;">Select Size</label>
          <div class="variant-selector" style="display: flex; gap: 0.6rem; flex-wrap: wrap;">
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
                      style="padding: 0.5rem 1.2rem; font-size: 0.86rem; border-radius: 999px;">
                <?php echo htmlspecialchars($vTitle); ?>
              </button>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <!-- Action Buttons -->
      <div style="margin-top: 1.75rem; display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center;">
        <button type="button"
                id="btnAddToCart"
                class="btn-add-cart btn-primary"
                style="flex: 1; min-width: 170px; padding: 0.95rem; font-size: 0.95rem;"
                <?php echo !$isAvailable ? 'disabled' : ''; ?>
                data-variant-id="<?php echo htmlspecialchars($firstVariantId); ?>"
                data-title="<?php echo $title; ?>"
                data-price="<?php echo htmlspecialchars($price); ?>"
                data-compare-price="<?php echo htmlspecialchars($comparePrice ?? ''); ?>"
                data-image="<?php echo htmlspecialchars($images[0]['url'] ?? '/public/images/cat-bedsheet-sets.jpg'); ?>"
                data-handle="<?php echo htmlspecialchars($product['handle']); ?>"
                data-product-id="<?php echo htmlspecialchars($product['id']); ?>">
          <span><?php echo $isAvailable ? t('btn_add_to_bag', 'Add to Cart') : 'Out of Stock'; ?></span>
        </button>

        <button type="button"
                id="btnBuyNow"
                class="btn-buy-now"
                style="flex: 1; min-width: 170px; padding: 0.95rem; font-size: 0.95rem; background: #B8955A; color: #FFFFFF; border: none; border-radius: 999px; font-weight: 600; cursor: pointer;"
                onclick="buyDirectProduct(document.getElementById('btnAddToCart').dataset.variantId, 1)">
          <span>Buy This Now</span>
        </button>

        <button type="button" class="wishlist-btn" data-product-id="<?php echo htmlspecialchars($product['id']); ?>" style="position: static; width: 48px; height: 48px; border: 1px solid var(--border-color); border-radius: 999px; display: inline-flex; align-items: center; justify-content: center;">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
          </svg>
        </button>
      </div>

      <!-- Layers-Style Pack Contains & Specifications -->
      <div class="spec-grid">
        <div style="grid-column: span 2;">
          <div class="spec-label">Pack Contains</div>
          <div class="spec-val"><?php echo htmlspecialchars($product['packContains'] ?? '1 Unit'); ?></div>
        </div>
        <div style="grid-column: span 2;">
          <div class="spec-label">Dimensions</div>
          <div class="spec-val"><?php echo htmlspecialchars($product['dimensions'] ?? 'Standard'); ?></div>
        </div>
        <div>
          <div class="spec-label">Item Weight</div>
          <div class="spec-val"><?php echo htmlspecialchars($product['weight'] ?? '0.80 kg'); ?></div>
        </div>
        <div>
          <div class="spec-label">Size</div>
          <div class="spec-val"><?php echo htmlspecialchars($product['size'] ?? 'Double'); ?></div>
        </div>
        <div>
          <div class="spec-label">Fabric</div>
          <div class="spec-val"><?php echo $fabric; ?></div>
        </div>
        <div>
          <div class="spec-label">Thread Count / Pattern</div>
          <div class="spec-val"><?php echo htmlspecialchars(($product['threadCount'] ?? '144 TC') . ' • ' . ($product['pattern'] ?? 'Printed')); ?></div>
        </div>
        <div>
          <div class="spec-label">Type / Closure</div>
          <div class="spec-val"><?php echo htmlspecialchars($product['subType'] ?? 'Flat'); ?></div>
        </div>
        <div>
          <div class="spec-label">Colour</div>
          <div class="spec-val"><?php echo htmlspecialchars($product['colour'] ?? 'Cream'); ?></div>
        </div>
      </div>

      <!-- 5 Expandable Accordions -->
      <div style="margin-top: 1.5rem;">
        <details class="ds-accordion" open>
          <summary><span>Description</span><span>+</span></summary>
          <div class="ds-accordion-body">
            <?php echo $product['descriptionHtml'] ?? '<p>' . htmlspecialchars($product['description'] ?? '') . '</p>'; ?>
          </div>
        </details>

        <details class="ds-accordion">
          <summary><span>Wash Care Instruction</span><span>+</span></summary>
          <div class="ds-accordion-body">
            <?php echo htmlspecialchars($product['washCare'] ?? 'Machine wash cold on gentle cycle with mild detergent. Tumble dry low or line dry in shade. Do not bleach.'); ?>
          </div>
        </details>

        <details class="ds-accordion">
          <summary><span>Delivery and Shipping</span><span>+</span></summary>
          <div class="ds-accordion-body">
            <strong>Product will be dispatched in 24 working hours. Delivery to happen in next 2-5 working days.</strong><br>
            Prepaid orders only (Razorpay UPI, Cards &amp; Netbanking). <strong>Cash on Delivery (COD) is not available.</strong>
          </div>
        </details>

        <details class="ds-accordion">
          <summary><span>Returns &amp; Refunds</span><span>+</span></summary>
          <div class="ds-accordion-body">
            Easy 7-day replacement or return for unused, unwashed items in original packaging.
          </div>
        </details>

        <details class="ds-accordion">
          <summary><span>Manufacturing Details</span><span>+</span></summary>
          <div class="ds-accordion-body">
            <?php echo htmlspecialchars($product['manufacturingDetails'] ?? 'Manufactured & Packed by DreamSheets Home Furnishings, Faridabad, Haryana 121010, India.'); ?>
          </div>
        </details>
      </div>
    </div>
  </div>

  <!-- Customer Reviews Section (Managed from Admin Panel) -->
  <section style="margin-top: 4rem; padding-top: 2.5rem; border-top: 1px solid var(--border-color);">
    <div style="display: flex; align-items: baseline; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
      <div>
        <h2 style="font-family: var(--font-serif); font-size: 1.65rem; margin: 0;">Customer Reviews</h2>
        <?php if (!empty($reviews)): ?>
          <div style="font-size: 0.9rem; color: var(--text-muted); margin-top: 0.25rem;">
            <strong style="color: var(--text-dark);"><?php echo $avgRating; ?> ★</strong> &nbsp;&bull;&nbsp; <?php echo count($reviews); ?> <?php echo count($reviews) === 1 ? 'review' : 'reviews'; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <?php if (empty($reviews)): ?>
      <p style="font-size: 0.9rem; color: var(--text-muted); margin-top: 0.75rem;">No customer reviews added for this product yet.</p>
    <?php else: ?>
      <div class="reviews-grid">
        <?php foreach ($reviews as $rev): ?>
          <div class="review-card">
            <div style="color: #F59E0B; font-size: 0.95rem; letter-spacing: 1px;">
              <?php echo str_repeat('★', max(1, min(5, (int)$rev['rating']))); ?>
            </div>
            <div style="font-weight: 700; font-size: 0.88rem; margin-top: 0.35rem;"><?php echo htmlspecialchars($rev['reviewer_name']); ?></div>
            <div style="font-size: 0.74rem; color: var(--text-muted);"><?php echo htmlspecialchars($rev['review_date']); ?></div>
            <div style="font-weight: 700; font-size: 0.92rem; margin-top: 0.55rem; color: var(--text-dark);"><?php echo htmlspecialchars($rev['review_title']); ?></div>
            <p style="font-size: 0.84rem; color: #4B5563; margin: 0.35rem 0 0; line-height: 1.5;"><?php echo htmlspecialchars($rev['review_text']); ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <!-- WHY CHOOSE DREAMSHEETS? (6-Icon Grid, Prepaid Only / COD Not Available) -->
  <section style="margin-top: 4rem; padding: 3rem 1.5rem; background: #FFFFFF; border: 1px solid var(--border-color); border-radius: 1.5rem;">
    <h2 style="font-family: var(--font-serif); font-size: 1.5rem; text-align: center; margin: 0; letter-spacing: 0.04em;">
      WHY CHOOSE DREAMSHEETS?
    </h2>
    <div class="why-grid">
      <div class="why-item">
        <div class="why-icon">🧺</div>
        <span>Machine Washable</span>
      </div>
      <div class="why-item">
        <div class="why-icon">💎</div>
        <span>Premium Design</span>
      </div>
      <div class="why-item">
        <div class="why-icon">🔄</div>
        <span>Easy 7 Days Return</span>
      </div>
      <div class="why-item">
        <div class="why-icon">📦</div>
        <span>24h Dispatch</span>
      </div>
      <div class="why-item">
        <div class="why-icon">🚚</div>
        <span>2–5 Working Days Delivery</span>
      </div>
      <div class="why-item">
        <div class="why-icon">🔒</div>
        <span>Prepaid Only (COD Not Available)</span>
      </div>
    </div>
  </section>

  <!-- You May Also Like (Horizontal Carousel with Arrow Keys, Random Order, NO Reviews) -->
  <?php if (!empty($relatedProducts)): ?>
    <section style="margin-top: 4rem;">
      <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.25rem;">
        <h2 style="font-family: var(--font-serif); font-size: 1.65rem; margin: 0;">
          You May Also Like
        </h2>
        <div style="display: flex; gap: 0.5rem;">
          <button type="button" onclick="scrollRelatedCarousel(-1)" aria-label="Previous products" style="width: 36px; height: 36px; border-radius: 50%; border: 1px solid var(--border-color); background: #fff; font-size: 1.1rem; font-weight: 700; cursor: pointer;">&lsaquo;</button>
          <button type="button" onclick="scrollRelatedCarousel(1)" aria-label="Next products" style="width: 36px; height: 36px; border-radius: 50%; border: 1px solid var(--border-color); background: #fff; font-size: 1.1rem; font-weight: 700; cursor: pointer;">&rsaquo;</button>
        </div>
      </div>

      <div id="relatedCarousel" style="display: flex; gap: 1.15rem; max-width: 100%; overflow-x: auto; scroll-behavior: smooth; padding-bottom: 0.75rem; scrollbar-width: thin;">
        <?php foreach ($relatedProducts as $rp):
          $rpTitle = htmlspecialchars($rp['title']);
          $rpHandle = htmlspecialchars($rp['handle']);
          $rpImg = htmlspecialchars($rp['featuredImage']['url'] ?? '/public/images/cat-bedsheet-sets.jpg');
          $rpPrice = $rp['priceRange']['minVariantPrice']['amount'] ?? '999';
          $rpComp = $rp['compareAtPriceRange']['minVariantPrice']['amount'] ?? null;
          $rpDisc = calculateDiscountPercentage($rpPrice, $rpComp);
        ?>
          <div class="product-card" style="min-width: 235px; max-width: 245px; flex-shrink: 0;">
            <div class="product-image-box">
              <a href="/products/<?php echo $rpHandle; ?>">
                <img src="<?php echo $rpImg; ?>" alt="<?php echo $rpTitle; ?>" loading="lazy">
              </a>
              <?php if ($rpDisc && $rpDisc > 0): ?>
                <span class="badge-discount"><?php echo sprintf('%d%% OFF', $rpDisc); ?></span>
              <?php endif; ?>
            </div>
            <div class="product-details">
              <div class="product-meta"><span><?php echo htmlspecialchars($rp['fabric'] ?? 'Cotton'); ?></span></div>
              <a href="/products/<?php echo $rpHandle; ?>" class="product-title"><?php echo $rpTitle; ?></a>
              <div class="product-prices">
                <span class="price-current"><?php echo formatPrice($rpPrice); ?></span>
                <?php if ($rpComp && $rpComp > $rpPrice): ?>
                  <span class="price-original"><?php echo formatPrice($rpComp); ?></span>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
    <script>
      function scrollRelatedCarousel(dir) {
        const el = document.getElementById('relatedCarousel');
        if (el) el.scrollBy({ left: dir * 520, behavior: 'smooth' });
      }
    </script>
  <?php endif; ?>
</div>

<script>
async function buyDirectProduct(variantId, qty) {
  const btn = document.getElementById('btnBuyNow');
  if (btn) btn.disabled = true;
  try {
    await fetch('/api/cart.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ variantId: variantId, quantity: qty || 1 })
    });
  } catch (e) {}
  window.location.href = '/checkout';
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
