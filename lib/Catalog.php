<?php
/**
 * DreamSheets - Database-Backed Product Catalog, Multi-Attribute Filters,
 * Color/Design Grouping & Reviews Engine.
 */

class Catalog {
    /**
     * Master Category & Attribute Taxonomy (Grouped like LayersIndia + Trident).
     */
    public static function getCategoryDefinitions(): array {
        return [
            'double-bed' => [
                'name' => 'Double Bed',
                'group' => 'Bedsheets',
                'description' => 'Discover breathable Double, Queen & King bedsheets crafted in 100% Cotton, Glaze Cotton, Woolen, and Synthetic weaves across Flat, Fitted, and Elasticated styles.',
                'fabrics' => ['Cotton', 'Glaze Cotton', 'Woolen', 'Synthetic', 'Long-Staple Cotton', 'Combed Cotton'],
                'sizes' => ['Double', 'Queen', 'King'],
                'types' => ['Flat', 'Fitted', 'Elasticated'],
            ],
            'single-bedsheet' => [
                'name' => 'Single Bedsheet',
                'group' => 'Bedsheets',
                'description' => 'Soft, durable Single bedsheet sets designed for everyday comfort in Cotton, Glaze Cotton, Woolen, and Synthetic finishes.',
                'fabrics' => ['Cotton', 'Glaze Cotton', 'Woolen', 'Synthetic'],
                'sizes' => ['Single'],
                'types' => ['Flat', 'Fitted', 'Elasticated'],
            ],
            'kids-bedsheet' => [
                'name' => 'Kids Bedsheet',
                'group' => 'Bedsheets',
                'description' => 'Playful, skin-friendly Kids bedsheets in vibrant cartoon and pastel prints, available in Single & Double sizes with Flat or Fitted options.',
                'fabrics' => ['Organic Cotton', 'Soft Cotton', 'Combed Cotton', 'Glaze Cotton'],
                'sizes' => ['Single', 'Double'],
                'types' => ['Flat', 'Fitted', 'Elasticated'],
            ],
            'dewan-set' => [
                'name' => 'Dewan Set',
                'group' => 'Bedsheets',
                'description' => 'Complete matching Dewan Sets with coordinated bolster & cushion covers to elevate your living room seating.',
                'fabrics' => ['Cotton', 'Glaze Cotton', 'Velvet', 'Polyester'],
                'sizes' => ['Standard Dewan (6pc/8pc)'],
                'types' => ['Dewan Set'],
            ],
            'comforter' => [
                'name' => 'Comforter',
                'group' => 'Top of Bed',
                'description' => 'Experience cozy warmth and peaceful sleep with soft reversible comforters from DreamSheets. Designed for all-season comfort with breathable cotton & microfibre layers in Single and Double sizes.',
                'fabrics' => ['100% Cotton', 'Cotton', 'Polyester', 'Microfibre'],
                'sizes' => ['Single', 'Double'],
                'types' => ['Comforter', 'Reversible Comforter'],
            ],
            'dohar-blanket' => [
                'name' => 'Dohar / Blanket',
                'group' => 'Top of Bed',
                'description' => 'Lightweight Cotton Dohars, Polyester Dohars, and AC Blankets tailored for cool comfort across Single and Double beds.',
                'fabrics' => ['Cotton', 'Polyester', 'Microfibre', 'Flannel'],
                'sizes' => ['Single', 'Double'],
                'types' => ['AC Blanket', 'Cotton Dohar', 'Polyester Dohar'],
            ],
            'quilts-razai' => [
                'name' => 'Quilts / Razai',
                'group' => 'Top of Bed',
                'description' => 'Warm, cloud-soft Jaipuri Razais and winter quilts crafted for snug insulation in Single and Double sizes.',
                'fabrics' => ['Cotton', 'Jaipuri Cotton', 'Velvet', 'Microfibre'],
                'sizes' => ['Single', 'Double'],
                'types' => ['Jaipuri Razai', 'Heavy Quilt', 'AC Quilt'],
            ],
            'top-sheet' => [
                'name' => 'Top Sheet',
                'group' => 'Top of Bed',
                'description' => 'Crisp, breathable Top Sheets in Single and Double sizes for effortless layering throughout the year.',
                'fabrics' => ['Cotton', 'Glaze Cotton', 'Synthetic'],
                'sizes' => ['Single', 'Double'],
                'types' => ['Top Sheet'],
            ],
            'cushion-pillow-cover' => [
                'name' => 'Cushion & Pillow Cover',
                'group' => 'Cushions & Pillows',
                'description' => 'Tailored Cushion & Pillow Covers in Small, Medium, and Large sizes with Button, Flaps, Chained, and Velcro closures for daily and festive decor.',
                'fabrics' => ['Cotton Percale', 'Cotton Sateen', 'Pure Cotton', 'Silk Blend', 'Velvet'],
                'sizes' => ['Small', 'Medium', 'Large'],
                'types' => ['Button', 'Flaps', 'Chained', 'Velcro'],
            ],
            'cushion-pillow' => [
                'name' => 'Cushion & Pillow',
                'group' => 'Cushions & Pillows',
                'description' => 'Plush Compressed and Expanded Cushions & Pillows engineered for neck support and lasting loft.',
                'fabrics' => ['Microfibre', 'Cotton Shell', 'Memory Foam'],
                'sizes' => ['Small', 'Medium', 'Large', 'Standard'],
                'types' => ['Compressed', 'Expanded'],
            ],
            'towels-napkins' => [
                'name' => 'Towels & Napkins',
                'group' => 'Bath & Home',
                'description' => 'Ultra-absorbent Hand Towels, Bath Towels, and Multi-Piece Towel Combo Sets in pure combed cotton.',
                'fabrics' => ['100% Cotton', 'Bamboo Cotton', 'Terry Cotton'],
                'sizes' => ['Hand Towel', 'Bath Towel', 'Combo Set'],
                'types' => ['Hand', 'Bathing', 'Set / Combo (Small + Big)'],
            ],
            'doormats' => [
                'name' => 'Doormats',
                'group' => 'Bath & Home',
                'description' => 'Durable, anti-slip Doormats in printed, tufted, and woven patterns for every entryway.',
                'fabrics' => ['Cotton', 'Microfibre', 'Coir', 'Anti-Slip'],
                'sizes' => ['Small', 'Standard', 'Large'],
                'types' => ['Anti-Slip', 'Tufted'],
            ],
            'curtains' => [
                'name' => 'Curtains',
                'group' => 'Bath & Home',
                'description' => 'Elegant Window and Door Curtains in cotton, polyester, and blackout fabrics across solid and printed patterns.',
                'fabrics' => ['Cotton', 'Polyester', 'Blackout', 'Velvet'],
                'sizes' => ['5 ft (Window)', '7 ft (Door)', '9 ft (Long Door)'],
                'types' => ['Eyelet', 'Pleated'],
            ],
        ];
    }

