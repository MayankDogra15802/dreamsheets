<?php
/**
 * DreamSheets - Cart Service (PHP + MySQL + Shopify Storefront API)
 * Integrates directly with Shopify Storefront API when configured,
 * with Flipkart-inspired pricing calculations, Save for Later in MySQL,
 * and session-based fallback during offline development.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/ShopifyStorefront.php';
require_once __DIR__ . '/Catalog.php';
require_once __DIR__ . '/DemoData.php';

class Cart {
    private const COOKIE_NAME = 'dreamsheets_cart_id';

    public static function getCartId(): ?string {
        return $_COOKIE[self::COOKIE_NAME] ?? $_SESSION[self::COOKIE_NAME] ?? null;
    }

    public static function setCartId(string $cartId): void {
        $_SESSION[self::COOKIE_NAME] = $cartId;
        // Secure, HTTP-only cookie valid for 14 days
        setcookie(self::COOKIE_NAME, $cartId, [
            'expires'  => time() + (14 * 86400),
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    }

    public static function clearCartId(): void {
        unset($_SESSION[self::COOKIE_NAME]);
        setcookie(self::COOKIE_NAME, '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    }

    public static function clear(): void {
        self::clearCartId();
        unset($_SESSION['local_cart_items']);
    }

    /**
     * Attaches return_to, cancel_url, and redirect_url destination parameters
     * to Shopify's hosted checkout URL so users return to our custom DreamSheets
     * storefront rather than Shopify's default Horizon theme.
     * 
     * NOTE: In a headless Shopify architecture, the store-name link in the top-left
     * header of Shopify's hosted checkout page is controlled natively by Shopify
     * and points to dreamsheets-store.myshopify.com. Therefore, our custom app
     * configures return parameters and custom storefront links to ensure seamless return navigation.
     */
    public static function attachReturnParams(?string $checkoutUrl): ?string {
        if (empty($checkoutUrl) || strpos($checkoutUrl, 'cart/c/') === false) {
            return $checkoutUrl;
        }

        $appUrl = defined('NEXT_PUBLIC_APP_URL') ? NEXT_PUBLIC_APP_URL : (defined('SITE_URL') ? SITE_URL : (defined('APP_URL') ? APP_URL : 'http://localhost:3000'));
        $returnDestination = $appUrl . '/cart';

        $separator = (strpos($checkoutUrl, '?') !== false) ? '&' : '?';
        $params = http_build_query([
            'return_to'    => $returnDestination,
            'cancel_url'   => $returnDestination,
            'redirect_url' => $returnDestination
        ]);

        return $checkoutUrl . $separator . $params;
    }

    public static function get(): array {
        if (isShopifyConfigured()) {
            $cartId = self::getCartId();
            if ($cartId) {
                try {
                    $cart = ShopifyStorefront::getCart($cartId);
                    if ($cart) {
                        $lines = $cart['lines']['nodes'] ?? [];
                        $pricing = self::calculatePricing($lines);
                        $shopifyCheckoutUrl = self::attachReturnParams($cart['checkoutUrl']);
                        $useShopifyCheckout = defined('CHECKOUT_ON_SHOPIFY') && CHECKOUT_ON_SHOPIFY;
                        return [
                            'isShopify' => true,
                            'id' => $cart['id'],
                            'checkoutUrl' => $useShopifyCheckout ? $shopifyCheckoutUrl : '/checkout',
                            'shopifyCheckoutUrl' => $shopifyCheckoutUrl,
                            'totalQuantity' => $cart['totalQuantity'],
                            'subtotal' => $cart['cost']['subtotalAmount']['amount'],
                            'total' => (string)$pricing['totalAmount'],
                            'formattedSubtotal' => formatPrice($cart['cost']['subtotalAmount']['amount']),
                            'formattedTotal' => formatPrice($pricing['totalAmount']),
                            'currency' => $cart['cost']['totalAmount']['currencyCode'] ?? 'INR',
                            'lines' => $lines,
                            'pricing' => $pricing
                        ];
                    }
                    self::clearCartId();
                } catch (Exception $e) {
                    // Cart expired on Shopify
                    self::clearCartId();
                }
            }

            // Return empty Shopify cart structure
            $emptyPricing = self::calculatePricing([]);
            return [
                'isShopify' => true,
                'id' => null,
                'checkoutUrl' => '/checkout',
                'shopifyCheckoutUrl' => null,
                'totalQuantity' => 0,
                'subtotal' => '0',
                'total' => '0',
                'formattedSubtotal' => formatPrice(0),
                'formattedTotal' => formatPrice(0),
                'currency' => 'INR',
                'lines' => [],
                'pricing' => $emptyPricing
            ];
        }

        // Local Session Cart (Fallback development mode only)
        $items = $_SESSION['local_cart_items'] ?? [];
        $totalQty = 0;
        $subtotal = 0;
        $lines = [];

        foreach ($items as $lineId => $item) {
            $lineTotal = $item['price'] * $item['quantity'];
            $totalQty += $item['quantity'];
            $subtotal += $lineTotal;

            $comparePrice = $item['compareAtPrice'] ?? null;
            if (!$comparePrice && !empty($item['handle'])) {
                $p = DemoData::findByHandle($item['handle']);
                if ($p) {
                    $comparePrice = $p['compareAtPriceRange']['minVariantPrice']['amount'] ?? null;
                }
            }

            $lines[] = [
                'id' => $lineId,
                'quantity' => $item['quantity'],
                'merchandise' => [
                    'id' => $item['variantId'],
                    'title' => $item['variantTitle'],
                    'price' => ['amount' => (string)$item['price'], 'currencyCode' => 'INR'],
                    'compareAtPrice' => $comparePrice ? ['amount' => (string)$comparePrice, 'currencyCode' => 'INR'] : null,
                    'product' => [
                        'id' => $item['productId'],
                        'title' => $item['title'],
                        'handle' => $item['handle']
                    ],
                    'image' => ['url' => $item['image']],
                    'selectedOptions' => [['name' => 'Size', 'value' => $item['variantTitle']]]
                ],
                'cost' => [
                    'totalAmount' => ['amount' => (string)$lineTotal, 'currencyCode' => 'INR']
                ]
            ];
        }

        $pricing = self::calculatePricing($lines);

        return [
            'isShopify' => false,
            'id' => 'local-cart',
            'checkoutUrl' => '/checkout',
            'totalQuantity' => $totalQty,
            'subtotal' => (string)$subtotal,
            'total' => (string)$pricing['totalAmount'],
            'formattedSubtotal' => formatPrice($subtotal),
            'formattedTotal' => formatPrice($pricing['totalAmount']),
            'currency' => function_exists('getCurrentCountryData') ? getCurrentCountryData()['currency'] : 'INR',
            'lines' => $lines,
            'pricing' => $pricing
        ];
    }

    /**
     * Authoritative server-side price & product lookup (never trust frontend-submitted prices).
     */
    private static function resolveServerVariant(string $variantId, string $handle = ''): ?array {
        $all = DemoData::getAllProducts();
        foreach ($all as $p) {
            $variants = $p['variants']['nodes'] ?? [];
            foreach ($variants as $v) {
                if (($v['id'] ?? '') === $variantId) {
                    return [
                        'productId'      => $p['id'],
                        'handle'         => $p['handle'],
                        'title'          => $p['rawTitle'] ?? $p['title'],
                        'variantId'      => $v['id'],
                        'variantTitle'   => $v['title'] ?? 'Standard',
                        'price'          => (float)($v['price']['amount'] ?? $p['priceRange']['minVariantPrice']['amount'] ?? 999),
                        'compareAtPrice' => isset($v['compareAtPrice']['amount']) ? (float)$v['compareAtPrice']['amount'] : (isset($p['compareAtPriceRange']['minVariantPrice']['amount']) ? (float)$p['compareAtPriceRange']['minVariantPrice']['amount'] : null),
                        'image'          => $p['featuredImage']['url'] ?? '/public/images/cat-bedsheet-sets.jpg',
                    ];
                }
            }
            if (!empty($handle) && ($p['handle'] ?? '') === $handle) {
                $firstV = $variants[0] ?? [];
                return [
                    'productId'      => $p['id'],
                    'handle'         => $p['handle'],
                    'title'          => $p['rawTitle'] ?? $p['title'],
                    'variantId'      => $firstV['id'] ?? $variantId,
                    'variantTitle'   => $firstV['title'] ?? 'Standard',
                    'price'          => (float)($firstV['price']['amount'] ?? $p['priceRange']['minVariantPrice']['amount'] ?? 999),
                    'compareAtPrice' => isset($p['compareAtPriceRange']['minVariantPrice']['amount']) ? (float)$p['compareAtPriceRange']['minVariantPrice']['amount'] : null,
                    'image'          => $p['featuredImage']['url'] ?? '/public/images/cat-bedsheet-sets.jpg',
                ];
            }
        }
        return null;
    }

    public static function add(string $variantId, int $quantity = 1, array $meta = []): array {
        $quantity = max(1, min(20, $quantity));

        if (isShopifyConfigured()) {
            $cartId = self::getCartId();
            if ($cartId) {
                try {
                    $cart = ShopifyStorefront::addCartLines($cartId, [
                        ['merchandiseId' => $variantId, 'quantity' => $quantity]
                    ]);
                    self::setCartId($cart['id']);
                    return self::get();
                } catch (Exception $e) {
                    // Try creating fresh cart if expired
                    self::clearCartId();
                }
            }

            $cart = ShopifyStorefront::createCart([
                ['merchandiseId' => $variantId, 'quantity' => $quantity]
            ]);
            self::setCartId($cart['id']);
            return self::get();
        }

        // Local Session Cart Fallback (Strictly server-resolved price, never trust $meta['price'])
        if (!isset($_SESSION['local_cart_items'])) {
            $_SESSION['local_cart_items'] = [];
        }

        $serverItem = self::resolveServerVariant($variantId, (string)($meta['handle'] ?? ''));
        if (!$serverItem) {
            throw new Exception('Invalid product or variant ID.');
        }

        $lineId = 'line_' . md5($serverItem['variantId']);

        if (isset($_SESSION['local_cart_items'][$lineId])) {
            $_SESSION['local_cart_items'][$lineId]['quantity'] = min(20, $_SESSION['local_cart_items'][$lineId]['quantity'] + $quantity);
            $_SESSION['local_cart_items'][$lineId]['price'] = $serverItem['price'];
        } else {
            $_SESSION['local_cart_items'][$lineId] = [
                'variantId'      => $serverItem['variantId'],
                'quantity'       => $quantity,
                'title'          => $serverItem['title'],
                'handle'         => $serverItem['handle'],
                'variantTitle'   => $serverItem['variantTitle'],
                'price'          => $serverItem['price'],
                'compareAtPrice' => ($serverItem['compareAtPrice'] ?? 0) > 0 ? $serverItem['compareAtPrice'] : null,
                'image'          => $serverItem['image'],
                'productId'      => $serverItem['productId']
            ];
        }

        return self::get();
    }

    public static function update(string $lineId, int $quantity): array {
        $quantity = min(20, max(0, $quantity));
        if (isShopifyConfigured()) {
            $cartId = self::getCartId();
            if ($cartId) {
                if ($quantity <= 0) {
                    ShopifyStorefront::removeCartLines($cartId, [$lineId]);
                } else {
                    ShopifyStorefront::updateCartLines($cartId, [
                        ['id' => $lineId, 'quantity' => $quantity]
                    ]);
                }
            }
            return self::get();
        }

        if (isset($_SESSION['local_cart_items'][$lineId])) {
            if ($quantity <= 0) {
                unset($_SESSION['local_cart_items'][$lineId]);
            } else {
                $_SESSION['local_cart_items'][$lineId]['quantity'] = $quantity;
            }
        }
        return self::get();
    }

    public static function remove(string $lineId): array {
        if (isShopifyConfigured()) {
            $cartId = self::getCartId();
            if ($cartId) {
                ShopifyStorefront::removeCartLines($cartId, [$lineId]);
            }
            return self::get();
        }

        if (isset($_SESSION['local_cart_items'][$lineId])) {
            unset($_SESSION['local_cart_items'][$lineId]);
        }
        return self::get();
    }

    /**
     * Retrieve Saved for Later items from MySQL customer_saved_for_later table
     */
    public static function getSaved(): array {
        $db = Database::getConnection();
        if ($db) {
            try {
                $email = $_SESSION['customer_email'] ?? null;
                $sessId = session_id();
                if ($email) {
                    $stmt = $db->prepare("SELECT * FROM `customer_saved_for_later` WHERE `customer_email` = :email OR `session_id` = :sess ORDER BY `created_at` DESC");
                    $stmt->execute([':email' => $email, ':sess' => $sessId]);
                } else {
                    $stmt = $db->prepare("SELECT * FROM `customer_saved_for_later` WHERE `session_id` = :sess ORDER BY `created_at` DESC");
                    $stmt->execute([':sess' => $sessId]);
                }
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $saved = [];
                foreach ($rows as $r) {
                    $saved[$r['id']] = [
                        'id' => $r['id'],
                        'variantId' => $r['variant_id'],
                        'productId' => $r['product_id'],
                        'handle' => $r['handle'],
                        'title' => $r['title'],
                        'variantTitle' => $r['variant_title'],
                        'price' => (float)$r['price'],
                        'compareAtPrice' => $r['compare_at_price'] ? (float)$r['compare_at_price'] : null,
                        'quantity' => (int)$r['quantity'],
                        'image' => $r['image_url']
                    ];
                }
                return $saved;
            } catch (\Throwable $e) {}
        }
        return $_SESSION['saved_for_later'] ?? [];
    }

    /**
     * Move line item from Cart to Saved for Later (persisting in MySQL)
     */
    public static function saveForLater(string $lineId): array {
        $cart = self::get();
        $targetItem = null;

        foreach ($cart['lines'] as $line) {
            if ($line['id'] === $lineId) {
                $merch = $line['merchandise'];
                $targetItem = [
                    'variantId' => $merch['id'] ?? $lineId,
                    'variantTitle' => $merch['title'] ?? 'Standard',
                    'title' => $merch['product']['title'] ?? 'Bedding Item',
                    'price' => (float)($merch['price']['amount'] ?? 999),
                    'compareAtPrice' => !empty($merch['compareAtPrice']['amount']) ? (float)$merch['compareAtPrice']['amount'] : null,
                    'quantity' => (int)($line['quantity'] ?? 1),
                    'image' => $merch['image']['url'] ?? '/public/images/cat-bedsheet-sets.jpg',
                    'handle' => $merch['product']['handle'] ?? '',
                    'productId' => $merch['product']['id'] ?? ''
                ];
                break;
            }
        }

        if (!$targetItem && isset($_SESSION['local_cart_items'][$lineId])) {
            $targetItem = $_SESSION['local_cart_items'][$lineId];
        }

        if ($targetItem) {
            $savedId = 'sfl_' . md5($targetItem['variantId'] . '_' . session_id());
            
            // Persist to MySQL
            $db = Database::getConnection();
            if ($db) {
                try {
                    $email = $_SESSION['customer_email'] ?? null;
                    $sessId = session_id();
                    $stmt = $db->prepare("
                        INSERT INTO `customer_saved_for_later` 
                        (`id`, `customer_email`, `session_id`, `variant_id`, `product_id`, `handle`, `title`, `variant_title`, `price`, `compare_at_price`, `quantity`, `image_url`, `created_at`)
                        VALUES (:id, :email, :sess, :variant_id, :product_id, :handle, :title, :variant_title, :price, :compare_price, :qty, :image, NOW())
                        ON DUPLICATE KEY UPDATE `quantity` = VALUES(`quantity`), `price` = VALUES(`price`), `updated_at` = NOW()
                    ");
                    $stmt->execute([
                        ':id' => $savedId,
                        ':email' => $email,
                        ':sess' => $sessId,
                        ':variant_id' => $targetItem['variantId'],
                        ':product_id' => $targetItem['productId'] ?? null,
                        ':handle' => $targetItem['handle'] ?? null,
                        ':title' => $targetItem['title'],
                        ':variant_title' => $targetItem['variantTitle'] ?? null,
                        ':price' => $targetItem['price'],
                        ':compare_price' => $targetItem['compareAtPrice'] ?? null,
                        ':qty' => $targetItem['quantity'],
                        ':image' => $targetItem['image'] ?? null
                    ]);
                } catch (\Throwable $e) {}
            }

            // Sync to session fallback
            if (!isset($_SESSION['saved_for_later'])) {
                $_SESSION['saved_for_later'] = [];
            }
            $_SESSION['saved_for_later'][$savedId] = $targetItem;

            // Remove from cart
            self::remove($lineId);
        }

        return self::get();
    }

    /**
     * Move an item from Saved for Later back into Cart
     */
    public static function moveToCart(string $savedId): array {
        $db = Database::getConnection();
        $item = null;
        if ($db) {
            try {
                $stmt = $db->prepare("SELECT * FROM `customer_saved_for_later` WHERE `id` = :id LIMIT 1");
                $stmt->execute([':id' => $savedId]);
                $r = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($r) {
                    $item = [
                        'variantId' => $r['variant_id'],
                        'productId' => $r['product_id'],
                        'handle' => $r['handle'],
                        'title' => $r['title'],
                        'variantTitle' => $r['variant_title'],
                        'price' => (float)$r['price'],
                        'compareAtPrice' => $r['compare_at_price'] ? (float)$r['compare_at_price'] : null,
                        'quantity' => (int)$r['quantity'],
                        'image' => $r['image_url']
                    ];
                }
            } catch (\Throwable $e) {}
        }
        if (!$item && isset($_SESSION['saved_for_later'][$savedId])) {
            $item = $_SESSION['saved_for_later'][$savedId];
        }

        if ($item) {
            self::add($item['variantId'], (int)($item['quantity'] ?? 1), $item);
            self::removeSaved($savedId);
        }
        return self::get();
    }

    /**
     * Remove an item from Saved for Later
     */
    public static function removeSaved(string $savedId): array {
        $db = Database::getConnection();
        if ($db) {
            try {
                $stmt = $db->prepare("DELETE FROM `customer_saved_for_later` WHERE `id` = :id");
                $stmt->execute([':id' => $savedId]);
            } catch (\Throwable $e) {}
        }
        if (isset($_SESSION['saved_for_later'][$savedId])) {
            unset($_SESSION['saved_for_later'][$savedId]);
        }
        return self::getSaved();
    }

    /**
     * Flipkart-style Centralized Pricing Calculation Logic
     */
    public static function calculatePricing(array $lines): array {
        $originalSubtotal = 0.00;
        $sellingSubtotal = 0.00;
        $totalProductDiscount = 0.00;
        $totalQty = 0;
        $itemsBreakdown = [];

        foreach ($lines as $line) {
            $merch = $line['merchandise'];
            $sellingPrice = (float)($merch['price']['amount'] ?? 999);
            $q = (int)($line['quantity'] ?? 1);
            $totalQty += $q;

            // Genuine original price
            $originalPrice = !empty($merch['compareAtPrice']['amount']) ? (float)$merch['compareAtPrice']['amount'] : null;
            if (!$originalPrice || $originalPrice < $sellingPrice) {
                $originalPrice = $sellingPrice;
            }

            // Per item calculations
            $originalItemTotal = $originalPrice * $q;
            $sellingItemTotal = $sellingPrice * $q;
            $itemProductDiscount = $originalItemTotal - $sellingItemTotal;

            $originalSubtotal += $originalItemTotal;
            $sellingSubtotal += $sellingItemTotal;
            $totalProductDiscount += $itemProductDiscount;

            $itemsBreakdown[$line['id']] = [
                'originalPrice' => $originalPrice,
                'sellingPrice' => $sellingPrice,
                'quantity' => $q,
                'originalItemTotal' => $originalItemTotal,
                'sellingItemTotal' => $sellingItemTotal,
                'productDiscount' => $itemProductDiscount
            ];
        }

        // Coupon Discount: Validated coupon discount calculated by backend
        require_once __DIR__ . '/Coupon.php';
        $appliedCoupon = !empty($lines) && class_exists('Coupon') ? Coupon::getApplied($sellingSubtotal) : null;
        $couponDiscount = $appliedCoupon ? (float)$appliedCoupon['discount'] : 0.00;

        // Platform Fee: Actual configurable platform fee
        $platformFee = (!empty($lines) && defined('PLATFORM_FEE')) ? (float)PLATFORM_FEE : 0.00;

        // Delivery Charges: Actual shipping amount calculated from configured shipping rules or Free Shipping coupon
        $freeShippingThreshold = defined('FREE_SHIPPING_THRESHOLD') ? (float)FREE_SHIPPING_THRESHOLD : 999.00;
        $standardShippingFee = defined('STANDARD_SHIPPING_FEE') ? (float)STANDARD_SHIPPING_FEE : 40.00;
        $hasFreeShipCoupon = !empty($appliedCoupon['free_shipping']);
        $isFreeDelivery = (($freeShippingThreshold > 0 && $sellingSubtotal >= $freeShippingThreshold) || $hasFreeShipCoupon || empty($lines));
        $deliveryCharges = $isFreeDelivery ? 0.00 : $standardShippingFee;

        // Applicable Taxes: Handle taxes correctly and do not charge tax twice
        $taxInclusive = defined('TAX_INCLUSIVE') ? (bool)TAX_INCLUSIVE : true;
        $taxRate = defined('DEFAULT_GST_RATE') ? (float)DEFAULT_GST_RATE : 0.12;

        if ($taxInclusive) {
            // Selling prices already include GST/taxes: no extra tax added to avoid double taxation
            $applicableTaxes = 0.00;
            $embeddedTaxAmount = round($sellingSubtotal - ($sellingSubtotal / (1 + $taxRate)), 2);
        } else {
            // Net taxable amount calculation
            $taxableBase = max(0.00, $sellingSubtotal - $couponDiscount);
            $applicableTaxes = round($taxableBase * $taxRate, 2);
            $embeddedTaxAmount = $applicableTaxes;
        }

        // Final Payable Amount = Selling Subtotal − Coupon Discount + Platform Fee + Delivery Charges + Applicable Taxes
        $finalPayableAmount = max(0.00, $sellingSubtotal - $couponDiscount + $platformFee + $deliveryCharges + $applicableTaxes);

        // Savings = Total Product Discount + Coupon Discount
        $totalSavings = $totalProductDiscount + $couponDiscount;

        return [
            'totalQuantity' => $totalQty,
            'originalSubtotal' => $originalSubtotal,
            'sellingSubtotal' => $sellingSubtotal,
            'productDiscount' => $totalProductDiscount,
            'totalProductDiscount' => $totalProductDiscount,
            'couponDiscount' => $couponDiscount,
            'coupon' => $appliedCoupon,
            'platformFee' => $platformFee,
            'deliveryCharges' => $deliveryCharges,
            'isFreeDelivery' => $isFreeDelivery,
            'standardShippingFee' => $standardShippingFee,
            'applicableTaxes' => $applicableTaxes,
            'embeddedTaxAmount' => $embeddedTaxAmount,
            'taxInclusive' => $taxInclusive,
            'taxRate' => $taxRate,
            'totalAmount' => $finalPayableAmount,
            'finalPayableAmount' => $finalPayableAmount,
            'totalSavings' => $totalSavings,
            'items' => $itemsBreakdown,
            'formatted' => [
                'originalSubtotal' => formatPrice($originalSubtotal),
                'sellingSubtotal' => formatPrice($sellingSubtotal),
                'productDiscount' => formatPrice($totalProductDiscount),
                'totalProductDiscount' => formatPrice($totalProductDiscount),
                'couponDiscount' => formatPrice($couponDiscount),
                'platformFee' => formatPrice($platformFee),
                'deliveryCharges' => $isFreeDelivery ? 'FREE' : formatPrice($deliveryCharges),
                'standardShippingFee' => formatPrice($standardShippingFee),
                'applicableTaxes' => formatPrice($applicableTaxes),
                'embeddedTaxAmount' => formatPrice($embeddedTaxAmount),
                'totalAmount' => formatPrice($finalPayableAmount),
                'finalPayableAmount' => formatPrice($finalPayableAmount),
                'totalSavings' => formatPrice($totalSavings)
            ]
        ];
    }

    public static function getCount(): int {
        $c = self::get();
        return (int)($c['totalQuantity'] ?? 0);
    }
}
