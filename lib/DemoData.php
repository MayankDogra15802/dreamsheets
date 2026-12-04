<?php
/**
 * DreamSheets - Demo Data Provider for Categories & Products (PHP)
 * Used only when Shopify Storefront API credentials are not yet set.
 */

require_once __DIR__ . '/../config/database.php';
if (file_exists(__DIR__ . '/Catalog.php')) {
    require_once __DIR__ . '/Catalog.php';
}

class DemoData {
    public static function getCategories(): array {
        $countFor = function(string $slug, int $fallback): int {
            if (class_exists('Catalog')) {
                $r = Catalog::filterCollection($slug, ['show' => 48]);
                return (int)($r['totalCount'] ?? count($r['products'] ?? []));
            }
            return $fallback;
        };
        return [
            [
                'handle' => 'double-bed',
                'name' => 'Double Bed',
                'productCount' => $countFor('double-bed', 5),
                'image' => '/public/images/cat-bedsheet-sets.jpg',
                'href' => '/collections/double-bed'
            ],
            [
                'handle' => 'single-bedsheet',
                'name' => 'Single Bedsheet',
                'productCount' => $countFor('single-bedsheet', 2),
                'image' => '/public/images/promo-luxury-sheets.jpg',
                'href' => '/collections/single-bedsheet'
            ],
            [
                'handle' => 'kids-bedsheet',
                'name' => 'Kids Bedsheet',
                'productCount' => $countFor('kids-bedsheet', 3),
                'image' => '/public/images/cat-kids.jpg',
                'href' => '/collections/kids-bedsheet'
            ],
            [
                'handle' => 'dewan-set',
                'name' => 'Dewan Set',
                'productCount' => $countFor('dewan-set', 2),
                'image' => '/public/images/cat-dewan-set.jpg',
                'href' => '/collections/dewan-set'
            ],
            [
                'handle' => 'dohar-blanket',
                'name' => 'Dohar / Blanket',
                'productCount' => $countFor('dohar-blanket', 3),
                'image' => '/public/images/cat-dohar.jpg',
                'href' => '/collections/dohar-blanket'
            ],
            [
                'handle' => 'quilts-razai',
                'name' => 'Quilts / Razai',
                'productCount' => $countFor('quilts-razai', 2),
                'image' => '/public/images/cat-razai.jpg',
                'href' => '/collections/quilts-razai'
            ],
            [
                'handle' => 'top-sheet',
                'name' => 'Top Sheet',
                'productCount' => $countFor('top-sheet', 2),
                'image' => '/public/images/promo-linen-sheets.jpg',
                'href' => '/collections/top-sheet'
            ],
            [
                'handle' => 'cushion-pillow-cover',
                'name' => 'Cushion & Pillow Cover',
                'productCount' => $countFor('cushion-pillow-cover', 4),
                'image' => '/public/images/cat-pillow-covers.jpg',
                'href' => '/collections/cushion-pillow-cover'
            ],
            [
                'handle' => 'cushion-pillow',
                'name' => 'Cushion & Pillow',
                'productCount' => $countFor('cushion-pillow', 2),
                'image' => '/public/images/cat-pillow.jpg',
                'href' => '/collections/cushion-pillow'
            ],
            [
                'handle' => 'towels-napkins',
                'name' => 'Towels & Napkins',
                'productCount' => $countFor('towels-napkins', 3),
                'image' => '/public/images/cat-towels.jpg',
                'href' => '/collections/towels-napkins'
            ],
            [
                'handle' => 'doormats',
                'name' => 'Doormats',
                'productCount' => $countFor('doormats', 2),
                'image' => '/public/images/cat-doormats.jpg',
                'href' => '/collections/doormats'
            ],
            [
                'handle' => 'curtains',
                'name' => 'Curtains',
                'productCount' => $countFor('curtains', 2),
                'image' => '/public/images/cat-curtains.jpg',
                'href' => '/collections/curtains'
            ],
        ];
    }

