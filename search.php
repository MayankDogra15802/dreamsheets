<?php
/**
 * DreamSheets - Product Search Page (PHP + Shopify Storefront API)
 */

$pageTitle = "Search Bedding";
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/lib/ShopifyStorefront.php';
require_once __DIR__ . '/lib/DemoData.php';

$q = trim($_GET['q'] ?? '');
$results = [];

if (!empty($q)) {
    if (isShopifyConfigured()) {
        try {
            $results = ShopifyStorefront::searchProducts($q, 24);
        } catch (\Throwable $e) {
            error_log("[DreamSheets] Search error: " . $e->getMessage());
        }
    } else {
        $all = DemoData::getAllProducts();
        $qLower = strtolower($q);
        foreach ($all as $p) {
            if (strpos(strtolower($p['title']), $qLower) !== false ||
                strpos(strtolower($p['fabric'] ?? ''), $qLower) !== false ||
                strpos(strtolower($p['productType'] ?? ''), $qLower) !== false) {
                $results[] = $p;
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="padding-top: 3rem; padding-bottom: 5rem;">
  <h1 style="font-family: var(--font-serif); font-size: 2.25rem; font-weight: 600; color: var(--text-dark);">
    Search Bedding Catalogue
  </h1>

  <form action="/search" method="GET" style="margin-top: 1.5rem; display: flex; gap: 0.75rem; max-width: 600px;">
    <input type="text" name="q" value="<?php echo htmlspecialchars($q); ?>" placeholder="Search double bedsheet, dewan set, dohar, curtains, towels..." style="flex: 1; padding: 0.85rem 1.25rem; border-radius: 999px; border: 1px solid var(--border-color); background: #ffffff; outline: none; font-size: 0.9rem;">
    <button type="submit" class="btn-primary">Search</button>
  </form>

  <?php if (!empty($q)): ?>
    <p style="margin-top: 2rem; font-size: 0.95rem; color: var(--text-muted);">
      Showing <?php echo count($results); ?> result(s) for &ldquo;<strong><?php echo htmlspecialchars($q); ?></strong>&rdquo;
    </p>

    <?php if (empty($results)): ?>
      <div style="text-align: center; padding: 3rem 1rem; background: #ffffff; border: 1px solid var(--border-color); border-radius: 1.5rem; margin-top: 1.5rem;">
        <h2 style="font-family: var(--font-serif); font-size: 1.5rem; color: var(--text-dark);">No matching bedding found</h2>
        <p style="font-size: 0.9rem; color: var(--text-muted); margin-top: 0.5rem;">Try searching for &ldquo;Cotton&rdquo;, &ldquo;Floral&rdquo;, &ldquo;Beige&rdquo;, or &ldquo;Bedsheet&rdquo;.</p>
        <a href="/collections/all" class="btn-primary" style="margin-top: 1.5rem; display: inline-block;">Browse All Collections &rarr;</a>
      </div>
    <?php else: ?>
      <div class="products-grid" style="margin-top: 1.5rem;">
        <?php 
        foreach ($results as $p) {
            $rawT = $p['rawTitle'] ?? $p['title'];
            $title = htmlspecialchars(function_exists('t_product_title') ? t_product_title($rawT) : $rawT);
            $handle = htmlspecialchars($p['handle']);
            $image = htmlspecialchars($p['featuredImage']['url'] ?? '/public/images/cat-bedsheet-sets.jpg');
            $price = $p['priceRange']['minVariantPrice']['amount'] ?? '999';
            $comparePrice = $p['compareAtPriceRange']['minVariantPrice']['amount'] ?? null;
            $discount = calculateDiscountPercentage($price, $comparePrice);
            $variants = $p['variants']['nodes'] ?? [];
            $firstVariant = $variants[0] ?? null;
            $firstVariantId = $firstVariant['id'] ?? $p['id'];
            $isAvailable = !empty($firstVariant['availableForSale']) || !empty($p['availableForSale']);
            ?>
            <div class="product-card">
              <div class="product-image-box">
                <a href="/products/<?php echo $handle; ?>">
                  <img src="<?php echo $image; ?>" alt="<?php echo $title; ?>">
                </a>
                <?php if ($discount && $discount > 0): ?>
                  <span class="badge-discount"><?php echo sprintf(t('off_text', '%d%% OFF'), $discount); ?></span>
                <?php endif; ?>
                <span class="badge-stock"><?php echo $isAvailable ? t('badge_in_stock', 'In Stock') : 'Out of Stock'; ?></span>
              </div>
              <div class="product-details">
                <a href="/products/<?php echo $handle; ?>" class="product-title"><?php echo $title; ?></a>
                <div class="product-prices">
                  <span class="price-current"><?php echo formatPrice($price); ?></span>
                  <?php if ($comparePrice && $comparePrice > $price): ?>
                    <span class="price-original"><?php echo formatPrice($comparePrice); ?></span>
                  <?php endif; ?>
                </div>
                <a href="/products/<?php echo $handle; ?>" class="btn-add-cart" style="text-decoration: none; justify-content: center;">View Details &rarr;</a>
              </div>
            </div>
            <?php
        }
        ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
