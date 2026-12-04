<?php
/**
 * DreamSheets - Shopify Storefront GraphQL API Client (PHP cURL)
 * Secure Server-Side Integration for Shopify Advanced
 */

require_once __DIR__ . '/../config/config.php';

class ShopifyStorefront {

    /**
     * Execute a GraphQL query or mutation against Shopify Storefront API
     */
    public static function query(string $query, array $variables = []): array {
        if (!isShopifyConfigured()) {
            throw new Exception("Shopify Storefront API is not configured. Set SHOPIFY_STORE_DOMAIN and tokens in .env.");
        }

        $endpoint = 'https://' . SHOPIFY_STORE_DOMAIN . '/api/' . SHOPIFY_API_VERSION . '/graphql.json';

        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
            'User-Agent: DreamSheets-PHP/1.0'
        ];

        // Use private token securely server-side; fallback to public storefront token
        if (!empty(SHOPIFY_STOREFRONT_PRIVATE_TOKEN)) {
            $headers[] = 'Shopify-Storefront-Private-Token: ' . SHOPIFY_STOREFRONT_PRIVATE_TOKEN;
        } elseif (!empty(SHOPIFY_STOREFRONT_PUBLIC_TOKEN)) {
            $headers[] = 'X-Shopify-Storefront-Access-Token: ' . SHOPIFY_STOREFRONT_PUBLIC_TOKEN;
        }

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_POSTFIELDS     => json_encode(['query' => $query, 'variables' => $variables]),
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => false
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
            self::logSecureError("Shopify cURL error: " . $curlError);
            throw new Exception("Shopify connection error: " . $curlError);
        }

        $json = json_decode($response, true);
        if ($httpCode !== 200 || !empty($json['errors'])) {
            $msg = !empty($json['errors']) ? implode('; ', array_column($json['errors'], 'message')) : "HTTP error $httpCode";
            self::logSecureError("Shopify GraphQL error ($httpCode): " . $msg);
            throw new Exception("Shopify Storefront API error: " . $msg);
        }

        return $json['data'] ?? [];
    }

    /**
     * Log errors securely without exposing tokens or credentials
     */
    private static function logSecureError(string $message): void {
        // Redact any possible token occurrence
        if (!empty(SHOPIFY_STOREFRONT_PRIVATE_TOKEN)) {
            $message = str_replace(SHOPIFY_STOREFRONT_PRIVATE_TOKEN, '[REDACTED_PRIVATE_TOKEN]', $message);
        }
        if (!empty(SHOPIFY_STOREFRONT_PUBLIC_TOKEN)) {
            $message = str_replace(SHOPIFY_STOREFRONT_PUBLIC_TOKEN, '[REDACTED_PUBLIC_TOKEN]', $message);
        }
        error_log("[DreamSheets Shopify] " . $message);
    }

    private static string $productFragment = '
        fragment ProductFields on Product {
            id
            handle
            title
            description
            descriptionHtml
            productType
            category {
                id
                name
            }
            vendor
            tags
            availableForSale
            createdAt
            featuredImage {
                url
                altText
            }
            images(first: 8) {
                nodes {
                    url
                    altText
                }
            }
            options {
                id
                name
                values
            }
            priceRange {
                minVariantPrice {
                    amount
                    currencyCode
                }
                maxVariantPrice {
                    amount
                    currencyCode
                }
            }
            compareAtPriceRange {
                minVariantPrice {
                    amount
                    currencyCode
                }
                maxVariantPrice {
                    amount
                    currencyCode
                }
            }
            variants(first: 20) {
                nodes {
                    id
                    title
                    sku
                    availableForSale
                    price {
                        amount
                        currencyCode
                    }
                    compareAtPrice {
                        amount
                        currencyCode
                    }
                    selectedOptions {
                        name
                        value
                    }
                    image {
                        url
                    }
                }
            }
        }
    ';

    private static string $cartFragment = '
        fragment CartFields on Cart {
            id
            checkoutUrl
            totalQuantity
            cost {
                subtotalAmount {
                    amount
                    currencyCode
                }
                totalAmount {
                    amount
                    currencyCode
                }
            }
            lines(first: 50) {
                nodes {
                    id
                    quantity
                    merchandise {
                        ... on ProductVariant {
                            id
                            title
                            price {
                                amount
                                currencyCode
                            }
                            compareAtPrice {
                                amount
                                currencyCode
                            }
                            product {
                                id
                                title
                                handle
                            }
                            image {
                                url
                            }
                            selectedOptions {
                                name
                                value
                            }
                        }
                    }
                    cost {
                        totalAmount {
                            amount
                            currencyCode
                        }
                    }
                }
            }
        }
    ';

    /**
     * Fetch products list with optional query filter
     */
    public static function fetchProducts(int $first = 40, ?string $query = null): array {
        if (!isShopifyConfigured()) {
            return [];
        }
        $gql = self::$productFragment . '
            query GetProducts($first: Int!, $query: String) {
                products(first: $first, query: $query) {
                    nodes {
                        ...ProductFields
                    }
                }
            }
        ';
        $res = self::query($gql, ['first' => $first, 'query' => $query]);
        return $res['products']['nodes'] ?? [];
    }

    /**
     * Fetch a single product by handle
     */
    public static function fetchProductByHandle(string $handle): ?array {
        if (!isShopifyConfigured() || empty($handle)) {
            return null;
        }
        $gql = self::$productFragment . '
            query GetProduct($handle: String!) {
                product(handle: $handle) {
                    ...ProductFields
                }
            }
        ';
        $res = self::query($gql, ['handle' => $handle]);
        return $res['product'] ?? null;
    }

    /**
     * Search products by keyword
     */
    public static function searchProducts(string $searchTerm, int $first = 40): array {
        if (!isShopifyConfigured() || empty($searchTerm)) {
            return [];
        }
        return self::fetchProducts($first, $searchTerm);
    }

    /**
     * Fetch all collections
     */
    public static function fetchCollections(int $first = 15): array {
        if (!isShopifyConfigured()) {
            return [];
        }
        $gql = '
            query GetCollections($first: Int!) {
                collections(first: $first) {
                    nodes {
                        id
                        handle
                        title
                        description
                        image {
                            url
                        }
                        products(first: 250) {
                            nodes {
                                id
                            }
                        }
                    }
                }
            }
        ';
        $res = self::query($gql, ['first' => $first]);
        $cols = $res['collections']['nodes'] ?? [];
        foreach ($cols as &$c) {
            $c['productsCount'] = count($c['products']['nodes'] ?? []);
        }
        return $cols;
    }

    /**
     * Fetch collection by handle with product nodes (supporting collection handle + Shopify product category taxonomy)
     */
    public static function fetchCollectionByHandle(string $handle, int $first = 40): ?array {
        if (!isShopifyConfigured() || empty($handle)) {
            return null;
        }

        $normalized = strtolower($handle);
        $categoryConfigs = [
            'pillowcases' => [
                'handles'       => ['pillowcases', 'pillows', 'pillow-covers'],
                'query'         => 'title:*pillowcase* OR title:*pillow* OR product_type:*pillow*',
                'categoryNames' => ['pillowcases', 'pillows', 'pillow cases', 'pillow covers'],
                'titleKeywords' => ['pillowcase', 'pillow case', 'pillow cover', 'pillow'],
            ],
            'sheet-sets' => [
                'handles'       => ['sheet-sets', 'bedsheets'],
                'query'         => 'title:*sheet* OR product_type:*sheet*',
                'categoryNames' => ['bed sheets', 'sheet sets', 'bedsheets', 'bedding sets'],
                'titleKeywords' => ['bedsheet', 'sheet set', 'sheets'],
            ],
            'duvet-covers' => [
                'handles'       => ['duvet-covers'],
                'query'         => 'title:*duvet* OR product_type:*duvet*',
                'categoryNames' => ['duvet covers', 'duvets'],
                'titleKeywords' => ['duvet'],
            ],
            'linen-bedding' => [
                'handles'       => ['linen-bedding'],
                'query'         => 'title:*linen* OR product_type:*linen* OR tag:linen',
                'categoryNames' => ['linen bedding', 'linen sheets'],
                'titleKeywords' => ['linen'],
            ],
            'kids-bedding' => [
                'handles'       => ['kids-bedding'],
                'query'         => 'title:*kids* OR product_type:*kids* OR tag:kids',
                'categoryNames' => ['kids bedding'],
                'titleKeywords' => ['kids'],
            ],
            // Legacy aliases
            'pillows' => [
                'handles'       => ['pillowcases', 'pillows', 'pillow-covers'],
                'query'         => 'title:*pillowcase* OR title:*pillow* OR product_type:*pillow*',
                'categoryNames' => ['pillowcases', 'pillows', 'pillow cases', 'pillow covers'],
                'titleKeywords' => ['pillowcase', 'pillow case', 'pillow cover', 'pillow'],
            ],
            'pillow-covers' => [
                'handles'       => ['pillowcases', 'pillows', 'pillow-covers'],
                'query'         => 'title:*pillowcase* OR title:*pillow* OR product_type:*pillow*',
                'categoryNames' => ['pillowcases', 'pillows', 'pillow cases', 'pillow covers'],
                'titleKeywords' => ['pillowcase', 'pillow case', 'pillow cover', 'pillow'],
            ],
            'bedsheets' => [
                'handles'       => ['sheet-sets', 'bedsheets'],
                'query'         => 'title:*sheet* OR product_type:*sheet*',
                'categoryNames' => ['bed sheets', 'sheet sets', 'bedsheets', 'bedding sets'],
                'titleKeywords' => ['bedsheet', 'sheet set', 'sheets'],
            ],
        ];

        $config = $categoryConfigs[$normalized] ?? null;
        $candidates = $config['handles'] ?? [$normalized];
        $categoryQuery = $config['query'] ?? null;

        $gql = self::$productFragment . '
            query GetCollectionAndCategory($handle: String!, $first: Int!, $categoryQuery: String) {
                collection(handle: $handle) {
                    id
                    handle
                    title
                    description
                    image {
                        url
                    }
                    products(first: $first) {
                        nodes {
                            ...ProductFields
                        }
                    }
                }
                categoryProducts: products(first: $first, query: $categoryQuery) {
                    nodes {
                        ...ProductFields
                    }
                }
            }
        ';

        foreach ($candidates as $cand) {
            try {
                $vars = ['handle' => $cand, 'first' => $first, 'categoryQuery' => $categoryQuery];
                $res = self::query($gql, $vars);
                $col = $res['collection'] ?? null;
                $colNodes = $col['products']['nodes'] ?? [];
                $catNodes = $res['categoryProducts']['nodes'] ?? [];

                $allCandidates = array_merge($colNodes, $catNodes);
                $uniqueNodes = [];
                $seenIds = [];

                foreach ($allCandidates as $node) {
                    $pid = $node['id'];
                    if (!isset($seenIds[$pid])) {
                        $seenIds[$pid] = true;

                        if ($config) {
                            $catName = strtolower($node['category']['name'] ?? '');
                            $pTitle = strtolower($node['title'] ?? '');
                            $pType = strtolower($node['productType'] ?? '');

                            // Strict cross-contamination guards:
                            if ($normalized === 'pillowcases' || $normalized === 'pillows' || $normalized === 'pillow-covers') {
                                if (strpos($catName, 'bed sheet') !== false || (strpos($pTitle, 'bedsheet') !== false && strpos($pTitle, 'pillow') === false && strpos($catName, 'pillow') === false)) {
                                    continue;
                                }
                            }
                            if ($normalized === 'sheet-sets' || $normalized === 'bedsheets') {
                                if (strpos($catName, 'pillow') !== false || (strpos($pTitle, 'pillowcase') !== false && strpos($pTitle, 'sheet') === false)) {
                                    continue;
                                }
                            }

                            $matchesCat = false;
                            foreach ($config['categoryNames'] as $cn) {
                                if (strpos($catName, $cn) !== false || strpos($pType, $cn) !== false) {
                                    $matchesCat = true;
                                    break;
                                }
                            }

                            $matchesTitle = false;
                            foreach ($config['titleKeywords'] as $tk) {
                                if (strpos($pTitle, $tk) !== false) {
                                    $matchesTitle = true;
                                    break;
                                }
                            }

                            $inCol = false;
                            foreach ($colNodes as $cn) {
                                if ($cn['id'] === $pid) {
                                    $inCol = true;
                                    break;
                                }
                            }

                            if ($matchesCat || $matchesTitle || $inCol) {
                                $uniqueNodes[] = $node;
                            }
                        } else {
                            $uniqueNodes[] = $node;
                        }
                    }
                }

                if ($col || !empty($uniqueNodes)) {
                    $resultCol = $col ?? [
                        'id' => "cat-{$normalized}",
                        'handle' => $normalized,
                        'title' => ucwords(str_replace('-', ' ', $handle)),
                        'description' => '',
                        'image' => null,
                    ];
                    $resultCol['products']['nodes'] = $uniqueNodes;
                    $resultCol['productsCount'] = count($uniqueNodes);
                    return $resultCol;
                }
            } catch (\Throwable $e) {
                error_log("[ShopifyStorefront] fetchCollectionByHandle error: " . $e->getMessage());
            }
        }

        return null;
    }

    /**
     * Cart: Create new cart with line items and storefront return attributes.
     * Note: Custom attributes (return_to, storefront_url) are attached to the cart
     * so downstream checkout extensions/webhooks preserve custom DreamSheets return navigation.
     */
    public static function createCart(array $lines = [], array $customAttributes = []): array {
        $appUrl = defined('NEXT_PUBLIC_APP_URL') ? NEXT_PUBLIC_APP_URL : (defined('SITE_URL') ? SITE_URL : (defined('APP_URL') ? APP_URL : 'http://localhost:3000'));
        $defaultAttributes = [
            ['key' => 'return_to', 'value' => $appUrl . '/cart'],
            ['key' => 'cancel_url', 'value' => $appUrl . '/cart'],
            ['key' => 'storefront_url', 'value' => $appUrl],
            ['key' => 'storefront_name', 'value' => 'DreamSheets Headless']
        ];
        $attributes = array_merge($defaultAttributes, $customAttributes);

        $gql = self::$cartFragment . '
            mutation CartCreate($input: CartInput!) {
                cartCreate(input: $input) {
                    cart {
                        ...CartFields
                    }
                    userErrors {
                        field
                        message
                    }
                }
            }
        ';
        $res = self::query($gql, ['input' => [
            'lines' => $lines,
            'attributes' => $attributes
        ]]);
        if (!empty($res['cartCreate']['userErrors'])) {
            throw new Exception($res['cartCreate']['userErrors'][0]['message']);
        }
        return $res['cartCreate']['cart'];
    }

    /**
     * Cart: Retrieve cart by cartId
     */
    public static function getCart(string $cartId): ?array {
        if (empty($cartId)) return null;
        $gql = self::$cartFragment . '
            query GetCart($cartId: ID!) {
                cart(id: $cartId) {
                    ...CartFields
                }
            }
        ';
        $res = self::query($gql, ['cartId' => $cartId]);
        return $res['cart'] ?? null;
    }

    /**
     * Cart: Add lines to existing cart
     */
    public static function addCartLines(string $cartId, array $lines): array {
        $gql = self::$cartFragment . '
            mutation CartLinesAdd($cartId: ID!, $lines: [CartLineInput!]!) {
                cartLinesAdd(cartId: $cartId, lines: $lines) {
                    cart {
                        ...CartFields
                    }
                    userErrors {
                        field
                        message
                    }
                }
            }
        ';
        $res = self::query($gql, ['cartId' => $cartId, 'lines' => $lines]);
        if (!empty($res['cartLinesAdd']['userErrors'])) {
            throw new Exception($res['cartLinesAdd']['userErrors'][0]['message']);
        }
        return $res['cartLinesAdd']['cart'];
    }

    /**
     * Cart: Update lines in existing cart
     */
    public static function updateCartLines(string $cartId, array $lines): array {
        $gql = self::$cartFragment . '
            mutation CartLinesUpdate($cartId: ID!, $lines: [CartLineUpdateInput!]!) {
                cartLinesUpdate(cartId: $cartId, lines: $lines) {
                    cart {
                        ...CartFields
                    }
                    userErrors {
                        field
                        message
                    }
                }
            }
        ';
        $res = self::query($gql, ['cartId' => $cartId, 'lines' => $lines]);
        if (!empty($res['cartLinesUpdate']['userErrors'])) {
            throw new Exception($res['cartLinesUpdate']['userErrors'][0]['message']);
        }
        return $res['cartLinesUpdate']['cart'];
    }

    /**
     * Cart: Remove lines from cart
     */
    public static function removeCartLines(string $cartId, array $lineIds): array {
        $gql = self::$cartFragment . '
            mutation CartLinesRemove($cartId: ID!, $lineIds: [ID!]!) {
                cartLinesRemove(cartId: $cartId, lineIds: $lineIds) {
                    cart {
                        ...CartFields
                    }
                    userErrors {
                        field
                        message
                    }
                }
            }
        ';
        $res = self::query($gql, ['cartId' => $cartId, 'lineIds' => $lineIds]);
        if (!empty($res['cartLinesRemove']['userErrors'])) {
            throw new Exception($res['cartLinesRemove']['userErrors'][0]['message']);
        }
        return $res['cartLinesRemove']['cart'];
    }
}