    public static function getColourSwatches(): array {
        return [
            'Blue'   => '#2563EB',
            'Brown'  => '#7C5343',
            'Cream'  => '#F5E9C8',
            'Beige'  => '#E2D4B7',
            'Green'  => '#16A34A',
            'Grey'   => '#9CA3AF',
            'Orange' => '#F97316',
            'Peach'  => '#F6A5A2',
            'Pink'   => '#EC4899',
            'Purple' => '#7E22CE',
            'Red'    => '#DC2626',
            'White'  => '#FFFFFF',
        ];
    }

    public static function getCategoryDescription(string $slug): string {
        try {
            if (class_exists('Database')) {
                $db = Database::getConnection();
                if ($db) {
                    $stmt = $db->prepare("SELECT description FROM category_pages WHERE slug = :s LIMIT 1");
                    $stmt->execute([':s' => $slug]);
                    $val = $stmt->fetchColumn();
                    if (is_string($val) && trim($val) !== '') {
                        return $val;
                    }
                }
            }
        } catch (\Throwable $e) {}

        $defs = self::getCategoryDefinitions();
        if (isset($defs[$slug]['description'])) {
            return $defs[$slug]['description'];
        }
        return 'Explore thoughtfully woven DreamSheets home textiles, crafted for everyday comfort across Indian homes.';
    }

