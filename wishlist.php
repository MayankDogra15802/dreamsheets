<?php
/**
 * DreamSheets - Saved Favourites / Wishlist Page (PHP)
 * Guests can browse & save items via localStorage; logged-in users sync with DB.
 */

$pageTitle = "Your Wishlist";
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/lib/DemoData.php';
require_once __DIR__ . '/includes/header.php';

$customerEmail = strtolower(trim((string)($_SESSION['customer_email'] ?? '')));
$isLoggedIn = ($customerEmail !== '');
$dbSavedIds = [];

if ($isLoggedIn) {
    $db = Database::getConnection();
    if ($db) {
        try {
            $stmt = $db->prepare("SELECT shopify_product_id FROM customer_wishlists WHERE LOWER(customer_email) = :email ORDER BY created_at DESC");
            $stmt->execute([':email' => $customerEmail]);
            $dbSavedIds = array_values(array_filter(array_column($stmt->fetchAll(), 'shopify_product_id')));
        } catch (\Throwable $e) {}
    }
}

$allProducts = DemoData::getAllProducts();
?>

<div class="container" style="padding-top: 3rem; padding-bottom: 5rem;">
  <h1 style="font-family: var(--font-serif); font-size: 2.25rem; font-weight: 600; color: var(--text-dark);">
    <?php echo t('wishlist_title', 'Your Wishlist'); ?>
  </h1>
  <p style="font-size: 0.9rem; color: var(--text-muted); margin-top: 0.25rem;">
    <?php echo t('wishlist_desc', "Saved bedding favourites to explore and purchase whenever you're ready."); ?>
  </p>

  <div id="wishlistGrid" class="products-grid" style="margin-top: 2rem;"></div>

  <div id="emptyWishlistNotice" style="display: none; text-align: center; padding: 4rem 1.5rem; background: #ffffff; border: 1px solid var(--border-color); border-radius: 1.5rem; margin-top: 2rem;">
    <h2 style="font-family: var(--font-serif); font-size: 1.5rem;"><?php echo t('wishlist_empty_heading', 'Your wishlist is currently empty'); ?></h2>
    <p style="font-size: 0.9rem; color: var(--text-muted); margin-top: 0.5rem;"><?php echo t('wishlist_empty_hint', 'Tap the heart icon on any bedsheet set to save it here.'); ?></p>
    <a href="/collections/all" class="btn-primary" style="margin-top: 1.5rem; display: inline-block;"><?php echo t('btn_explore_col', 'Explore Bedding'); ?> &rarr;</a>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const grid = document.getElementById('wishlistGrid');
    const emptyNotice = document.getElementById('emptyWishlistNotice');
    const dbIds = <?php echo json_encode($dbSavedIds); ?>;
    const localIds = JSON.parse(localStorage.getItem('dreamsheets_wishlist') || '[]');
    const wishlist = Array.from(new Set([...(Array.isArray(dbIds) ? dbIds : []), ...(Array.isArray(localIds) ? localIds : [])]));

    if (!wishlist.length) {
        if (emptyNotice) emptyNotice.style.display = 'block';
        return;
    }

    const allProducts = <?php echo json_encode($allProducts); ?>;
    const filtered = allProducts.filter(p => wishlist.includes(p.id));

    if (!filtered.length) {
        if (emptyNotice) emptyNotice.style.display = 'block';
        return;
    }

    let html = '';
    filtered.forEach(p => {
        const priceHtml = (typeof window.formatMoney === 'function')
            ? window.formatMoney(p.priceRange.minVariantPrice.amount)
            : ((window.dsCurrencySymbol || '₹') + Number(p.priceRange.minVariantPrice.amount).toLocaleString('en-IN'));

        html += `
            <div class="product-card" data-wishlist-card="${p.id}">
              <div class="product-image-box">
                <a href="/products/${p.handle}">
                  <img src="${p.featuredImage.url}" alt="${p.title}">
                </a>
              </div>
              <div class="product-details">
                <div class="product-meta"><span>${p.fabric || 'BEDDING'}</span></div>
                <a href="/products/${p.handle}" class="product-title">${p.title}</a>
                <div class="product-prices">
                  <span class="price-current">${priceHtml}</span>
                </div>
                <div style="display: flex; gap: 0.5rem; margin-top: 0.75rem;">
                  <a href="/products/${p.handle}" class="btn-primary" style="flex: 1; text-align: center; text-decoration: none; padding: 0.6rem 0.9rem; font-size: 0.85rem;">
                    <?php echo t('btn_view_product', 'View Product'); ?> &rarr;
                  </a>
                  <button type="button" onclick="removeWishlistItem('${p.id}')" style="padding: 0.6rem 0.85rem; border-radius: 999px; border: 1px solid var(--border-color); background: #fff; color: #991B1B; font-size: 0.8rem; font-weight: 600; cursor: pointer;">
                    Remove
                  </button>
                </div>
              </div>
            </div>
        `;
    });
    grid.innerHTML = html;
});

function removeWishlistItem(productId) {
    let list = [];
    try { list = JSON.parse(localStorage.getItem('dreamsheets_wishlist') || '[]'); } catch {}
    list = list.filter(id => id !== productId);
    localStorage.setItem('dreamsheets_wishlist', JSON.stringify(list));

    if (window.dsIsCustomerLoggedIn) {
        fetch('/api/wishlist.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ productId, action: 'remove' })
        }).catch(() => {});
    }

    const card = document.querySelector('[data-wishlist-card="' + productId + '"]');
    if (card) card.remove();
    const badge = document.getElementById('headerWishlistCount');
    if (badge) {
        badge.textContent = list.length;
        badge.style.display = list.length > 0 ? 'flex' : 'none';
    }
    if (document.querySelectorAll('[data-wishlist-card]').length === 0) {
        document.getElementById('emptyWishlistNotice').style.display = 'block';
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