    private static function makeProduct(string $id, string $handle, string $title, string $type, string $fabric, string $price, ?string $compareAt, string $image): array {
        $locTitle = function_exists('t_product_title') ? t_product_title($title) : $title;
        $locFabric = function_exists('t_fabric') ? t_fabric($fabric) : $fabric;

        $sizes = ['Double', 'Queen', 'King'];
        $variants = [];
        foreach ($sizes as $idx => $s) {
            $locSize = function_exists('t_size') ? t_size($s) : $s;
            $variants[] = [
                'id' => "demo-var-{$id}-{$idx}",
                'title' => $locSize,
                'sku' => "DS-DEMO-{$id}-" . ($idx + 1),
                'availableForSale' => true,
                'price' => ['amount' => $price, 'currencyCode' => 'INR'],
                'compareAtPrice' => $compareAt ? ['amount' => $compareAt, 'currencyCode' => 'INR'] : null,
                'selectedOptions' => [['name' => 'Size', 'value' => $locSize]],
                'image' => ['url' => $image]
            ];
        }

        $desc = function_exists('t') ? sprintf(t('product_desc_template', 'Crafted from breathable %s, this %s delivers cloud-soft comfort, durable weaving, and everyday luxury to transform your sleeping experience.'), $locFabric, $locTitle) : "Crafted from breathable {$locFabric}, this {$locTitle} delivers cloud-soft comfort, durable weaving, and everyday luxury to transform your sleeping experience.";

        return [
            'id' => "demo-prod-{$id}",
            'handle' => $handle,
            'title' => $locTitle,
            'rawTitle' => $title,
            'productType' => $type,
            'vendor' => 'DreamSheets',
            'fabric' => $locFabric,
            'rawFabric' => $fabric,
            'availableForSale' => true,
            'featuredImage' => ['url' => $image, 'altText' => $locTitle],
            'images' => [
                'nodes' => [
                    ['url' => $image, 'altText' => $locTitle],
                    ['url' => '/public/images/hero-bedroom.jpg', 'altText' => "$locTitle Room Setting"],
                    ['url' => '/public/images/promo-luxury-sheets.jpg', 'altText' => "$locTitle Folded Set"]
                ]
            ],
            'options' => [
                ['id' => 'opt-size', 'name' => 'Size', 'values' => $sizes]
            ],
            'variants' => ['nodes' => $variants],
            'priceRange' => [
                'minVariantPrice' => ['amount' => $price, 'currencyCode' => 'INR']
            ],
            'compareAtPriceRange' => [
                'minVariantPrice' => ['amount' => $compareAt ?? $price, 'currencyCode' => 'INR']
            ],
            'description' => $desc,
            'descriptionHtml' => "<p>{$desc}</p>"
        ];
    }

    public static function getBestsellingBedsheets(): array {
        return [
            self::makeProduct('bs1', 'floral-cotton-bedsheet', 'Floral Cotton Bedsheet', 'Double Bed', '100% Cotton', '999', '1399', '/public/images/cat-bedsheet-sets.jpg'),
            self::makeProduct('bs2', 'premium-white-cotton-bedsheet', 'Premium White Cotton Bedsheet', 'Double Bed', 'Combed Cotton', '1199', '1599', '/public/images/hero-bedroom.jpg'),
            self::makeProduct('bs3', 'luxury-beige-bedsheet-set', 'Luxury Beige Bedsheet Set', 'Double Bed', 'Cotton Sateen', '1499', '1999', '/public/images/promo-luxury-sheets.jpg'),
            self::makeProduct('bs4', 'royal-blue-printed-bedsheet', 'Royal Blue Printed Bedsheet', 'Double Bed', 'Cotton Percale', '899', '1199', '/public/images/cat-pillow-covers.jpg'),
            self::makeProduct('bs5', 'elegant-floral-bedsheet', 'Elegant Floral Bedsheet', 'Double Bed', 'Organic Cotton', '1299', '1699', '/public/images/cat-dohar.jpg'),
            self::makeProduct('bs6', 'pure-cotton-single-bedsheet', 'Pure Cotton Single Bedsheet', 'Single Bedsheet', 'Pure Cotton', '899', '1199', '/public/images/cat-bedsheet-sets.jpg'),
        ];
    }

    public static function getPillowcases(): array {
        return [
            self::makeProduct('pc1', 'premium-cotton-pillowcase-set', 'Premium Cotton Pillowcase Set', 'Cushion & Pillow Cover', 'Cotton Percale', '599', '799', '/public/images/cat-pillow-covers.jpg'),
            self::makeProduct('pc2', 'satin-finish-pillowcases', 'Satin Finish Pillowcases', 'Cushion & Pillow Cover', 'Cotton Sateen', '699', '899', '/public/images/cat-pillow.jpg'),
            self::makeProduct('pc3', 'printed-pillowcase-pair', 'Printed Pillowcase Pair', 'Cushion & Pillow Cover', 'Pure Cotton', '549', '749', '/public/images/cat-pillow-covers.jpg'),
        ];
    }

    public static function getKidsBedding(): array {
        return [
            self::makeProduct('kb1', 'cartoon-printed-kids-bedsheet', 'Cartoon Printed Kids Bedsheet', 'Kids Bedsheet', 'Organic Cotton', '849', '1099', '/public/images/cat-kids.jpg'),
            self::makeProduct('kb2', 'colourful-star-kids-bedsheet', 'Colourful Star Kids Bedding', 'Kids Bedsheet', 'Soft Cotton', '949', '1249', '/public/images/cat-kids.jpg'),
            self::makeProduct('kb3', 'cute-animal-print-bedsheet', 'Cute Animal Print Bedsheet', 'Kids Bedsheet', 'Combed Cotton', '899', '1149', '/public/images/cat-bedsheet-sets.jpg'),
        ];
    }

    public static function getAllProducts(): array {
        if (class_exists('Catalog')) {
            $dbProducts = Catalog::getAllProducts(false);
            if (!empty($dbProducts)) {
                return $dbProducts;
            }
        }
        return array_merge(
            self::getBestsellingBedsheets(),
            self::getPillowcases(),
            self::getKidsBedding()
        );
    }

    public static function findByHandle(string $handle): ?array {
        if (class_exists('Catalog')) {
            $found = Catalog::findByHandle($handle);
            if ($found) {
                return $found;
            }
        }
        foreach (self::getAllProducts() as $p) {
            if ($p['handle'] === $handle) {
                return $p;
            }
        }
        return null;
    }
}