    public static function mapHandleToCategories(string $handle): array {
        $map = [
            'bedsheets'     => ['double-bed', 'single-bedsheet', 'kids-bedsheet', 'dewan-set'],
            'sheet-sets'    => ['double-bed', 'single-bedsheet'],
            'top-of-bed'    => ['comforter', 'dohar-blanket', 'quilts-razai', 'top-sheet'],
            'pillows'       => ['cushion-pillow-cover', 'cushion-pillow'],
            'pillowcases'   => ['cushion-pillow-cover', 'cushion-pillow'],
            'pillow-covers' => ['cushion-pillow-cover'],
            'kids-bedding'  => ['kids-bedsheet'],
            'bath-home'     => ['towels-napkins', 'doormats', 'curtains'],
        ];
        if (isset($map[$handle])) {
            return $map[$handle];
        }
        $defs = self::getCategoryDefinitions();
        return isset($defs[$handle]) ? [$handle] : [];
    }

    public static function rowToProduct(array $r): array {
        $id = (string)$r['id'];
        $title = (string)$r['title'];
        $price = (string)(float)$r['price'];
        $compare = ($r['compare_at_price'] !== null && (float)$r['compare_at_price'] > 0) ? (string)(float)$r['compare_at_price'] : null;
        $img = (string)($r['image_url'] ?: '/public/images/cat-bedsheet-sets.jpg');
        $rawSize = trim((string)($r['size'] ?? 'Double'));
        $sizes = array_values(array_filter(array_map('trim', explode(',', $rawSize)))) ?: ['Standard'];

        $variants = [];
        foreach ($sizes as $idx => $sz) {
            $variants[] = [
                'id' => "ds-var-{$id}-{$idx}",
                'title' => $sz,
                'sku' => 'DS-' . strtoupper(substr(md5($id), 0, 6)) . '-' . ($idx + 1),
                'availableForSale' => ($r['status'] ?? 'active') === 'active',
                'price' => ['amount' => $price, 'currencyCode' => 'INR'],
                'compareAtPrice' => $compare ? ['amount' => $compare, 'currencyCode' => 'INR'] : null,
                'selectedOptions' => [['name' => 'Size', 'value' => $sz]],
                'image' => ['url' => $img],
            ];
        }

        $colorVars = [];
        if (!empty($r['color_variants_json'])) {
            $decoded = json_decode((string)$r['color_variants_json'], true);
            if (is_array($decoded)) $colorVars = $decoded;
        }

        return [
            'id' => $id,
            'handle' => (string)$r['handle'],
            'title' => $title,
            'rawTitle' => $title,
            'productType' => (string)($r['category'] ?? 'Bedding'),
            'categorySlug' => (string)($r['category_slug'] ?? 'double-bed'),
            'groupKey' => (string)($r['group_key'] ?? ''),
            'colorVariants' => $colorVars,
            'fabric' => (string)($r['fabric'] ?? '100% Cotton'),
            'rawFabric' => (string)($r['fabric'] ?? '100% Cotton'),
            'size' => $rawSize,
            'pattern' => (string)($r['pattern'] ?? 'Printed'),
            'subType' => (string)($r['sub_type'] ?? 'Flat'),
            'colour' => (string)($r['colour'] ?? 'Cream'),
            'occasion' => (string)($r['occasion'] ?? ''),
            'purpose' => (string)($r['purpose'] ?? ''),
            'closureType' => (string)($r['closure_type'] ?? ''),
            'weight' => (string)($r['weight'] ?? '0.80 kg'),
            'threadCount' => (string)($r['thread_count'] ?? '144 TC'),
            'packContains' => (string)($r['pack_contains'] ?? '1 Unit'),
            'dimensions' => (string)($r['dimensions'] ?? 'Standard Dimensions'),
            'washCare' => (string)($r['wash_care'] ?? 'Machine wash cold on gentle cycle with mild detergent. Tumble dry low or line dry in shade. Do not bleach.'),
            'manufacturingDetails' => (string)($r['manufacturing_details'] ?? 'Manufactured & Packed by DreamSheets Home Furnishings, Faridabad, Haryana 121010, India.'),
            'description' => (string)($r['description'] ?? ''),
            'descriptionHtml' => '<p>' . nl2br(htmlspecialchars((string)($r['description'] ?? ''))) . '</p>',
            'createdAt' => (string)($r['created_at'] ?? ''),
            'availableForSale' => ($r['status'] ?? 'active') === 'active',
            'priceRange' => ['minVariantPrice' => ['amount' => $price, 'currencyCode' => 'INR']],
            'compareAtPriceRange' => ['minVariantPrice' => ['amount' => $compare ?? $price, 'currencyCode' => 'INR']],
            'featuredImage' => ['url' => $img, 'altText' => $title],
            'images' => ['nodes' => [['url' => $img, 'altText' => $title]]],
            'variants' => ['nodes' => $variants],
        ];
    }

