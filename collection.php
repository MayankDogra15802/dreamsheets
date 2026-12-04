<?php
/**
 * DreamSheets - Dedicated Category & Multi-Attribute Filter Page
 * Styled cleanly after LayersIndia & Trident: centered category header + description,
 * left sidebar facet filters, and right search + Show 12/24/48 + Sort toolbar.
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/lib/ShopifyStorefront.php';
require_once __DIR__ . '/lib/DemoData.php';
require_once __DIR__ . '/lib/Catalog.php';

$handle = strtolower(trim((string)($_GET['handle'] ?? 'all')));
$catDefs = Catalog::getCategoryDefinitions();

$titleMap = [
    'all'           => 'All Collections',
    'bedsheets'     => 'Bedsheets',
    'sheet-sets'    => 'Bedsheets',
    'top-of-bed'    => 'Top of Bed (Comforter, Dohar, Quilts & Top Sheet)',
    'pillows'       => 'Cushions & Pillows',
    'pillowcases'   => 'Cushions & Pillows',
    'pillow-covers' => 'Cushion & Pillow Cover',
    'bath-home'     => 'Bath & Home',
    'kids-bedding'  => 'Kids Bedsheet',
];
foreach ($catDefs as $slug => $def) {
    $titleMap[$slug] = $def['name'];
}

$collectionTitle = $titleMap[$handle] ?? ucwords(str_replace('-', ' ', $handle));
$categoryDesc = Catalog::getCategoryDescription($handle);

$res = Catalog::filterCollection($handle, $_GET);
$products = $res['products'];
$totalCount = (int)($res['totalCount'] ?? count($products));
$perPage = (int)($res['perPage'] ?? 12);
$facets = $res['facets'];
$swatches = Catalog::getColourSwatches();

$pageTitle = $collectionTitle;
require_once __DIR__ . '/includes/header.php';

$hasActiveFilters = !empty($_GET['q']) || !empty($_GET['min_price']) || !empty($_GET['max_price'])
    || !empty($_GET['size']) || !empty($_GET['fabric']) || !empty($_GET['pattern'])
    || !empty($_GET['type']) || !empty($_GET['colour']) || !empty($_GET['occasion']) || !empty($_GET['purpose']);
?>

<style>
  .col-header {
    padding: 2rem 0 1.75rem;
    border-bottom: 1px solid var(--border-color);
    background: #FFFFFF;
  }
  .col-header-center {
    text-align: center;
    max-width: 820px;
    margin: 0.75rem auto 0;
  }
  .col-header-center h1 {
    font-family: var(--font-serif);
    font-size: 2.25rem;
    font-weight: 600;
    color: var(--text-dark);
    margin: 0;
  }
  .col-header-center p {
    font-size: 0.92rem;
    color: var(--text-muted);
    line-height: 1.6;
    margin: 0.65rem 0 0;
  }
  .col-layout {
    display: grid;
    grid-template-columns: 260px 1fr;
    gap: 2rem;
    align-items: start;
  }
  @media (max-width: 960px) {
    .col-layout { grid-template-columns: 1fr; }
    .filter-sidebar {
      position: static !important;
      max-height: none !important;
      overflow-y: visible !important;
    }
  }
  .filter-sidebar {
    background: #FFFFFF;
    border: 1px solid var(--border-color);
    border-radius: 1rem;
    padding: 1rem;
    position: sticky;
    top: 4.8rem;
    max-height: calc(100vh - 5.6rem);
    overflow-y: auto;
    overscroll-behavior: contain;
  }
  .filter-group {
    border-bottom: 1px solid var(--border-color);
    padding: 0.6rem 0;
  }
  .filter-group:first-child { padding-top: 0; }
  .filter-group:last-of-type { border-bottom: none; }
  .filter-title {
    font-size: 0.74rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--text-dark);
    margin-bottom: 0.42rem;
  }
  .filter-opt {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    font-size: 0.82rem;
    color: #374151;
    margin-bottom: 0.28rem;
    cursor: pointer;
  }
  .filter-opt input[type="checkbox"] {
    accent-color: var(--forest-green);
    width: 15px;
    height: 15px;
    cursor: pointer;
  }
  .colour-swatch {
    width: 15px;
    height: 15px;
    border-radius: 3px;
    border: 1px solid rgba(0,0,0,0.18);
    display: inline-block;
    flex-shrink: 0;
  }
  .col-search-bar {
    display: flex;
    align-items: center;
    background: #FFFFFF;
    border: 1px solid var(--border-color);
    border-radius: 0.6rem;
    padding: 0.55rem 0.9rem;
    gap: 0.55rem;
    margin-bottom: 0.9rem;
  }
  .col-search-bar input {
    border: none;
    outline: none;
    flex: 1;
    font-size: 0.9rem;
    background: transparent;
  }
  .col-controls-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 0.75rem;
    margin-bottom: 1.25rem;
  }
  .col-select {
    padding: 0.45rem 0.75rem;
    border: 1px solid var(--border-color);
    border-radius: 0.45rem;
    background: #FFFFFF;
    font-size: 0.84rem;
    font-weight: 500;
    color: var(--text-dark);
    cursor: pointer;
  }
  .col-layout .products-grid {
    grid-template-columns: repeat(1, minmax(0, 1fr));
    gap: 1.25rem;
  }
  @media (min-width: 560px) {
    .col-layout .products-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }
  @media (min-width: 1080px) {
    .col-layout .products-grid {
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 1.4rem;
    }
  }
  .col-card-actions {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-top: 0.85rem;
  }
  .col-card-actions .btn-add-cart {
    margin-top: 0 !important;
    width: auto !important;
    flex: 1;
    height: 38px;
    padding: 0 0.85rem;
    white-space: nowrap;
  }
  .col-card-actions .btn-view-card {
    height: 38px;
    padding: 0 1rem;
    background: #B8955A;
    color: #ffffff;
    border-radius: 999px;
    font-size: 0.8rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    white-space: nowrap;
    flex-shrink: 0;
    text-decoration: none;
    transition: background 0.15s ease;
  }
  .col-card-actions .btn-view-card:hover {
    background: #9E7F47;
  }
</style>

<div class="col-header">
  <div class="container">
    <nav style="font-size: 0.8rem; color: var(--text-muted);">
      <a href="/" style="color: var(--text-muted);"><?php echo t('nav_home', 'Home'); ?></a> /
      <span style="color: var(--text-dark); font-weight: 600;"><?php echo htmlspecialchars($collectionTitle); ?></span>
    </nav>
    <div class="col-header-center">
      <h1><?php echo htmlspecialchars($collectionTitle); ?></h1>
      <p><?php echo htmlspecialchars($categoryDesc); ?></p>
    </div>
  </div>
</div>

<div class="container" style="padding-top: 2rem; padding-bottom: 5rem;">
  <form method="GET" action="/collections/<?php echo htmlspecialchars($handle); ?>" id="filterForm" class="col-layout">
    <!-- LEFT SIDEBAR FILTERS -->
    <aside class="filter-sidebar" id="filterSidebar">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.65rem;">
        <span style="font-family: var(--font-serif); font-size: 1.1rem; font-weight: 600;">Filters</span>
        <?php if ($hasActiveFilters): ?>
          <a href="/collections/<?php echo htmlspecialchars($handle); ?>" class="js-clear-filters" style="font-size: 0.78rem; color: #DC2626; font-weight: 600; text-decoration: underline;">Clear All</a>
        <?php endif; ?>
      </div>

      <!-- Price -->
      <div class="filter-group">
        <div class="filter-title">Price (₹)</div>
        <div style="display: flex; gap: 0.5rem; align-items: center;">
          <input type="number" name="min_price" placeholder="Min" value="<?php echo htmlspecialchars((string)($_GET['min_price'] ?? '')); ?>" style="width: 100%; padding: 0.4rem 0.55rem; border: 1px solid var(--border-color); border-radius: 0.45rem; font-size: 0.82rem;">
          <span style="color: var(--text-muted);">–</span>
          <input type="number" name="max_price" placeholder="Max" value="<?php echo htmlspecialchars((string)($_GET['max_price'] ?? '')); ?>" style="width: 100%; padding: 0.4rem 0.55rem; border: 1px solid var(--border-color); border-radius: 0.45rem; font-size: 0.82rem;">
        </div>
      </div>

      <?php
        $renderFacet = function(string $title, string $paramName, array $counts, bool $withSwatch = false) use ($swatches) {
            if (empty($counts)) return;
            $selected = (array)($_GET[$paramName] ?? []);
            echo '<div class="filter-group">';
            echo '<div class="filter-title">' . htmlspecialchars($title) . '</div>';
            foreach ($counts as $val => $cnt) {
                $checked = in_array($val, $selected, true) ? 'checked' : '';
                echo '<label class="filter-opt">';
                echo '<input type="checkbox" class="js-auto-filter" name="' . htmlspecialchars($paramName) . '[]" value="' . htmlspecialchars($val) . '" ' . $checked . '>';
                if ($withSwatch) {
                    $hex = $swatches[$val] ?? '#E5E7EB';
                    echo '<span class="colour-swatch" style="background:' . htmlspecialchars($hex) . ';"></span>';
                }
                echo '<span style="flex:1;">' . htmlspecialchars($val) . '</span>';
                echo '<span style="color:var(--text-muted); font-size:0.78rem;">(' . (int)$cnt . ')</span>';
                echo '</label>';
            }
            echo '</div>';
        };

        $renderFacet('Size', 'size', $facets['size']);
        $renderFacet('Material', 'fabric', $facets['fabric']);
        $renderFacet('Pattern', 'pattern', $facets['pattern']);
        $renderFacet('Type / Closure', 'type', $facets['subType']);
        $renderFacet('Colour', 'colour', $facets['colour'], true);
        $renderFacet('Occasion', 'occasion', $facets['occasion']);
        $renderFacet('Purpose', 'purpose', $facets['purpose']);
      ?>

      <button type="submit" class="btn-primary" style="width: 100%; margin-top: 0.75rem; padding: 0.6rem; font-size: 0.85rem;">
        Apply Filters
      </button>
    </aside>

    <!-- RIGHT PRODUCT AREA -->
    <div id="colResultsColumn">
      <!-- Full-width Search Bar -->
      <div class="col-search-bar">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--text-muted)" stroke-width="2">
          <circle cx="11" cy="11" r="8"></circle>
          <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
        </svg>
        <input type="text" name="q" id="colSearchInput" placeholder="Search products..." value="<?php echo htmlspecialchars((string)($_GET['q'] ?? '')); ?>">
      </div>

      <div id="colResultsInner" style="transition: opacity 0.16s ease;">
        <!-- Count + Show 12/24/48 + Sort Row -->
        <div class="col-controls-row">
          <div style="font-size: 0.88rem; font-weight: 700; color: var(--text-dark);">
            <?php echo $totalCount; ?> <?php echo $totalCount === 1 ? 'Product' : 'Products'; ?>
          </div>

          <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
            <label style="font-size: 0.82rem; color: var(--text-muted); display: inline-flex; align-items: center; gap: 0.4rem;">
              Show
              <select name="show" class="col-select js-auto-filter">
                <option value="12" <?php echo $perPage === 12 ? 'selected' : ''; ?>>12</option>
                <option value="24" <?php echo $perPage === 24 ? 'selected' : ''; ?>>24</option>
                <option value="48" <?php echo $perPage === 48 ? 'selected' : ''; ?>>48</option>
              </select>
            </label>

            <?php $curSort = (string)($_GET['sort'] ?? 'date_desc'); ?>
            <select name="sort" class="col-select js-auto-filter" aria-label="Sort products">
              <option value="date_desc" <?php echo $curSort === 'date_desc' ? 'selected' : ''; ?>>Date, new to old</option>
              <option value="date_asc" <?php echo $curSort === 'date_asc' ? 'selected' : ''; ?>>Date, old to new</option>
              <option value="alpha_asc" <?php echo $curSort === 'alpha_asc' ? 'selected' : ''; ?>>Alphabetically, A-Z</option>
              <option value="alpha_desc" <?php echo $curSort === 'alpha_desc' ? 'selected' : ''; ?>>Alphabetically, Z-A</option>
              <option value="price_asc" <?php echo $curSort === 'price_asc' ? 'selected' : ''; ?>>Price, low to high</option>
              <option value="price_desc" <?php echo $curSort === 'price_desc' ? 'selected' : ''; ?>>Price, high to low</option>
              <option value="discount_desc" <?php echo $curSort === 'discount_desc' ? 'selected' : ''; ?>>% Sale off</option>
            </select>
          </div>
        </div>

      <?php if (empty($products)): ?>
        <div style="text-align: center; padding: 4rem 1.5rem; background: #ffffff; border: 1px solid var(--border-color); border-radius: 1.5rem;">
          <h2 style="font-family: var(--font-serif); font-size: 1.5rem; color: var(--text-dark); margin-bottom: 0.5rem;">
            No matching products found
          </h2>
          <p style="font-size: 0.9rem; color: var(--text-muted);">
            Try clearing a few filters or explore all DreamSheets collections.
          </p>
          <a href="/collections/all" class="btn-primary" style="margin-top: 1.25rem; display: inline-block; padding: 0.75rem 1.75rem;">
            View All Products &rarr;
          </a>
        </div>
      <?php else: ?>
        <div class="products-grid">
          <?php
          foreach ($products as $p) {
              $rawTitle = $p['rawTitle'] ?? $p['title'];
              $title = htmlspecialchars(function_exists('t_product_title') ? t_product_title($rawTitle) : $rawTitle);
              $pHandle = htmlspecialchars($p['handle']);
              $image = htmlspecialchars($p['featuredImage']['url'] ?? '/public/images/cat-bedsheet-sets.jpg');
              $rawFabric = $p['rawFabric'] ?? $p['fabric'] ?? $p['productType'] ?? 'Fine Bedding';
              $fabric = htmlspecialchars(function_exists('t_fabric') ? t_fabric($rawFabric) : $rawFabric);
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
                  <a href="/products/<?php echo $pHandle; ?>">
                    <img src="<?php echo $image; ?>" alt="<?php echo $title; ?>" loading="lazy">
                  </a>
                  <?php if ($discount && $discount > 0): ?>
                    <span class="badge-discount"><?php echo sprintf(t('off_text', '%d%% OFF'), $discount); ?></span>
                  <?php endif; ?>
                  <span class="badge-stock <?php echo $isAvailable ? '' : 'out-of-stock'; ?>" style="<?php echo !$isAvailable ? 'background:#FEF2F2;color:#991B1B;border-color:#FCA5A5;' : ''; ?>">
                    <?php echo $isAvailable ? t('badge_in_stock', 'In Stock') : 'Out of Stock'; ?>
                  </span>
                  <button type="button" class="wishlist-btn" data-product-id="<?php echo htmlspecialchars($p['id']); ?>" aria-label="Add to wishlist">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                    </svg>
                  </button>
                </div>

                <div class="product-details">
                  <div class="product-meta">
                    <span><?php echo $fabric; ?></span>
                    <?php if (!empty($p['colour'])): ?>
                      <span>&bull; <?php echo htmlspecialchars($p['colour']); ?></span>
                    <?php endif; ?>
                  </div>
                  <a href="/products/<?php echo $pHandle; ?>" class="product-title"><?php echo $title; ?></a>

                  <div class="product-prices">
                    <span class="price-current"><?php echo formatPrice($price); ?></span>
                    <?php if ($comparePrice && $comparePrice > $price): ?>
                      <span class="price-original"><?php echo formatPrice($comparePrice); ?></span>
                    <?php endif; ?>
                  </div>

                  <div class="col-card-actions">
                    <button type="button"
                            class="btn-add-cart"
                            <?php echo !$isAvailable ? 'disabled' : ''; ?>
                            data-variant-id="<?php echo htmlspecialchars($firstVariantId); ?>"
                            data-title="<?php echo $title; ?>"
                            data-price="<?php echo htmlspecialchars($price); ?>"
                            data-compare-price="<?php echo htmlspecialchars($comparePrice ?? ''); ?>"
                            data-image="<?php echo $image; ?>"
                            data-handle="<?php echo $pHandle; ?>"
                            data-product-id="<?php echo htmlspecialchars($p['id']); ?>">
                      <span><?php echo $isAvailable ? t('btn_add_to_bag', 'Add to Cart') : 'Out of Stock'; ?></span>
                    </button>
                    <a href="/products/<?php echo $pHandle; ?>" class="btn-view-card">
                      View
                    </a>
                  </div>
                </div>
              </div>
              <?php
          }
          ?>
        </div>
      <?php endif; ?>
      </div>
    </div>
  </form>
</div>

<script>
(function() {
  const form = document.getElementById('filterForm');
  if (!form) return;

  async function applyAjaxFilters(targetUrl) {
    const sidebar = document.getElementById('filterSidebar');
    const resultsInner = document.getElementById('colResultsInner');
    const savedWindowY = window.scrollY;
    const savedSidebarScroll = sidebar ? sidebar.scrollTop : 0;

    if (resultsInner) resultsInner.style.opacity = '0.55';
    form.style.minHeight = form.offsetHeight + 'px';

    try {
      const res = await fetch(targetUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      const html = await res.text();
      const doc = new DOMParser().parseFromString(html, 'text/html');
      const newSidebar = doc.getElementById('filterSidebar');
      const newResultsInner = doc.getElementById('colResultsInner');

      if (newSidebar && sidebar) {
        sidebar.innerHTML = newSidebar.innerHTML;
        sidebar.scrollTop = savedSidebarScroll;
      }
      if (newResultsInner && resultsInner) {
        resultsInner.innerHTML = newResultsInner.innerHTML;
        resultsInner.style.opacity = '1';
      }
      form.style.minHeight = '';
      history.replaceState(null, '', targetUrl);
      if (window.syncWishlistButtons) window.syncWishlistButtons();

      // Preserve scroll on long multi-row grids; re-frame results if filtered list shrank above/near top header
      window.scrollTo({ top: savedWindowY, behavior: 'instant' });
      const resultsCol = document.getElementById('colResultsColumn');
      if (resultsInner && resultsCol) {
        const resRect = resultsInner.getBoundingClientRect();
        if (resRect.top < 105 && (resRect.bottom < 560 || resRect.height < window.innerHeight)) {
          const colTop = resultsCol.getBoundingClientRect().top + window.scrollY;
          window.scrollTo({ top: Math.max(0, colTop - 84), behavior: 'instant' });
        }
      }
    } catch (err) {
      window.location.href = targetUrl;
    } finally {
      form.style.minHeight = '';
    }
  }

  function buildUrlFromForm() {
    const params = new URLSearchParams(new FormData(form));
    for (const [k, v] of [...params.entries()]) {
      if (v === '') params.delete(k);
    }
    const qs = params.toString();
    const base = form.getAttribute('action').split('?')[0];
    return qs ? `${base}?${qs}` : base;
  }

  form.addEventListener('change', (e) => {
    if (e.target.classList.contains('js-auto-filter')) {
      applyAjaxFilters(buildUrlFromForm());
    }
  });

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    applyAjaxFilters(buildUrlFromForm());
  });

  form.addEventListener('click', (e) => {
    const clearBtn = e.target.closest('.js-clear-filters');
    if (clearBtn) {
      e.preventDefault();
      const searchInput = document.getElementById('colSearchInput');
      if (searchInput) searchInput.value = '';
      applyAjaxFilters(clearBtn.getAttribute('href'));
    }
  });

  const searchInput = document.getElementById('colSearchInput');
  if (searchInput) {
    let debTimer = null;
    searchInput.addEventListener('input', () => {
      clearTimeout(debTimer);
      debTimer = setTimeout(() => applyAjaxFilters(buildUrlFromForm()), 350);
    });
  }
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
