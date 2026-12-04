/**
 * DreamSheets - Frontend Application JavaScript (PHP Edition)
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile Menu Drawer
    const mobileToggle = document.getElementById('mobileToggle');
    const mobileMenu = document.getElementById('mobileMenu');
    const closeMobileMenu = document.getElementById('closeMobileMenu');

    if (mobileToggle && mobileMenu) {
        mobileToggle.addEventListener('click', () => {
            mobileMenu.classList.add('open');
        });
    }

    if (closeMobileMenu && mobileMenu) {
        closeMobileMenu.addEventListener('click', () => {
            mobileMenu.classList.remove('open');
        });
    }

    // 2. Cart Drawer
    const cartToggle = document.getElementById('cartToggle');
    const cartDrawerOverlay = document.getElementById('cartDrawerOverlay');
    const closeCartDrawer = document.getElementById('closeCartDrawer');

    window.openCartDrawer = function() {
        if (cartDrawerOverlay) {
            cartDrawerOverlay.classList.add('open');
            fetchCart();
        }
    };

    window.closeCartDrawer = function() {
        if (cartDrawerOverlay) {
            cartDrawerOverlay.classList.remove('open');
        }
    };

    if (cartToggle) {
        cartToggle.addEventListener('click', (e) => {
            if (window.location.pathname.endsWith('cart.php')) {
                return;
            }
            e.preventDefault();
            window.openCartDrawer();
        });
    }

    if (closeCartDrawer) {
        closeCartDrawer.addEventListener('click', window.closeCartDrawer);
    }

    if (cartDrawerOverlay) {
        cartDrawerOverlay.addEventListener('click', (e) => {
            if (e.target === cartDrawerOverlay) {
                window.closeCartDrawer();
            }
        });
    }

    // 3. Toast Notifications
    window.showToast = function(message) {
        let toast = document.getElementById('dsToast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'dsToast';
            toast.className = 'ds-toast';
            document.body.appendChild(toast);
        }
        toast.textContent = message;
        toast.style.display = 'block';
        setTimeout(() => {
            toast.style.display = 'none';
        }, 3200);
    };

    // 4. Cart State & Fetch
    async function fetchCart() {
        try {
            const res = await fetch('/api/cart.php');
            const data = await res.json();
            renderCart(data);
        } catch (err) {
            console.error('Error fetching cart:', err);
        }
    }

    function renderCart(cart) {
        const badge = document.getElementById('headerCartCount');
        if (badge) {
            badge.textContent = cart.totalQuantity || 0;
            badge.style.display = cart.totalQuantity > 0 ? 'flex' : 'none';
        }

        const cartItemsContainer = document.getElementById('cartDrawerItems');
        const cartSubtotal = document.getElementById('cartDrawerSubtotal');
        const checkoutBtn = document.getElementById('cartDrawerCheckoutBtn');
        const drawerPriceDetails = document.getElementById('cartDrawerPriceDetails');
        const drawerPriceCount = document.getElementById('drawerPriceCount');
        const drawerOriginalPrice = document.getElementById('drawerOriginalPrice');
        const drawerDiscount = document.getElementById('drawerDiscount');
        const drawerCouponRow = document.getElementById('drawerCouponRow');
        const drawerCoupon = document.getElementById('drawerCoupon');
        const drawerPlatformFee = document.getElementById('drawerPlatformFee');
        const drawerDelivery = document.getElementById('drawerDelivery');
        const drawerSavingsAlert = document.getElementById('drawerSavingsAlert');
        const drawerSavingsText = document.getElementById('drawerSavingsText');

        if (!cartItemsContainer) return;

        function formatMoney(amount) {
            if (typeof window.formatMoney === 'function') {
                return window.formatMoney(amount);
            }
            const sym = window.dsCurrencySymbol || '₹';
            const num = Number(amount || 0);
            const loc = window.dsCountryData?.locale || 'en-IN';
            return sym + num.toLocaleString(loc);
        }

        if (!cart.lines || cart.lines.length === 0) {
            cartItemsContainer.innerHTML = `
                <div style="text-align: center; padding: 3rem 1rem;">
                    <p style="font-family: var(--font-serif); font-size: 1.25rem;">Your bag is empty</p>
                    <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.5rem;">Explore our cloud-soft bedsheet sets and duvet covers.</p>
                    <a href="/" class="btn-primary" style="margin-top: 1.5rem; display: inline-block;">Continue Shopping / Back to DreamSheets Storefront</a>
                </div>
            `;
            if (drawerPriceDetails) drawerPriceDetails.style.display = 'none';
            if (cartSubtotal) cartSubtotal.textContent = formatMoney(0);
            if (checkoutBtn) checkoutBtn.style.display = 'none';
            return;
        }

        let html = '';
        cart.lines.forEach(line => {
            const merch = line.merchandise;
            const lineTotal = line.cost?.totalAmount?.amount || (merch.price.amount * line.quantity);
            const pHandle = merch.product?.handle ? `/products/${merch.product.handle}` : '/collections/all';
            html += `
                <div class="cart-item">
                    <div class="cart-item-img">
                        <a href="${pHandle}"><img src="${merch.image?.url || '/public/images/cat-bedsheet-sets.jpg'}" alt="${merch.product?.title || 'Bedding'}"></a>
                    </div>
                    <div class="cart-item-info">
                        <div>
                            <div style="font-size: 0.875rem; font-weight: 600;"><a href="${pHandle}" style="color: inherit; text-decoration: none;">${merch.product?.title || 'Bedding Item'}</a></div>
                            <div style="font-size: 0.75rem; color: var(--text-muted);">${merch.title !== 'Default Title' ? merch.title : ''}</div>
                        </div>
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-top: 0.5rem;">
                            <div style="display: inline-flex; align-items: center; border: 1px solid var(--border-color); border-radius: 999px; background: #FAF8F4;">
                                <button type="button" style="background: none; border: none; padding: 2px 8px; cursor: pointer;" onclick="updateCartQuantity('${line.id}', ${line.quantity - 1})">-</button>
                                <span style="font-size: 0.75rem; font-weight: 600; padding: 0 4px;">${line.quantity}</span>
                                <button type="button" style="background: none; border: none; padding: 2px 8px; cursor: pointer;" onclick="updateCartQuantity('${line.id}', ${line.quantity + 1})">+</button>
                            </div>
                            <span style="font-size: 0.875rem; font-weight: 700; color: var(--forest-green);">${formatMoney(lineTotal)}</span>
                        </div>
                    </div>
                </div>
            `;
        });

        cartItemsContainer.innerHTML = html;

        // Populate Price Details Panel in Cart Drawer
        const p = cart.pricing || {};
        const totalQty = cart.totalQuantity || 0;
        const origSubtotal = p.originalSubtotal !== undefined ? p.originalSubtotal : (cart.subtotal || 0);
        const prodDiscount = p.productDiscount || 0;
        const couponDiscount = p.couponDiscount || 0;
        const platformFee = p.platformFee !== undefined ? p.platformFee : 10;
        const isFreeDel = p.isFreeDelivery !== undefined ? p.isFreeDelivery : (Number(cart.subtotal || 0) >= 1499);
        const totalAmount = p.totalAmount !== undefined ? p.totalAmount : (cart.total || cart.subtotal || 0);
        const totalSavings = p.totalSavings !== undefined ? p.totalSavings : prodDiscount;

        if (drawerPriceDetails) {
            drawerPriceDetails.style.display = 'block';
            if (drawerPriceCount) drawerPriceCount.textContent = `${totalQty} ${totalQty === 1 ? 'item' : 'items'}`;
            if (drawerOriginalPrice) drawerOriginalPrice.textContent = p.formatted?.originalSubtotal || formatMoney(origSubtotal);
            if (drawerDiscount) {
                drawerDiscount.textContent = prodDiscount > 0 ? ('- ' + (p.formatted?.productDiscount || formatMoney(prodDiscount))) : formatMoney(0);
            }
            if (drawerCouponRow && drawerCoupon) {
                if (couponDiscount > 0) {
                    drawerCouponRow.style.display = 'flex';
                    drawerCoupon.textContent = '- ' + (p.formatted?.couponDiscount || formatMoney(couponDiscount));
                } else {
                    drawerCouponRow.style.display = 'none';
                }
            }
            if (drawerPlatformFee) drawerPlatformFee.textContent = p.formatted?.platformFee || formatMoney(platformFee);
            if (drawerDelivery) {
                drawerDelivery.innerHTML = isFreeDel
                    ? '<span style="text-decoration: line-through; color: #878787; font-size: 0.78rem; margin-right: 4px;">' + (p.formatted?.standardShippingFee || '₹40') + '</span><span style="color: #388E3C; font-weight: 700;">FREE</span>'
                    : (p.formatted?.deliveryCharges || '₹40');
            }
            if (cartSubtotal) cartSubtotal.textContent = p.formatted?.totalAmount || formatMoney(totalAmount);
            if (drawerSavingsAlert && drawerSavingsText) {
                if (totalSavings > 0) {
                    drawerSavingsAlert.style.display = 'flex';
                    drawerSavingsText.textContent = "You'll save " + (p.formatted?.totalSavings || formatMoney(totalSavings)) + " on this order!";
                } else {
                    drawerSavingsAlert.style.display = 'none';
                }
            }
        }

        if (checkoutBtn) {
            checkoutBtn.style.display = 'flex';
            checkoutBtn.href = '/checkout';
        }
    }

    window.updateCartQuantity = async function(lineId, qty) {
        try {
            const res = await fetch('/api/cart.php', {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ lineId, quantity: qty })
            });
            const data = await res.json();
            renderCart(data);
        } catch (err) {
            window.showToast('Could not update cart quantity.');
        }
    };

    // 5. Variant Pill Selection
    document.querySelectorAll('.variant-selector').forEach(selector => {
        const pills = selector.querySelectorAll('.variant-pill');
        const card = selector.closest('.product-card') || selector.closest('.product-detail-box');
        
        pills.forEach(pill => {
            pill.addEventListener('click', () => {
                pills.forEach(p => p.classList.remove('active'));
                pill.classList.add('active');

                const variantId = pill.dataset.variantId;
                const price = pill.dataset.price;
                const compare = pill.dataset.comparePrice;
                const isAvail = pill.dataset.available !== '0';

                if (card) {
                    const addBtn = card.querySelector('.btn-add-cart');
                    if (addBtn) {
                        addBtn.dataset.variantId = variantId;
                        addBtn.dataset.price = price;
                        if (compare) addBtn.dataset.comparePrice = compare;
                        
                        const span = addBtn.querySelector('span');
                        if (isAvail) {
                            addBtn.disabled = false;
                            if (span) span.textContent = 'Add to Cart';
                        } else {
                            addBtn.disabled = true;
                            if (span) span.textContent = 'Out of Stock';
                        }
                    }

                    const buyBtn = card.querySelector('.btn-buy-now');
                    if (buyBtn) {
                        if (isAvail) {
                            buyBtn.style.display = 'inline-flex';
                            buyBtn.disabled = false;
                            buyBtn.setAttribute('onclick', `buyDirectProduct('${variantId}', 1)`);
                        } else {
                            buyBtn.style.display = 'none';
                            buyBtn.disabled = true;
                        }
                    }

                    const stockBadge = card.querySelector('#productStockBadge') || card.querySelector('.badge-stock');
                    if (stockBadge) {
                        stockBadge.textContent = isAvail ? 'In Stock' : 'Out of Stock';
                        stockBadge.className = isAvail ? 'badge-stock in-stock' : 'badge-stock out-of-stock';
                    }

                    const sym = window.dsCurrencySymbol || '₹';
                    const loc = window.dsCountryData?.locale || 'en-IN';
                    const priceEl = card.querySelector('.price-current');
                    if (priceEl && price) {
                        priceEl.textContent = (typeof window.formatMoney === 'function') ? window.formatMoney(price) : (sym + Number(price).toLocaleString(loc));
                    }

                    const compEl = card.querySelector('.price-original');
                    if (compEl) {
                        if (compare && Number(compare) > Number(price)) {
                            compEl.style.display = 'inline';
                            compEl.textContent = (typeof window.formatMoney === 'function') ? window.formatMoney(compare) : (sym + Number(compare).toLocaleString(loc));
                        } else {
                            compEl.style.display = 'none';
                        }
                    }
                }
            });
        });
    });

    // 6. Add to Cart Click Handlers (Delegated so AJAX-filtered cards work too)
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('.btn-add-cart');
        if (!btn) return;
        if (!btn.dataset.variantId && btn.tagName === 'A') return;
        e.preventDefault();
        const variantId = btn.dataset.variantId;
        if (!variantId) {
            window.showToast('Please log in or select a product size first.');
            return;
        }
        const title = btn.dataset.title;
        const price = btn.dataset.price;
        const comparePrice = btn.dataset.comparePrice;
        const image = btn.dataset.image;
        const handle = btn.dataset.handle;
        const productId = btn.dataset.productId;

        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span>Adding...</span>';

        try {
            const res = await fetch('/api/cart.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    variantId,
                    quantity: 1,
                    meta: { title, price, comparePrice, image, handle, productId }
                })
            });
            const data = await res.json();
            if (!res.ok) {
                window.showToast(data.error || 'Unable to add to cart.');
            } else {
                renderCart(data);
                window.openCartDrawer();
                window.showToast('Added to your DreamSheets bag.');
            }
        } catch (err) {
            window.showToast('Error connecting to cart service.');
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    });

    // 7. Wishlist Toggling (Works for guests via localStorage + syncs to DB when logged in)
    const WISHLIST_KEY = 'dreamsheets_wishlist';
    function getLocalWishlist() {
        try { return JSON.parse(localStorage.getItem(WISHLIST_KEY)) || []; }
        catch { return []; }
    }
    let wishlistItems = getLocalWishlist();

    function updateWishlistUI() {
        const badge = document.getElementById('headerWishlistCount');
        if (badge) {
            badge.textContent = wishlistItems.length;
            badge.style.display = wishlistItems.length > 0 ? 'flex' : 'none';
        }
        document.querySelectorAll('.wishlist-btn').forEach(btn => {
            const prodId = btn.dataset.productId;
            if (wishlistItems.includes(prodId)) {
                btn.classList.add('active');
            } else {
                btn.classList.remove('active');
            }
        });
    }
    window.syncWishlistButtons = updateWishlistUI;

    if (window.dsIsCustomerLoggedIn) {
        fetch('/api/wishlist.php')
            .then(r => r.ok ? r.json() : null)
            .then(data => {
                if (data && Array.isArray(data.items) && data.items.length > 0) {
                    wishlistItems = Array.from(new Set([...wishlistItems, ...data.items]));
                    localStorage.setItem(WISHLIST_KEY, JSON.stringify(wishlistItems));
                    updateWishlistUI();
                }
            })
            .catch(() => {});
    }
    updateWishlistUI();

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.wishlist-btn');
        if (!btn) return;
        e.preventDefault();
        const prodId = btn.dataset.productId;
        const isRemoving = wishlistItems.includes(prodId);

        if (isRemoving) {
            wishlistItems = wishlistItems.filter(id => id !== prodId);
            window.showToast('Removed from wishlist.');
        } else {
            wishlistItems.push(prodId);
            window.showToast('Saved to wishlist.');
        }
        localStorage.setItem(WISHLIST_KEY, JSON.stringify(wishlistItems));
        updateWishlistUI();

        if (window.dsIsCustomerLoggedIn) {
            fetch('/api/wishlist.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ productId: prodId, action: isRemoving ? 'remove' : 'add' })
            }).catch(() => {});
        }
    });
});