    public static function getAllProducts(bool $includeInactive = false): array {
        try {
            if (class_exists('Database')) {
                $db = Database::getConnection();
                if ($db) {
                    $sql = $includeInactive
                        ? "SELECT * FROM products ORDER BY created_at DESC"
                        : "SELECT * FROM products WHERE status = 'active' ORDER BY created_at DESC";
                    $rows = $db->query($sql)->fetchAll();
                    if (!empty($rows)) {
                        return array_map([self::class, 'rowToProduct'], $rows);
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log('[DreamSheets Catalog] DB fetch error: ' . $e->getMessage());
        }
        return [];
    }

    public static function findByHandle(string $handle): ?array {
        try {
            if (class_exists('Database')) {
                $db = Database::getConnection();
                if ($db) {
                    $stmt = $db->prepare("SELECT * FROM products WHERE handle = :h AND status = 'active' LIMIT 1");
                    $stmt->execute([':h' => $handle]);
                    $row = $stmt->fetch();
                    if ($row) {
                        return self::rowToProduct($row);
                    }
                }
            }
        } catch (\Throwable $e) {}
        return null;
    }

    /**
     * Find Color/Design siblings sharing the same `group_key` so customers can click photo swatches!
     */
    public static function getGroupSiblings(array $product): array {
        $gk = trim((string)($product['groupKey'] ?? ''));
        if ($gk === '') return [];
        try {
            if (class_exists('Database')) {
                $db = Database::getConnection();
                if ($db) {
                    $stmt = $db->prepare("SELECT * FROM products WHERE group_key = :gk AND status = 'active' ORDER BY created_at ASC");
                    $stmt->execute([':gk' => $gk]);
                    $rows = $stmt->fetchAll();
                    if (count($rows) > 1) {
                        return array_map([self::class, 'rowToProduct'], $rows);
                    }
                }
            }
        } catch (\Throwable $e) {}
        return [];
    }

    public static function filterCollection(string $handle, array $query): array {
        $all = self::getAllProducts(false);
        if (empty($all) && class_exists('DemoData')) {
            $all = DemoData::getAllProducts();
        }

        $catSlugs = self::mapHandleToCategories($handle);
        if ($handle !== 'all' && !empty($catSlugs)) {
            $scoped = array_values(array_filter($all, function($p) use ($catSlugs) {
                $pSlug = $p['categorySlug'] ?? '';
                return in_array($pSlug, $catSlugs, true);
            }));
        } else {
            $scoped = $all;
        }

        $facets = [
            'size' => [], 'fabric' => [], 'pattern' => [],
            'subType' => [], 'colour' => [], 'occasion' => [], 'purpose' => [],
        ];
        foreach ($scoped as $p) {
            foreach (['fabric', 'pattern', 'subType', 'colour', 'occasion', 'purpose'] as $fk) {
                $val = trim((string)($p[$fk] ?? ''));
                if ($val !== '') $facets[$fk][$val] = ($facets[$fk][$val] ?? 0) + 1;
            }
            $sizes = array_filter(array_map('trim', explode(',', (string)($p['size'] ?? ''))));
            foreach ($sizes as $sz) {
                $facets['size'][$sz] = ($facets['size'][$sz] ?? 0) + 1;
            }
        }

        $search = strtolower(trim((string)($query['q'] ?? '')));
        $minPrice = isset($query['min_price']) && $query['min_price'] !== '' ? (float)$query['min_price'] : null;
        $maxPrice = isset($query['max_price']) && $query['max_price'] !== '' ? (float)$query['max_price'] : null;
        $selSizes = array_filter((array)($query['size'] ?? []));
        $selFabrics = array_filter((array)($query['fabric'] ?? []));
        $selPatterns = array_filter((array)($query['pattern'] ?? []));
        $selTypes = array_filter((array)($query['type'] ?? []));
        $selColours = array_filter((array)($query['colour'] ?? []));
        $selOccasions = array_filter((array)($query['occasion'] ?? []));
        $selPurposes = array_filter((array)($query['purpose'] ?? []));

        $filtered = array_values(array_filter($scoped, function($p) use (
            $search, $minPrice, $maxPrice, $selSizes, $selFabrics, $selPatterns, $selTypes, $selColours, $selOccasions, $selPurposes
        ) {
            if ($search !== '') {
                $hay = strtolower(($p['title'] ?? '') . ' ' . ($p['fabric'] ?? '') . ' ' . ($p['pattern'] ?? '') . ' ' . ($p['colour'] ?? '') . ' ' . ($p['productType'] ?? ''));
                if (strpos($hay, $search) === false) return false;
            }
            $price = (float)($p['priceRange']['minVariantPrice']['amount'] ?? 0);
            if ($minPrice !== null && $price < $minPrice) return false;
            if ($maxPrice !== null && $price > $maxPrice) return false;

            if (!empty($selSizes)) {
                $pSizes = array_map('trim', explode(',', (string)($p['size'] ?? '')));
                if (empty(array_intersect($selSizes, $pSizes))) return false;
            }
            if (!empty($selFabrics) && !in_array($p['fabric'] ?? '', $selFabrics, true)) return false;
            if (!empty($selPatterns) && !in_array($p['pattern'] ?? '', $selPatterns, true)) return false;
            if (!empty($selTypes) && !in_array($p['subType'] ?? '', $selTypes, true)) return false;
            if (!empty($selColours) && !in_array($p['colour'] ?? '', $selColours, true)) return false;
            if (!empty($selOccasions) && !in_array($p['occasion'] ?? '', $selOccasions, true)) return false;
            if (!empty($selPurposes) && !in_array($p['purpose'] ?? '', $selPurposes, true)) return false;

            return true;
        }));

        $sort = (string)($query['sort'] ?? 'date_desc');
        if ($sort === 'alpha_asc') {
            usort($filtered, fn($a, $b) => strcasecmp((string)$a['title'], (string)$b['title']));
        } elseif ($sort === 'alpha_desc') {
            usort($filtered, fn($a, $b) => strcasecmp((string)$b['title'], (string)$a['title']));
        } elseif ($sort === 'price_asc') {
            usort($filtered, fn($a, $b) => (float)$a['priceRange']['minVariantPrice']['amount'] <=> (float)$b['priceRange']['minVariantPrice']['amount']);
        } elseif ($sort === 'price_desc') {
            usort($filtered, fn($a, $b) => (float)$b['priceRange']['minVariantPrice']['amount'] <=> (float)$a['priceRange']['minVariantPrice']['amount']);
        } elseif ($sort === 'date_asc') {
            usort($filtered, fn($a, $b) => strcmp((string)($a['createdAt'] ?? ''), (string)($b['createdAt'] ?? '')));
        } elseif ($sort === 'discount_desc') {
            usort($filtered, function($a, $b) {
                $da = calculateDiscountPercentage($a['priceRange']['minVariantPrice']['amount'] ?? 0, $a['compareAtPriceRange']['minVariantPrice']['amount'] ?? 0) ?? 0;
                $db = calculateDiscountPercentage($b['priceRange']['minVariantPrice']['amount'] ?? 0, $b['compareAtPriceRange']['minVariantPrice']['amount'] ?? 0) ?? 0;
                return $db <=> $da;
            });
        }

        $totalCount = count($filtered);
        $reqShow = (int)($query['show'] ?? 12);
        $perPage = in_array($reqShow, [12, 24, 48], true) ? $reqShow : 12;
        $paged = array_slice($filtered, 0, $perPage);

        return ['products' => $paged, 'totalCount' => $totalCount, 'perPage' => $perPage, 'facets' => $facets];
    }

    public static function getProductReviews(string $productId): array {
        try {
            if (class_exists('Database')) {
                $db = Database::getConnection();
                if ($db) {
                    $stmt = $db->prepare("SELECT * FROM product_reviews WHERE product_id = :pid AND status = 'active' ORDER BY created_at DESC");
                    $stmt->execute([':pid' => $productId]);
                    return $stmt->fetchAll();
                }
            }
        } catch (\Throwable $e) {}
        return [];
    }

    public static function getRelatedProducts(string $excludeId, int $limit = 8): array {
        $all = self::getAllProducts(false);
        if (empty($all) && class_exists('DemoData')) {
            $all = DemoData::getAllProducts();
        }
        $others = array_values(array_filter($all, fn($p) => ($p['id'] ?? '') !== $excludeId));
        shuffle($others);
        return array_slice($others, 0, $limit);
    }
}
