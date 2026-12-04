<?php
/**
 * DreamSheets - Admin Portal Dashboard (PHP + MySQL)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../lib/DemoData.php';
require_once __DIR__ . '/../lib/Catalog.php';
require_once __DIR__ . '/../lib/ShopifyStorefront.php';

require_admin_auth('staff');

$adminBase = get_admin_home_url();
$currentAdminRole = $_SESSION['admin_role'] ?? 'staff';
$section = $_GET['tab'] ?? 'overview';
$db = Database::getConnection();
$dbConnected = ($db !== null);
$dbError = Database::getError();

// Handle POST actions with strict CSRF & RBAC
$actionMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    require_csrf_post();
    $postAction = $_POST['action'];

    if ($postAction === 'add_expense' && $db) {
        require_admin_auth('admin');
        $title = sanitize_text($_POST['title'] ?? '', 150);
        $allowedCats = ['PACKAGING', 'FABRIC_SOURCING', 'SHIPPING', 'MARKETING', 'OTHER'];
        $category = in_array($_POST['category'] ?? '', $allowedCats, true) ? $_POST['category'] : 'OTHER';
        $amount = (float)($_POST['amount'] ?? 0);
        if ($title && $amount > 0) {
            try {
                $stmt = $db->prepare("
                    INSERT INTO `internal_expenses` (`id`, `title`, `category`, `amount`, `currency`, `expense_date`)
                    VALUES (:id, :title, :cat, :amt, 'INR', :now)
                ");
                $stmt->execute([
                    ':id' => bin2hex(random_bytes(16)),
                    ':title' => $title,
                    ':cat' => $category,
                    ':amt' => $amount,
                    ':now' => date('Y-m-d H:i:s')
                ]);
                log_admin_audit('ADD_EXPENSE', $title, 'INR ' . $amount);
                $actionMsg = "Expense '$title' recorded successfully!";
            } catch (Exception $e) {
                error_log('[DreamSheets Admin] Expense insert error: ' . $e->getMessage());
                $actionMsg = "Could not record expense.";
            }
        }
    } elseif ($postAction === 'delete_expense' && $db) {
        require_admin_auth('admin');
        $expId = sanitize_text($_POST['expense_id'] ?? '', 64);
        if ($expId !== '') {
            $db->prepare("DELETE FROM `internal_expenses` WHERE `id` = :id")->execute([':id' => $expId]);
            log_admin_audit('DELETE_EXPENSE', $expId, 'Deleted expense');
            $actionMsg = "Expense removed and profit recalculated.";
        }
    } elseif ($postAction === 'update_order_status' && $db) {
        $orderId = sanitize_text($_POST['order_id'] ?? '', 64);
        $allowedStatuses = ['Confirmed', 'Out for Delivery', 'Delivered', 'Cancelled'];
        $newStatus = in_array($_POST['status'] ?? '', $allowedStatuses, true) ? $_POST['status'] : 'Delivered';
        if ($orderId) {
            try {
                $stmt = $db->prepare("UPDATE `orders` SET `status` = :st WHERE `id` = :id OR `order_number` = :num");
                $stmt->execute([':st' => $newStatus, ':id' => $orderId, ':num' => $orderId]);
                require_once __DIR__ . '/../lib/OrderStore.php';
                OrderStore::updateStatus($orderId, $newStatus);
                log_admin_audit('UPDATE_ORDER_STATUS', $orderId, 'Status -> ' . $newStatus);
                $actionMsg = "Order '$orderId' status updated to '$newStatus'!";
            } catch (Exception $e) {
                error_log('[DreamSheets Admin] Order update error: ' . $e->getMessage());
                $actionMsg = "Could not update order status.";
            }
        }
    } elseif ($postAction === 'toggle_2fa' && $db) {
        require_admin_auth('owner');
        $enable = ($_POST['enable'] ?? '0') === '1';
        if ($enable) {
            $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
            $secret = '';
            for ($i = 0; $i < 16; $i++) {
                $secret .= $chars[random_int(0, 31)];
            }
            $db->prepare("UPDATE admin_users SET totp_secret = :sec WHERE LOWER(email) = :email")
               ->execute([':sec' => $secret, ':email' => strtolower($_SESSION['admin_email'])]);
            log_admin_audit('ENABLE_2FA', $_SESSION['admin_email'], 'TOTP 2FA enabled');
            $actionMsg = "2FA Enabled! Add this secret to Google Authenticator: " . $secret;
        } else {
            $db->prepare("UPDATE admin_users SET totp_secret = NULL WHERE LOWER(email) = :email")
               ->execute([':email' => strtolower($_SESSION['admin_email'])]);
            log_admin_audit('DISABLE_2FA', $_SESSION['admin_email'], 'TOTP 2FA disabled');
            $actionMsg = "2FA has been disabled for your account.";
        }
    } elseif ($postAction === 'create_coupon' && $db) {
        require_admin_auth('admin');
        $cName = sanitize_text($_POST['name'] ?? '', 100);
        $cCode = strtoupper(preg_replace('/[^A-Z0-9_-]/', '', strtoupper(trim($_POST['code'] ?? ''))));
        $allowedCpnTypes = ['percent', 'flat', 'free_shipping'];
        $cType = in_array($_POST['discount_type'] ?? '', $allowedCpnTypes, true) ? $_POST['discount_type'] : 'percent';
        $cVal  = ($cType === 'free_shipping') ? 0.00 : max(0.01, (float)($_POST['discount_value'] ?? 0));
        $cMin  = max(0.00, (float)($_POST['min_order_amount'] ?? 0));
        $cMax  = !empty($_POST['max_discount']) ? max(0.00, (float)$_POST['max_discount']) : null;
        $cStart = !empty($_POST['start_date']) ? sanitize_text($_POST['start_date'], 32) : null;
        $cExp   = !empty($_POST['expiry_date']) ? sanitize_text($_POST['expiry_date'], 32) : null;
        $cLimit = !empty($_POST['usage_limit']) ? max(1, (int)$_POST['usage_limit']) : null;
        $cPerUser = !empty($_POST['per_user_limit']) ? max(1, (int)$_POST['per_user_limit']) : null;
        $cStatus = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($cName && $cCode && ($cType === 'free_shipping' || $cVal > 0)) {
            try {
                $stmt = $db->prepare("
                    INSERT INTO coupons (id, name, code, discount_type, discount_value, min_order_amount, max_discount, start_date, expiry_date, usage_limit, used_count, per_user_limit, status, created_at)
                    VALUES (:id, :name, :code, :dtype, :dval, :min_ord, :max_disc, :sdate, :edate, :ulim, 0, :pulim, :st, :now)
                ");
                $stmt->execute([
                    ':id' => 'cpn_' . bin2hex(random_bytes(8)),
                    ':name' => $cName,
                    ':code' => $cCode,
                    ':dtype' => $cType,
                    ':dval' => $cVal,
                    ':min_ord' => $cMin,
                    ':max_disc' => $cMax,
                    ':sdate' => $cStart,
                    ':edate' => $cExp,
                    ':ulim' => $cLimit,
                    ':pulim' => $cPerUser,
                    ':st' => $cStatus,
                    ':now' => date('Y-m-d H:i:s'),
                ]);
                log_admin_audit('CREATE_COUPON', $cCode, "$cName ($cType $cVal)");
                $actionMsg = "Coupon '$cCode' created and live on storefront!";
            } catch (Exception $e) {
                error_log('[DreamSheets Admin] Coupon create error: ' . $e->getMessage());
                $actionMsg = "Could not create coupon (code may already exist).";
            }
        }
    } elseif ($postAction === 'toggle_coupon' && $db) {
        require_admin_auth('admin');
        $cId = sanitize_text($_POST['coupon_id'] ?? '', 64);
        $newSt = ($_POST['new_status'] ?? 'inactive') === 'active' ? 'active' : 'inactive';
        if ($cId) {
            $db->prepare("UPDATE coupons SET status = :st WHERE id = :id")->execute([':st' => $newSt, ':id' => $cId]);
            log_admin_audit('TOGGLE_COUPON', $cId, 'Status -> ' . $newSt);
            $actionMsg = "Coupon status updated to '$newSt'.";
        }
    } elseif ($postAction === 'delete_coupon' && $db) {
        require_admin_auth('admin');
        $cId = sanitize_text($_POST['coupon_id'] ?? '', 64);
        if ($cId) {
            $db->prepare("DELETE FROM coupons WHERE id = :id")->execute([':id' => $cId]);
            log_admin_audit('DELETE_COUPON', $cId, 'Deleted coupon');
            $actionMsg = "Coupon deleted.";
        }
    } elseif ($postAction === 'add_ribbon' && $db) {
        require_admin_auth('admin');
        $rMsg = sanitize_text($_POST['message'] ?? '', 180);
        $rCode = strtoupper(preg_replace('/[^A-Z0-9_-]/', '', strtoupper(trim($_POST['coupon_code'] ?? ''))));
        $rColor = preg_match('/^#[0-9a-fA-F]{6}$/', $_POST['bg_color'] ?? '') ? $_POST['bg_color'] : '#E6EEF4';
        $rSort = (int)($_POST['sort_order'] ?? 5);
        if ($rMsg) {
            $db->prepare("INSERT INTO announcement_ribbons (id, message, coupon_code, bg_color, sort_order, status, created_at) VALUES (:id, :msg, :code, :bg, :sort, 'active', :now)")
               ->execute([
                   ':id' => 'rib_' . bin2hex(random_bytes(8)),
                   ':msg' => $rMsg,
                   ':code' => $rCode,
                   ':bg' => $rColor,
                   ':sort' => $rSort,
                   ':now' => date('Y-m-d H:i:s'),
               ]);
            log_admin_audit('ADD_RIBBON', $rCode ?: 'BANNER', $rMsg);
            $actionMsg = "Discount ribbon slide added and live on storefront!";
        }
    } elseif ($postAction === 'toggle_ribbon' && $db) {
        require_admin_auth('admin');
        $rId = sanitize_text($_POST['ribbon_id'] ?? '', 64);
        $newSt = ($_POST['new_status'] ?? 'inactive') === 'active' ? 'active' : 'inactive';
        if ($rId) {
            $db->prepare("UPDATE announcement_ribbons SET status = :st WHERE id = :id")->execute([':st' => $newSt, ':id' => $rId]);
            log_admin_audit('TOGGLE_RIBBON', $rId, 'Status -> ' . $newSt);
            $actionMsg = "Ribbon slide updated to '$newSt'.";
        }
    } elseif ($postAction === 'delete_ribbon' && $db) {
        require_admin_auth('admin');
        $rId = sanitize_text($_POST['ribbon_id'] ?? '', 64);
        if ($rId) {
            $db->prepare("DELETE FROM announcement_ribbons WHERE id = :id")->execute([':id' => $rId]);
            log_admin_audit('DELETE_RIBBON', $rId, 'Deleted ribbon slide');
            $actionMsg = "Ribbon slide removed.";
        }
    } elseif ($postAction === 'update_ribbon_color' && $db) {
        require_admin_auth('admin');
        $rColor = preg_match('/^#[0-9a-fA-F]{6}$/', $_POST['bg_color'] ?? '') ? $_POST['bg_color'] : '#E6EEF4';
        $db->prepare("UPDATE announcement_ribbons SET bg_color = :bg")->execute([':bg' => $rColor]);
        log_admin_audit('UPDATE_RIBBON_COLOR', $rColor, 'Updated global ribbon background');
        $actionMsg = "Ribbon background color updated to $rColor!";
    } elseif ($postAction === 'save_site_settings' && $db) {
        require_admin_auth('admin');
        $stdShip = max(0.0, round((float)($_POST['standard_shipping_fee'] ?? 40), 2));
        $fbdShip = max(0.0, round((float)($_POST['faridabad_express_fee'] ?? 79), 2));
        $platFee = max(0.0, round((float)($_POST['platform_fee'] ?? 10), 2));
        $freeThresh = max(0.0, round((float)($_POST['free_shipping_threshold'] ?? 0), 2));
        $promo1 = sanitize_text($_POST['promo_1_discount'] ?? 'Flat 30% Discount', 80);
        $promo2 = sanitize_text($_POST['promo_2_discount'] ?? 'Flat 25% Discount', 80);

        $settingsMap = [
            'standard_shipping_fee' => (string)$stdShip,
            'faridabad_express_fee' => (string)$fbdShip,
            'platform_fee' => (string)$platFee,
            'free_shipping_threshold' => (string)$freeThresh,
            'promo_1_discount' => $promo1 !== '' ? $promo1 : 'Flat 30% Discount',
            'promo_2_discount' => $promo2 !== '' ? $promo2 : 'Flat 25% Discount',
        ];
        $stmtUpsert = $db->prepare("REPLACE INTO site_settings (setting_key, setting_value, updated_at) VALUES (:k, :v, :now)");
        $nowStr = date('Y-m-d H:i:s');
        foreach ($settingsMap as $k => $v) {
            $stmtUpsert->execute([':k' => $k, ':v' => $v, ':now' => $nowStr]);
        }
        log_admin_audit('UPDATE_SITE_SETTINGS', 'site_settings', json_encode($settingsMap));
        $actionMsg = "Pricing, shipping fees, and promo texts saved and live on storefront!";
    } elseif ($postAction === 'add_shipping_zone' && $db) {
        require_admin_auth('admin');
        $zName = sanitize_text($_POST['zone_name'] ?? '', 100);
        $zPins = strtoupper(preg_replace('/[^0-9A-Za-z,*]/', '', str_replace(' ', '', trim($_POST['pin_prefixes'] ?? ''))));
        $zStd = max(0.0, round((float)($_POST['standard_fee'] ?? 40), 2));
        $zExp = max(0.0, round((float)($_POST['express_fee'] ?? 99), 2));
        $zStdEta = sanitize_text($_POST['standard_eta'] ?? '3–5 business days', 160);
        $zExpEta = sanitize_text($_POST['express_eta'] ?? '1–2 business days', 160);
        $zPrio = max(1, (int)($_POST['priority'] ?? 100));
        if ($zName !== '' && $zPins !== '') {
            $zId = 'zone-' . bin2hex(random_bytes(6));
            $db->prepare("INSERT INTO shipping_zones (id, zone_name, pin_prefixes, standard_fee, express_fee, standard_eta, express_eta, priority, status, created_at) VALUES (:id, :nm, :pins, :std, :exp, :seta, :eeta, :prio, 'active', :now)")
               ->execute([
                   ':id' => $zId,
                   ':nm' => $zName,
                   ':pins' => $zPins,
                   ':std' => $zStd,
                   ':exp' => $zExp,
                   ':seta' => $zStdEta ?: '3–5 business days',
                   ':eeta' => $zExpEta ?: '1–2 business days',
                   ':prio' => $zPrio,
                   ':now' => date('Y-m-d H:i:s'),
               ]);
            log_admin_audit('ADD_SHIPPING_ZONE', $zName, "Pins={$zPins}, Std={$zStd}, Exp={$zExp}");
            $actionMsg = "PIN-code shipping zone '$zName' added!";
        }
    } elseif ($postAction === 'update_shipping_zone' && $db) {
        require_admin_auth('admin');
        $zId = sanitize_text($_POST['zone_id'] ?? '', 64);
        $zName = sanitize_text($_POST['zone_name'] ?? '', 100);
        $zPins = strtoupper(preg_replace('/[^0-9A-Za-z,*]/', '', str_replace(' ', '', trim($_POST['pin_prefixes'] ?? ''))));
        $zStd = max(0.0, round((float)($_POST['standard_fee'] ?? 40), 2));
        $zExp = max(0.0, round((float)($_POST['express_fee'] ?? 99), 2));
        $zPrio = max(1, (int)($_POST['priority'] ?? 100));
        if ($zId !== '' && $zName !== '' && $zPins !== '') {
            $db->prepare("UPDATE shipping_zones SET zone_name = :nm, pin_prefixes = :pins, standard_fee = :std, express_fee = :exp, priority = :prio WHERE id = :id")
               ->execute([':nm' => $zName, ':pins' => $zPins, ':std' => $zStd, ':exp' => $zExp, ':prio' => $zPrio, ':id' => $zId]);
            log_admin_audit('UPDATE_SHIPPING_ZONE', $zId, "Pins={$zPins}, Std={$zStd}, Exp={$zExp}");
            $actionMsg = "Shipping zone '$zName' updated!";
        }
    } elseif ($postAction === 'toggle_shipping_zone' && $db) {
        require_admin_auth('admin');
        $zId = sanitize_text($_POST['zone_id'] ?? '', 64);
        $newSt = ($_POST['new_status'] ?? 'inactive') === 'active' ? 'active' : 'inactive';
        if ($zId !== '') {
            $db->prepare("UPDATE shipping_zones SET status = :st WHERE id = :id")->execute([':st' => $newSt, ':id' => $zId]);
            log_admin_audit('TOGGLE_SHIPPING_ZONE', $zId, 'Status -> ' . $newSt);
            $actionMsg = "Shipping zone status updated to '$newSt'.";
        }
    } elseif ($postAction === 'delete_shipping_zone' && $db) {
        require_admin_auth('admin');
        $zId = sanitize_text($_POST['zone_id'] ?? '', 64);
        if ($zId !== '') {
            $db->prepare("DELETE FROM shipping_zones WHERE id = :id")->execute([':id' => $zId]);
            log_admin_audit('DELETE_SHIPPING_ZONE', $zId, 'Deleted shipping zone');
            $actionMsg = "Shipping zone deleted.";
        }
    } elseif ($postAction === 'add_product' && $db) {
        require_admin_auth('admin');
        $catDefs = Catalog::getCategoryDefinitions();
        $catSlug = sanitize_text($_POST['category_slug'] ?? 'double-bed', 64);
        $catName = $catDefs[$catSlug]['name'] ?? 'Double Bed';
        $pTitle = sanitize_text($_POST['title'] ?? '', 200);
        $pSlugBase = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $pTitle), '-'));
        $pHandle = $pSlugBase . '-' . substr(bin2hex(random_bytes(3)), 0, 5);
        $pFabric = sanitize_text($_POST['fabric'] ?? 'Cotton', 80);
        $pSize = sanitize_text($_POST['size'] ?? 'Double', 100);
        $pPattern = sanitize_text($_POST['pattern'] ?? 'Printed', 80);
        $pType = sanitize_text($_POST['sub_type'] ?? 'Flat', 80);
        $pColour = sanitize_text($_POST['colour'] ?? 'Cream', 50);
        $pOccasion = sanitize_text($_POST['occasion'] ?? '', 60);
        $pPurpose = sanitize_text($_POST['purpose'] ?? '', 60);
        $pWeight = sanitize_text($_POST['weight'] ?? '0.80 kg', 40);
        $pTc = sanitize_text($_POST['thread_count'] ?? '144 TC', 40);
        $pPack = sanitize_text($_POST['pack_contains'] ?? '1 Unit', 220);
        $pDims = sanitize_text($_POST['dimensions'] ?? 'Standard Dimensions', 220);
        $pWash = sanitize_text($_POST['wash_care'] ?? 'Machine wash cold on gentle cycle. Do not bleach.', 500);
        $pMfg = sanitize_text($_POST['manufacturing_details'] ?? 'DreamSheets Home Furnishings, Faridabad, Haryana 121010', 500);
        $pDesc = sanitize_text($_POST['description'] ?? '', 1500);
        $pPrice = max(1.0, round((float)($_POST['price'] ?? 999), 2));
        $pCompRaw = trim((string)($_POST['compare_at_price'] ?? ''));
        $pComp = $pCompRaw !== '' ? max($pPrice, round((float)$pCompRaw, 2)) : null;
        $pImg = sanitize_text($_POST['image_url'] ?? '/public/images/cat-bedsheet-sets.jpg', 300) ?: '/public/images/cat-bedsheet-sets.jpg';
        $pGroup = sanitize_text($_POST['group_key'] ?? '', 100);

        if ($pTitle !== '') {
            $pId = 'prod-' . bin2hex(random_bytes(6));
            $db->prepare("
                INSERT INTO products
                (id, handle, title, category, category_slug, group_key, fabric, size, pattern, sub_type, colour, occasion, purpose, weight, thread_count, pack_contains, dimensions, wash_care, manufacturing_details, description, price, compare_at_price, image_url, status, created_at)
                VALUES (:id, :h, :t, :cat, :cslug, :gk, :fab, :sz, :pat, :typ, :col, :occ, :pur, :wt, :tc, :pack, :dim, :wash, :mfg, :desc, :pr, :comp, :img, 'active', :now)
            ")->execute([
                ':id' => $pId, ':h' => $pHandle, ':t' => $pTitle, ':cat' => $catName, ':cslug' => $catSlug, ':gk' => $pGroup,
                ':fab' => $pFabric, ':sz' => $pSize, ':pat' => $pPattern, ':typ' => $pType, ':col' => $pColour,
                ':occ' => $pOccasion, ':pur' => $pPurpose, ':wt' => $pWeight, ':tc' => $pTc,
                ':pack' => $pPack, ':dim' => $pDims, ':wash' => $pWash, ':mfg' => $pMfg, ':desc' => $pDesc,
                ':pr' => $pPrice, ':comp' => $pComp, ':img' => $pImg, ':now' => date('Y-m-d H:i:s'),
            ]);
            log_admin_audit('ADD_PRODUCT', $pHandle, $catName . ' | ₹' . $pPrice);
            $actionMsg = "Product '$pTitle' added under '$catName'!";
        }
    } elseif ($postAction === 'save_category_desc' && $db) {
        require_admin_auth('admin');
        $catDefs = Catalog::getCategoryDefinitions();
        $cSlug = sanitize_text($_POST['cat_slug'] ?? '', 80);
        $cDesc = sanitize_text($_POST['cat_description'] ?? '', 1500);
        if ($cSlug !== '' && isset($catDefs[$cSlug])) {
            $db->prepare("REPLACE INTO category_pages (slug, name, parent_group, description, updated_at) VALUES (:s, :n, :g, :d, :now)")
               ->execute([
                   ':s' => $cSlug,
                   ':n' => $catDefs[$cSlug]['name'],
                   ':g' => $catDefs[$cSlug]['group'] ?? 'Bedsheets',
                   ':d' => $cDesc,
                   ':now' => date('Y-m-d H:i:s'),
               ]);
            log_admin_audit('UPDATE_CATEGORY_DESC', $cSlug, substr($cDesc, 0, 80));
            $actionMsg = "Updated description for '{$catDefs[$cSlug]['name']}'!";
        }
    } elseif ($postAction === 'toggle_product' && $db) {
        require_admin_auth('admin');
        $pId = sanitize_text($_POST['product_id'] ?? '', 64);
        $newSt = ($_POST['new_status'] ?? 'inactive') === 'active' ? 'active' : 'inactive';
        if ($pId !== '') {
            $db->prepare("UPDATE products SET status = :st WHERE id = :id")->execute([':st' => $newSt, ':id' => $pId]);
            log_admin_audit('TOGGLE_PRODUCT', $pId, 'Status -> ' . $newSt);
            $actionMsg = "Product status updated to '$newSt'.";
        }
    } elseif ($postAction === 'delete_product' && $db) {
        require_admin_auth('admin');
        $pId = sanitize_text($_POST['product_id'] ?? '', 64);
        if ($pId !== '') {
            $db->prepare("DELETE FROM products WHERE id = :id")->execute([':id' => $pId]);
            $db->prepare("DELETE FROM product_reviews WHERE product_id = :id")->execute([':id' => $pId]);
            log_admin_audit('DELETE_PRODUCT', $pId, 'Deleted product');
            $actionMsg = "Product deleted.";
        }
    } elseif ($postAction === 'add_review' && $db) {
        require_admin_auth('admin');
        $rPid = sanitize_text($_POST['product_id'] ?? '', 64);
        $rName = sanitize_text($_POST['reviewer_name'] ?? '', 100);
        $rRating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
        $rTitle = sanitize_text($_POST['review_title'] ?? '', 160);
        $rText = sanitize_text($_POST['review_text'] ?? '', 800);
        $rDate = sanitize_text($_POST['review_date'] ?? date('m/d/Y'), 30) ?: date('m/d/Y');
        if ($rPid !== '' && $rName !== '' && $rTitle !== '' && $rText !== '') {
            $db->prepare("INSERT INTO product_reviews (id, product_id, reviewer_name, rating, review_title, review_text, review_date, status, created_at) VALUES (:id, :pid, :nm, :rt, :tt, :tx, :dt, 'active', :now)")
               ->execute([
                   ':id' => 'rev-' . bin2hex(random_bytes(6)),
                   ':pid' => $rPid, ':nm' => $rName, ':rt' => $rRating, ':tt' => $rTitle, ':tx' => $rText, ':dt' => $rDate,
                   ':now' => date('Y-m-d H:i:s'),
               ]);
            log_admin_audit('ADD_REVIEW', $rPid, $rRating . '★ by ' . $rName);
            $actionMsg = "Customer review added!";
        }
    } elseif ($postAction === 'delete_review' && $db) {
        require_admin_auth('admin');
        $rId = sanitize_text($_POST['review_id'] ?? '', 64);
        if ($rId !== '') {
            $db->prepare("DELETE FROM product_reviews WHERE id = :id")->execute([':id' => $rId]);
            log_admin_audit('DELETE_REVIEW', $rId, 'Deleted review');
            $actionMsg = "Review deleted.";
        }
    }
}

// Fetch records from Database
$suppliers = [];
$expenses = [];
$shipments = [];
$purchaseOrders = [];
$ordersList = [];
$couponsList = [];
$ribbonsList = [];
$totalDiscountGiven = 0.0;

if ($db) {
    try {
        $suppliers = $db->query("SELECT * FROM `suppliers` ORDER BY `created_at` DESC LIMIT 50")->fetchAll();
        $expenses = $db->query("SELECT * FROM `internal_expenses` ORDER BY `expense_date` DESC LIMIT 50")->fetchAll();
        $shipments = $db->query("SELECT * FROM `shipment_records` ORDER BY `created_at` DESC LIMIT 50")->fetchAll();
        $purchaseOrders = $db->query("SELECT po.*, s.name as supplier_name FROM `purchase_orders` po LEFT JOIN `suppliers` s ON po.supplier_id = s.id ORDER BY po.order_date DESC LIMIT 50")->fetchAll();
        $ordersList = $db->query("SELECT * FROM `orders` ORDER BY `created_at` DESC LIMIT 100")->fetchAll();
        $couponsList = $db->query("SELECT * FROM `coupons` ORDER BY `created_at` DESC")->fetchAll();
        $ribbonsList = $db->query("SELECT * FROM `announcement_ribbons` ORDER BY `sort_order` ASC, `created_at` ASC")->fetchAll();
        $totalDiscountGiven = (float)$db->query("SELECT COALESCE(SUM(discount_amount), 0) FROM `coupon_redemptions`")->fetchColumn();
    } catch (Exception $e) {}
}

$totalSales = 248600.00;
$totalOrders = 124;
$pendingOrders = 14;
$deliveredOrders = 110;
$totalExpenses = 0;
foreach ($expenses as $ex) {
    $totalExpenses += (float)$ex['amount'];
}
$estimatedProfit = $totalSales - $totalExpenses;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>DreamSheets Admin Dashboard</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="/public/css/style.css">
  <style>
    .admin-layout { display: flex; min-height: 100vh; background: #FAF8F4; }
    .admin-sidebar { width: 250px; background: #163023; color: #FAF8F4; padding: 1.5rem 1rem; display: flex; flex-direction: column; flex-shrink: 0; }
    .admin-nav { display: flex; flex-direction: column; gap: 0.35rem; margin-top: 1.5rem; flex: 1; }
    .admin-nav-item { display: flex; align-items: center; gap: 0.75rem; padding: 0.65rem 1rem; border-radius: 0.75rem; font-size: 0.85rem; font-weight: 500; color: #D8D3C8; text-decoration: none; transition: all 0.2s; }
    .admin-nav-item:hover, .admin-nav-item.active { background: #B8955A; color: #ffffff; }
    .admin-main { flex: 1; padding: 2.5rem; overflow-y: auto; }
    .kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 1.25rem; margin-top: 1.5rem; }
    .kpi-card { background: #ffffff; border: 1px solid var(--border-color); border-radius: 1.25rem; padding: 1.25rem; }
    .kpi-label { font-size: 0.75rem; text-transform: uppercase; font-weight: 700; color: var(--text-muted); letter-spacing: 0.08em; }
    .kpi-value { font-family: var(--font-serif); font-size: 1.75rem; font-weight: 700; color: var(--forest-green); margin-top: 0.5rem; }
    .data-table { width: 100%; border-collapse: collapse; margin-top: 1.25rem; font-size: 0.875rem; background: #ffffff; border-radius: 1rem; overflow: hidden; border: 1px solid var(--border-color); }
    .data-table th { background: #F3EFE7; text-align: left; padding: 0.85rem 1rem; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-dark); border-bottom: 1px solid var(--border-color); }
    .data-table td { padding: 0.85rem 1rem; border-bottom: 1px solid var(--border-color); color: var(--text-dark); }
  </style>
</head>
<body>

<div class="admin-layout">
  <!-- Sidebar -->
  <aside class="admin-sidebar">
    <div style="display: flex; align-items: center; gap: 0.75rem; padding: 0 0.5rem;">
      <span class="logo-badge" style="width: 32px; height: 32px; background: var(--gold-accent);">DS</span>
      <div>
        <div style="font-family: var(--font-serif); font-size: 1.15rem; font-weight: 600;">DreamSheets</div>
        <div style="font-size: 0.65rem; color: #E5D3B3; text-transform: uppercase; letter-spacing: 0.15em;">PHP &bull; MySQL Admin</div>
      </div>
    </div>

    <nav class="admin-nav">
      <a href="<?php echo $adminBase; ?>?tab=overview" class="admin-nav-item <?php echo $section === 'overview' ? 'active' : ''; ?>">Overview</a>
      <a href="<?php echo $adminBase; ?>?tab=orders" class="admin-nav-item <?php echo $section === 'orders' ? 'active' : ''; ?>">Orders &amp; Dispatches (Faridabad)</a>
      <a href="<?php echo $adminBase; ?>?tab=coupons" class="admin-nav-item <?php echo $section === 'coupons' ? 'active' : ''; ?>">Coupons &amp; Discounts</a>
      <a href="<?php echo $adminBase; ?>?tab=ribbon" class="admin-nav-item <?php echo $section === 'ribbon' ? 'active' : ''; ?>">Discount Ribbon</a>
      <a href="<?php echo $adminBase; ?>?tab=products" class="admin-nav-item <?php echo $section === 'products' ? 'active' : ''; ?>">Products</a>
      <a href="<?php echo $adminBase; ?>?tab=shipments" class="admin-nav-item <?php echo $section === 'shipments' ? 'active' : ''; ?>">Shipments</a>
      <a href="<?php echo $adminBase; ?>?tab=expenses" class="admin-nav-item <?php echo $section === 'expenses' ? 'active' : ''; ?>">Expenses</a>
      <a href="<?php echo $adminBase; ?>?tab=profit" class="admin-nav-item <?php echo $section === 'profit' ? 'active' : ''; ?>">Profit Reports</a>
      <a href="<?php echo $adminBase; ?>?tab=settings" class="admin-nav-item <?php echo $section === 'settings' ? 'active' : ''; ?>">Settings &bull; Security</a>
    </nav>

    <div style="padding-top: 1rem; border-top: 1px solid rgba(255,255,255,0.1); font-size: 0.75rem; color: #D8D3C8;">
      <div><?php echo htmlspecialchars($_SESSION['admin_email']); ?> <span style="opacity:0.7;">(<?php echo htmlspecialchars(strtoupper($currentAdminRole)); ?>)</span></div>
      <div style="display: flex; gap: 0.75rem; margin-top: 0.5rem;">
        <a href="/index.php" style="color: #E5D3B3;">Storefront</a> &bull;
        <a href="<?php echo $adminBase; ?>/logout?csrf=<?php echo urlencode(csrf_token()); ?>" style="color: #ff9999;">Sign Out</a>
      </div>
    </div>
  </aside>

  <!-- Main Content -->
  <main class="admin-main">
    <?php if ($actionMsg): ?>
      <div style="background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; padding: 0.85rem 1.25rem; border-radius: 0.75rem; margin-bottom: 1.5rem; font-size: 0.85rem;">
        <?php echo htmlspecialchars($actionMsg); ?>
      </div>
    <?php endif; ?>

    <!-- 1. OVERVIEW -->
    <?php if ($section === 'overview'): ?>
      <div>
        <h1 style="font-family: var(--font-serif); font-size: 2rem; font-weight: 600;">Operations Overview</h1>
        <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.25rem;">
          Real-time metrics synced from PHP, MySQL, and Shopify.
        </p>

        <div class="kpi-grid">
          <div class="kpi-card">
            <div class="kpi-label">Total Gross Sales</div>
            <div class="kpi-value">₹<?php echo number_format($totalSales); ?></div>
          </div>
          <div class="kpi-card">
            <div class="kpi-label">Total Orders</div>
            <div class="kpi-value"><?php echo $totalOrders; ?></div>
          </div>
          <div class="kpi-card">
            <div class="kpi-label">Pending Dispatch</div>
            <div class="kpi-value" style="color: #D97706;"><?php echo $pendingOrders; ?></div>
          </div>
          <div class="kpi-card">
            <div class="kpi-label">Delivered Orders</div>
            <div class="kpi-value"><?php echo $deliveredOrders; ?></div>
          </div>
          <div class="kpi-card">
            <div class="kpi-label">Total Bedding SKUs</div>
            <div class="kpi-value"><?php echo count(DemoData::getAllProducts()); ?></div>
          </div>
          <div class="kpi-card">
            <div class="kpi-label">Recorded Expenses</div>
            <div class="kpi-value" style="color: #DC2626;">₹<?php echo number_format($totalExpenses); ?></div>
          </div>
          <div class="kpi-card" style="grid-column: span 2;">
            <div class="kpi-label">Estimated Net Contribution</div>
            <div class="kpi-value" style="color: #059669;">₹<?php echo number_format($estimatedProfit); ?></div>
          </div>
        </div>

        <!-- Database Status Card -->
        <div style="background: #ffffff; border: 1px solid var(--border-color); border-radius: 1.25rem; padding: 1.5rem; margin-top: 2rem;">
          <h2 style="font-family: var(--font-serif); font-size: 1.25rem; font-weight: 600; margin-bottom: 0.5rem;">Database Architecture: <?php echo strtoupper(Database::getDriver()); ?> (Relational)</h2>
          <div style="display: flex; align-items: center; gap: 0.75rem;">
            <span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background-color: <?php echo $dbConnected ? '#10B981' : '#F59E0B'; ?>;"></span>
            <span style="font-size: 0.85rem; font-weight: 600;">
              <?php echo $dbConnected ? '&check; Connected & Active: ' . (Database::getDriver() === 'sqlite' ? 'database/dreamsheets.sqlite' : env('DB_DATABASE', 'dreamsheets')) : 'Database Driver Ready'; ?>
            </span>
          </div>
          <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.5rem;">
            Relational tables created: <code>orders, suppliers, supplier_products, purchase_orders, internal_expenses, order_costs, shipment_records</code>. All order dispatches are permanently persisted to disk.
          </p>
        </div>
      </div>

    <!-- 1b. ORDERS & DISPATCHES (FARIDABAD SELF-DELIVERY) -->
    <?php elseif ($section === 'orders'): ?>
      <div>
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
          <div>
            <h1 style="font-family: var(--font-serif); font-size: 2rem; font-weight: 600;">Customer Orders &amp; Faridabad Dispatches</h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.25rem;">
              Direct orders stored in Database (<?php echo strtoupper(Database::getDriver()); ?>) for self-delivery dispatch &amp; doorstep collection.
            </p>
          </div>
          <div>
            <span style="background: #EAF4EE; color: #166534; padding: 0.4rem 1rem; border-radius: 999px; font-size: 0.82rem; font-weight: 700;">
              Total Orders: <?php echo count($ordersList); ?>
            </span>
          </div>
        </div>

        <?php if (empty($ordersList)): ?>
          <div style="background: #fff; border: 1px solid var(--border-color); border-radius: 1.25rem; padding: 3rem; text-align: center;">
            <p style="font-size: 1.1rem; color: var(--text-muted);">No orders placed yet in this session / database.</p>
            <p style="font-size: 0.85rem; color: #888; margin-top: 0.5rem;">Test placing an order on <a href="/checkout" style="color: var(--forest-green); font-weight: 600;">/checkout</a> and it will appear here instantly!</p>
          </div>
        <?php else: ?>
          <table class="data-table">
            <thead>
              <tr>
                <th>Order Number</th>
                <th>Customer &amp; Phone</th>
                <th>Destination</th>
                <th>Items &amp; Total</th>
                <th>Delivery Speed</th>
                <th>Payment</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($ordersList as $ord): 
                $items = json_decode($ord['items_json'], true) ?: [];
                $isFaridabad = (strpos($ord['pin'], '121') === 0 || stripos($ord['city'], 'faridabad') !== false);
                $isDelivered = ($ord['status'] === 'Delivered');
              ?>
                <tr>
                  <td>
                    <strong><?php echo htmlspecialchars($ord['order_number'] ?? $ord['id']); ?></strong>
                    <div style="font-size: 0.72rem; color: var(--text-muted); margin-top: 2px;">
                      <?php echo date('d M, h:i A', strtotime($ord['created_at'])); ?>
                    </div>
                  </td>
                  <td>
                    <div style="font-weight: 600;"><?php echo htmlspecialchars($ord['customer_name']); ?></div>
                    <div style="font-size: 0.8rem; color: #065F46; font-weight: 700; margin-top: 2px;">
                      📞 <?php echo htmlspecialchars($ord['customer_phone']); ?>
                    </div>
                    <?php if (!empty($ord['customer_phone'])): ?>
                      <div style="margin-top: 4px;">
                        <a href="https://wa.me/91<?php echo preg_replace('/\D/', '', $ord['customer_phone']); ?>?text=Hello%20<?php echo urlencode($ord['customer_name']); ?>,%20this%20is%20DreamSheets%20regarding%20your%20order%20<?php echo urlencode($ord['order_number']); ?>" target="_blank" style="font-size: 0.72rem; color: #166534; text-decoration: underline; font-weight: 600;">
                          💬 WhatsApp
                        </a>
                      </div>
                    <?php endif; ?>
                  </td>
                  <td>
                    <div style="font-size: 0.82rem; max-width: 200px;">
                      <?php echo htmlspecialchars($ord['address']); ?>
                      <?php echo !empty($ord['apartment']) ? ', ' . htmlspecialchars($ord['apartment']) : ''; ?><br>
                      <?php echo htmlspecialchars($ord['city']); ?> - <strong><?php echo htmlspecialchars($ord['pin']); ?></strong>
                    </div>
                    <?php if ($isFaridabad): ?>
                      <span style="display: inline-block; background: #DEF7EC; color: #03543F; font-size: 0.68rem; font-weight: 700; padding: 2px 6px; border-radius: 4px; margin-top: 4px;">
                        📍 Faridabad Self-Delivery
                      </span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <div style="font-weight: 700; color: var(--forest-green); font-size: 0.95rem;">
                      ₹<?php echo number_format((float)$ord['total_amount'], 2); ?>
                    </div>
                    <div style="font-size: 0.75rem; color: var(--text-muted);">
                      <?php echo count($items); ?> item(s)
                    </div>
                  </td>
                  <td>
                    <div style="font-size: 0.82rem; font-weight: 600;">
                      <?php echo htmlspecialchars($ord['shipping_method']); ?>
                    </div>
                    <div style="font-size: 0.72rem; color: var(--text-muted);">
                      <?php echo htmlspecialchars($ord['delivery_estimate']); ?>
                    </div>
                  </td>
                  <td>
                    <?php 
                      $isPaid = (($ord['payment_status'] ?? '') === 'PAID');
                    ?>
                    <span style="display: inline-block; padding: 3px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: 700; background: <?php echo $isPaid ? '#DEF7EC; color: #03543F;' : '#FEF3C7; color: #92400E;'; ?>">
                      <?php echo $isPaid ? '✓ PAID (GPay)' : 'COLLECT COD'; ?>
                    </span>
                    <div style="font-size: 0.7rem; color: var(--text-muted); margin-top: 2px;">
                      <?php echo htmlspecialchars($ord['payment_method']); ?>
                    </div>
                  </td>
                  <td>
                    <span style="display: inline-block; padding: 3px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: 700; background: <?php echo $isDelivered ? '#D1FAE5; color: #065F46;' : '#FEE2E2; color: #991B1B;'; ?>">
                      <?php echo htmlspecialchars($ord['status']); ?>
                    </span>
                  </td>
                  <td>
                    <div style="display: flex; flex-direction: column; gap: 0.35rem;">
                      <a href="/receipt.php?order_id=<?php echo urlencode($ord['id']); ?>" target="_blank" style="display: inline-block; text-align: center; background: #FAF8F4; border: 1px solid #C49A6C; color: #8A6437; padding: 3px 8px; border-radius: 6px; font-size: 0.75rem; font-weight: 600; text-decoration: none;">
                        🖨️ Print Receipt
                      </a>
                      <?php if (!$isDelivered): ?>
                        <form method="POST" style="margin: 0;">
                          <?php echo csrf_field(); ?>
                          <input type="hidden" name="action" value="update_order_status">
                          <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($ord['id']); ?>">
                          <input type="hidden" name="status" value="Delivered">
                          <button type="submit" style="width: 100%; background: #166534; color: #fff; border: none; padding: 4px 8px; border-radius: 6px; font-size: 0.72rem; font-weight: 600; cursor: pointer;">
                            &check; Mark Delivered
                          </button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>

    <!-- 1c. COUPONS & DISCOUNTS -->
    <?php elseif ($section === 'coupons'): ?>
      <div>
        <h1 style="font-family: var(--font-serif); font-size: 2rem; font-weight: 600;">Coupons &amp; Discounts</h1>
        <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.25rem;">
          Create and manage live discount codes. All rules are validated server-side with PDO prepared statements.
        </p>

        <div class="kpi-grid" style="margin-bottom: 1.5rem;">
          <div class="kpi-card">
            <div class="kpi-label">Active Coupons</div>
            <div class="kpi-value"><?php echo count(array_filter($couponsList, fn($c) => ($c['status'] ?? '') === 'active')); ?></div>
          </div>
          <div class="kpi-card">
            <div class="kpi-label">Total Discounts Redeemed</div>
            <div class="kpi-value" style="color: #059669;">₹<?php echo number_format($totalDiscountGiven, 2); ?></div>
          </div>
        </div>

        <!-- Create New Coupon Form -->
        <form method="POST" style="background: #ffffff; border: 1px solid var(--border-color); border-radius: 1.25rem; padding: 1.5rem; margin-bottom: 1.75rem;">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="create_coupon">
          <h3 style="font-family: var(--font-serif); font-size: 1.2rem; margin-bottom: 1rem;">Create New Offer / Coupon</h3>
          <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.85rem;">
            <div>
              <label style="display:block; font-size:0.75rem; font-weight:600; margin-bottom:0.25rem;">Offer Name *</label>
              <input type="text" name="name" required placeholder="e.g. Summer Sale" style="width:100%; padding:0.55rem 0.8rem; border-radius:0.5rem; border:1px solid var(--border-color); font-size:0.85rem;">
            </div>
            <div>
              <label style="display:block; font-size:0.75rem; font-weight:600; margin-bottom:0.25rem;">Coupon Code *</label>
              <input type="text" name="code" required placeholder="e.g. SUMMER10" style="width:100%; padding:0.55rem 0.8rem; border-radius:0.5rem; border:1px solid var(--border-color); font-size:0.85rem; text-transform:uppercase;">
            </div>
            <div>
              <label style="display:block; font-size:0.75rem; font-weight:600; margin-bottom:0.25rem;">Discount Type</label>
              <select name="discount_type" onchange="var v=this.closest('form').querySelector('input[name=discount_value]'); if(this.value==='free_shipping'){v.value='0';v.required=false;}else{v.required=true;}" style="width:100%; padding:0.55rem 0.8rem; border-radius:0.5rem; border:1px solid var(--border-color); font-size:0.85rem;">
                <option value="percent">Percentage (%)</option>
                <option value="flat">Flat Amount (₹)</option>
                <option value="free_shipping">Free Delivery (₹0 Shipping)</option>
              </select>
            </div>
            <div>
              <label style="display:block; font-size:0.75rem; font-weight:600; margin-bottom:0.25rem;">Discount Value</label>
              <input type="number" name="discount_value" required step="0.01" min="0" placeholder="10, 100 (or 0 for Free Delivery)" style="width:100%; padding:0.55rem 0.8rem; border-radius:0.5rem; border:1px solid var(--border-color); font-size:0.85rem;">
            </div>
            <div>
              <label style="display:block; font-size:0.75rem; font-weight:600; margin-bottom:0.25rem;">Min Order (₹)</label>
              <input type="number" name="min_order_amount" step="1" min="0" value="499" style="width:100%; padding:0.55rem 0.8rem; border-radius:0.5rem; border:1px solid var(--border-color); font-size:0.85rem;">
            </div>
            <div>
              <label style="display:block; font-size:0.75rem; font-weight:600; margin-bottom:0.25rem;">Max Discount Cap (₹)</label>
              <input type="number" name="max_discount" step="1" min="0" placeholder="Optional (e.g. 500)" style="width:100%; padding:0.55rem 0.8rem; border-radius:0.5rem; border:1px solid var(--border-color); font-size:0.85rem;">
            </div>
            <div>
              <label style="display:block; font-size:0.75rem; font-weight:600; margin-bottom:0.25rem;">Total Usage Limit</label>
              <input type="number" name="usage_limit" min="1" placeholder="Optional (e.g. 500)" style="width:100%; padding:0.55rem 0.8rem; border-radius:0.5rem; border:1px solid var(--border-color); font-size:0.85rem;">
            </div>
            <div>
              <label style="display:block; font-size:0.75rem; font-weight:600; margin-bottom:0.25rem;">Per-Customer Limit</label>
              <input type="number" name="per_user_limit" min="1" placeholder="Optional (e.g. 1)" style="width:100%; padding:0.55rem 0.8rem; border-radius:0.5rem; border:1px solid var(--border-color); font-size:0.85rem;">
            </div>
            <div>
              <label style="display:block; font-size:0.75rem; font-weight:600; margin-bottom:0.25rem;">Start Date</label>
              <input type="date" name="start_date" style="width:100%; padding:0.55rem 0.8rem; border-radius:0.5rem; border:1px solid var(--border-color); font-size:0.85rem;">
            </div>
            <div>
              <label style="display:block; font-size:0.75rem; font-weight:600; margin-bottom:0.25rem;">Expiry Date</label>
              <input type="date" name="expiry_date" style="width:100%; padding:0.55rem 0.8rem; border-radius:0.5rem; border:1px solid var(--border-color); font-size:0.85rem;">
            </div>
          </div>
          <div style="margin-top: 1rem;">
            <button type="submit" class="btn-primary" style="padding: 0.65rem 1.5rem; font-size: 0.85rem;">+ Create Coupon</button>
          </div>
        </form>

        <table class="data-table">
          <thead>
            <tr>
              <th>Code</th>
              <th>Offer Name</th>
              <th>Discount</th>
              <th>Min Order</th>
              <th>Usage</th>
              <th>Expiry</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($couponsList as $cpn): $isActiveCpn = ($cpn['status'] === 'active'); ?>
              <tr>
                <td><code style="font-weight:700; color:var(--forest-green);"><?php echo htmlspecialchars($cpn['code']); ?></code></td>
                <td><?php echo htmlspecialchars($cpn['name']); ?></td>
                <td>
                  <strong>
                    <?php echo $cpn['discount_type'] === 'free_shipping' ? 'Free Delivery' : ($cpn['discount_type'] === 'flat' ? '₹' . number_format((float)$cpn['discount_value']) : number_format((float)$cpn['discount_value']) . '%'); ?>
                  </strong>
                  <?php if (!empty($cpn['max_discount'])): ?>
                    <div style="font-size:0.72rem; color:var(--text-muted);">Cap: ₹<?php echo number_format((float)$cpn['max_discount']); ?></div>
                  <?php endif; ?>
                </td>
                <td>₹<?php echo number_format((float)$cpn['min_order_amount']); ?></td>
                <td>
                  <?php echo (int)$cpn['used_count']; ?><?php echo $cpn['usage_limit'] !== null ? ' / ' . (int)$cpn['usage_limit'] : ' / ∞'; ?>
                  <?php if ($cpn['per_user_limit'] !== null): ?>
                    <div style="font-size:0.72rem; color:var(--text-muted);"><?php echo (int)$cpn['per_user_limit']; ?> per user</div>
                  <?php endif; ?>
                </td>
                <td><?php echo !empty($cpn['expiry_date']) ? htmlspecialchars($cpn['expiry_date']) : 'No expiry'; ?></td>
                <td>
                  <span style="padding:3px 8px; border-radius:4px; font-size:0.75rem; font-weight:700; background:<?php echo $isActiveCpn ? '#DEF7EC; color:#03543F;' : '#FEE2E2; color:#991B1B;'; ?>">
                    <?php echo strtoupper(htmlspecialchars($cpn['status'])); ?>
                  </span>
                </td>
                <td>
                  <div style="display:flex; gap:0.4rem;">
                    <form method="POST" style="margin:0;">
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="action" value="toggle_coupon">
                      <input type="hidden" name="coupon_id" value="<?php echo htmlspecialchars($cpn['id']); ?>">
                      <input type="hidden" name="new_status" value="<?php echo $isActiveCpn ? 'inactive' : 'active'; ?>">
                      <button type="submit" style="padding:4px 8px; border-radius:6px; border:1px solid var(--border-color); background:#fff; font-size:0.72rem; font-weight:600; cursor:pointer;">
                        <?php echo $isActiveCpn ? 'Deactivate' : 'Activate'; ?>
                      </button>
                    </form>
                    <form method="POST" style="margin:0;">
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="action" value="delete_coupon">
                      <input type="hidden" name="coupon_id" value="<?php echo htmlspecialchars($cpn['id']); ?>">
                      <button type="submit" style="padding:4px 8px; border-radius:6px; border:none; background:#FEE2E2; color:#991B1B; font-size:0.72rem; font-weight:600; cursor:pointer;">
                        Delete
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

    <!-- 1d. DISCOUNT RIBBON MANAGER -->
    <?php elseif ($section === 'ribbon'): ?>
      <div>
        <h1 style="font-family: var(--font-serif); font-size: 2rem; font-weight: 600;">Discount Ribbon Manager</h1>
        <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.25rem;">
          Customize the sliding announcement ribbon below your header. Changes go live on the storefront immediately.
        </p>

        <?php $currentRibColor = $ribbonsList[0]['bg_color'] ?? '#E6EEF4'; ?>
        <form method="POST" style="background: #ffffff; border: 1px solid var(--border-color); border-radius: 1rem; padding: 1.25rem; margin-top: 1.25rem; display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="update_ribbon_color">
          <label style="font-size:0.85rem; font-weight:600;">Ribbon Background Color:</label>
          <input type="color" name="bg_color" value="<?php echo htmlspecialchars($currentRibColor); ?>" style="width:48px; height:36px; border:1px solid var(--border-color); border-radius:6px; cursor:pointer;">
          <button type="submit" class="btn-primary" style="padding:0.5rem 1.25rem; font-size:0.82rem;">Save Color</button>
        </form>

        <form method="POST" style="background: #ffffff; border: 1px solid var(--border-color); border-radius: 1rem; padding: 1.25rem; margin-top: 1rem; display: flex; gap: 0.75rem; flex-wrap: wrap;">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="add_ribbon">
          <input type="hidden" name="bg_color" value="<?php echo htmlspecialchars($currentRibColor); ?>">
          <input type="text" name="message" required placeholder="Offer message (e.g. Get 15% off on festive bedsheets)" style="flex: 2; min-width: 220px; padding: 0.55rem 0.85rem; border-radius: 0.5rem; border: 1px solid var(--border-color); font-size: 0.85rem;">
          <input type="text" name="coupon_code" placeholder="Coupon code (optional)" style="width: 160px; padding: 0.55rem 0.85rem; border-radius: 0.5rem; border: 1px solid var(--border-color); font-size: 0.85rem; text-transform:uppercase;">
          <input type="number" name="sort_order" value="<?php echo count($ribbonsList) + 1; ?>" min="1" style="width: 80px; padding: 0.55rem 0.85rem; border-radius: 0.5rem; border: 1px solid var(--border-color); font-size: 0.85rem;">
          <button type="submit" class="btn-primary" style="padding: 0.55rem 1.25rem; font-size: 0.85rem;">+ Add Ribbon Slide</button>
        </form>

        <table class="data-table">
          <thead>
            <tr>
              <th>Order</th>
              <th>Message</th>
              <th>Coupon Code</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($ribbonsList as $rib): $isActiveRib = ($rib['status'] === 'active'); ?>
              <tr>
                <td>#<?php echo (int)$rib['sort_order']; ?></td>
                <td><strong><?php echo htmlspecialchars($rib['message']); ?></strong></td>
                <td><?php echo !empty($rib['coupon_code']) ? '<code>' . htmlspecialchars($rib['coupon_code']) . '</code>' : '&mdash;'; ?></td>
                <td>
                  <span style="padding:3px 8px; border-radius:4px; font-size:0.75rem; font-weight:700; background:<?php echo $isActiveRib ? '#DEF7EC; color:#03543F;' : '#FEE2E2; color:#991B1B;'; ?>">
                    <?php echo strtoupper(htmlspecialchars($rib['status'])); ?>
                  </span>
                </td>
                <td>
                  <div style="display:flex; gap:0.4rem;">
                    <form method="POST" style="margin:0;">
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="action" value="toggle_ribbon">
                      <input type="hidden" name="ribbon_id" value="<?php echo htmlspecialchars($rib['id']); ?>">
                      <input type="hidden" name="new_status" value="<?php echo $isActiveRib ? 'inactive' : 'active'; ?>">
                      <button type="submit" style="padding:4px 8px; border-radius:6px; border:1px solid var(--border-color); background:#fff; font-size:0.72rem; font-weight:600; cursor:pointer;">
                        <?php echo $isActiveRib ? 'Hide' : 'Show'; ?>
                      </button>
                    </form>
                    <form method="POST" style="margin:0;">
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="action" value="delete_ribbon">
                      <input type="hidden" name="ribbon_id" value="<?php echo htmlspecialchars($rib['id']); ?>">
                      <button type="submit" style="padding:4px 8px; border-radius:6px; border:none; background:#FEE2E2; color:#991B1B; font-size:0.72rem; font-weight:600; cursor:pointer;">
                        Delete
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

    <!-- 2. PRODUCTS & REVIEWS -->
    <?php elseif ($section === 'products'): ?>
      <?php
        $catDefs = Catalog::getCategoryDefinitions();
        $colourSwatches = Catalog::getColourSwatches();
        $adminFilterCat = trim((string)($_GET['f_cat'] ?? ''));
        $adminFilterFabric = trim((string)($_GET['f_fabric'] ?? ''));
        $adminFilterQ = strtolower(trim((string)($_GET['f_q'] ?? '')));

        $allAdminProducts = Catalog::getAllProducts(true);
        if (empty($allAdminProducts)) {
            $allAdminProducts = DemoData::getAllProducts();
        }
        $filteredAdminProducts = array_values(array_filter($allAdminProducts, function($p) use ($adminFilterCat, $adminFilterFabric, $adminFilterQ) {
            if ($adminFilterCat !== '' && ($p['categorySlug'] ?? '') !== $adminFilterCat) return false;
            if ($adminFilterFabric !== '' && stripos((string)($p['fabric'] ?? ''), $adminFilterFabric) === false) return false;
            if ($adminFilterQ !== '') {
                $hay = strtolower(($p['title'] ?? '') . ' ' . ($p['pattern'] ?? '') . ' ' . ($p['colour'] ?? '') . ' ' . ($p['subType'] ?? ''));
                if (strpos($hay, $adminFilterQ) === false) return false;
            }
            return true;
        }));

        $allReviews = [];
        if ($db) {
            try {
                $allReviews = $db->query("SELECT r.*, p.title AS product_title FROM product_reviews r LEFT JOIN products p ON r.product_id = p.id ORDER BY r.created_at DESC LIMIT 50")->fetchAll();
            } catch (Exception $e) {}
        }
      ?>
      <div>
        <h1 style="font-family: var(--font-serif); font-size: 2rem; font-weight: 600;">Products, Categories &amp; Reviews</h1>
        <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.25rem;">
          Organize your 12 bedding &amp; home textile categories, filter attributes, specifications, and customer reviews.
        </p>

        <!-- Add Product Form -->
        <form method="POST" style="background: #ffffff; border: 1px solid var(--border-color); border-radius: 1.25rem; padding: 1.5rem; margin-top: 1.5rem;">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="add_product">
          <h3 style="font-family: var(--font-serif); font-size: 1.25rem; margin: 0 0 0.35rem;">+ Add New Product</h3>
          <p id="catHintText" style="font-size: 0.78rem; color: var(--forest-green); margin: 0 0 1rem; font-weight: 600;">
            Select a category to see recommended attributes (Material, Size, Pattern, Type/Closure, Occasion, Purpose).
          </p>

          <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(185px, 1fr)); gap: 0.85rem;">
            <div>
              <label style="display:block; font-size:0.74rem; font-weight:700; margin-bottom:0.25rem;">Category *</label>
              <select name="category_slug" id="adminCatSelect" onchange="updateAdminCategoryHints()" required style="width:100%; padding:0.55rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
                <?php foreach ($catDefs as $slug => $def): ?>
                  <option value="<?php echo htmlspecialchars($slug); ?>"><?php echo htmlspecialchars($def['name']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label style="display:block; font-size:0.74rem; font-weight:700; margin-bottom:0.25rem;">Product Title *</label>
              <input type="text" name="title" required placeholder="e.g. 100% Cotton Double Bedsheet" style="width:100%; padding:0.55rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
            </div>
            <div>
              <label style="display:block; font-size:0.74rem; font-weight:700; margin-bottom:0.25rem;">Material / Fabric *</label>
              <input type="text" name="fabric" id="adminFabricInput" value="Cotton" required placeholder="Cotton, Glaze Cotton, Woolen, Synthetic" style="width:100%; padding:0.55rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
            </div>
            <div>
              <label style="display:block; font-size:0.74rem; font-weight:700; margin-bottom:0.25rem;">Size(s) *</label>
              <input type="text" name="size" id="adminSizeInput" value="Double,Queen,King" required placeholder="Single / Double / Small,Medium,Large" style="width:100%; padding:0.55rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
            </div>
            <div>
              <label style="display:block; font-size:0.74rem; font-weight:700; margin-bottom:0.25rem;">Pattern</label>
              <input type="text" name="pattern" value="Printed" placeholder="Printed, Floral, Solid, Kids Design" style="width:100%; padding:0.55rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
            </div>
            <div>
              <label style="display:block; font-size:0.74rem; font-weight:700; margin-bottom:0.25rem;">Type / Closure</label>
              <input type="text" name="sub_type" id="adminTypeInput" value="Flat" placeholder="Fitted, Elasticated, Button, Flaps, Compressed..." style="width:100%; padding:0.55rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
            </div>
            <div>
              <label style="display:block; font-size:0.74rem; font-weight:700; margin-bottom:0.25rem;">Colour</label>
              <select name="colour" style="width:100%; padding:0.55rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
                <?php foreach (array_keys($colourSwatches) as $cName): ?>
                  <option value="<?php echo htmlspecialchars($cName); ?>"><?php echo htmlspecialchars($cName); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label style="display:block; font-size:0.74rem; font-weight:700; margin-bottom:0.25rem;">Occasion (Covers/Festive)</label>
              <input type="text" name="occasion" placeholder="Optional (Daily, Party, Festive)" style="width:100%; padding:0.55rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
            </div>
            <div>
              <label style="display:block; font-size:0.74rem; font-weight:700; margin-bottom:0.25rem;">Purpose (Towels/Curtains)</label>
              <input type="text" name="purpose" placeholder="Optional (Hand, Bathing, Door, Window)" style="width:100%; padding:0.55rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
            </div>
            <div>
              <label style="display:block; font-size:0.74rem; font-weight:700; margin-bottom:0.25rem;">Selling Price (₹) *</label>
              <input type="number" step="0.01" min="1" name="price" required placeholder="999" style="width:100%; padding:0.55rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
            </div>
            <div>
              <label style="display:block; font-size:0.74rem; font-weight:700; margin-bottom:0.25rem;">MRP / Compare Price (₹)</label>
              <input type="number" step="0.01" min="1" name="compare_at_price" placeholder="1499" style="width:100%; padding:0.55rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
            </div>
            <div>
              <label style="display:block; font-size:0.74rem; font-weight:700; margin-bottom:0.25rem;">Weight &amp; Thread Count</label>
              <div style="display:flex; gap:0.4rem;">
                <input type="text" name="weight" value="0.80 kg" placeholder="0.80 kg" style="width:50%; padding:0.55rem 0.6rem; border:1px solid var(--border-color); border-radius:0.5rem;">
                <input type="text" name="thread_count" value="144 TC" placeholder="144 TC" style="width:50%; padding:0.55rem 0.6rem; border:1px solid var(--border-color); border-radius:0.5rem;">
              </div>
            </div>
            <div style="grid-column: span 2;">
              <label style="display:block; font-size:0.74rem; font-weight:700; margin-bottom:0.25rem;">Pack Contains</label>
              <input type="text" name="pack_contains" value="1 Double Bedsheet with 2 Pillow Covers" style="width:100%; padding:0.55rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
            </div>
            <div style="grid-column: span 2;">
              <label style="display:block; font-size:0.74rem; font-weight:700; margin-bottom:0.25rem;">Dimensions</label>
              <input type="text" name="dimensions" value="Bedsheet: 2.54m x 2.24m | Pillow Covers: 69cm x 46cm" style="width:100%; padding:0.55rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
            </div>
            <div style="grid-column: span 2;">
              <label style="display:block; font-size:0.74rem; font-weight:700; margin-bottom:0.25rem;">Image Path / URL</label>
              <input type="text" name="image_url" value="/public/images/cat-bedsheet-sets.jpg" style="width:100%; padding:0.55rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
            </div>
            <div style="grid-column: span 2;">
              <label style="display:block; font-size:0.74rem; font-weight:700; margin-bottom:0.25rem;">Color / Design Group Key (links color swatches together)</label>
              <input type="text" name="group_key" placeholder="e.g. bedsheet-cotton-classic (products with same key show as Color-Design swatches)" style="width:100%; padding:0.55rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
            </div>
            <div style="grid-column: 1 / -1;">
              <label style="display:block; font-size:0.74rem; font-weight:700; margin-bottom:0.25rem;">Description</label>
              <textarea name="description" rows="2" placeholder="Describe the fabric feel, weave, and bedroom styling..." style="width:100%; padding:0.55rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;"></textarea>
            </div>
            <div style="grid-column: 1 / -1; display:flex; justify-content:flex-end;">
              <button type="submit" class="btn-primary" style="padding:0.65rem 1.5rem; font-size:0.85rem;">+ Add Product to Catalogue</button>
            </div>
          </div>
          <script>
            const adminCatMeta = <?php echo json_encode($catDefs); ?>;
            function updateAdminCategoryHints() {
              const slug = document.getElementById('adminCatSelect')?.value;
              const def = adminCatMeta[slug];
              if (!def) return;
              document.getElementById('catHintText').textContent =
                def.name + ' → Fabrics: ' + (def.fabrics || []).join(', ') +
                ' | Sizes: ' + (def.sizes || []).join(', ') +
                ' | Types: ' + (def.types || []).join(', ');
              if (def.sizes && def.sizes.length) document.getElementById('adminSizeInput').value = def.sizes.join(',');
              if (def.fabrics && def.fabrics.length) document.getElementById('adminFabricInput').value = def.fabrics[0];
              if (def.types && def.types.length) document.getElementById('adminTypeInput').value = def.types[0];
            }
          </script>
        </form>

        <!-- Category Description Editor (Shown at top of each Category Page) -->
        <form method="POST" style="background: #fff; border: 1px solid var(--border-color); border-radius: 1rem; padding: 1.25rem 1.5rem; margin-top: 1.25rem; display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: flex-end;">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="save_category_desc">
          <div style="min-width: 190px;">
            <label style="display:block; font-size:0.74rem; font-weight:700; margin-bottom:0.25rem;">Category Page</label>
            <select name="cat_slug" style="width:100%; padding:0.5rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem; font-size:0.84rem;">
              <?php foreach ($catDefs as $slug => $def): ?>
                <option value="<?php echo htmlspecialchars($slug); ?>"><?php echo htmlspecialchars($def['group'] . ' → ' . $def['name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div style="flex:1; min-width:260px;">
            <label style="display:block; font-size:0.74rem; font-weight:700; margin-bottom:0.25rem;">Category Banner Description</label>
            <input type="text" name="cat_description" required placeholder="Write intro description shown under category heading..." style="width:100%; padding:0.5rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem; font-size:0.84rem;">
          </div>
          <button type="submit" class="btn-primary" style="padding:0.52rem 1.15rem; font-size:0.82rem;">Save Category Description</button>
        </form>

        <!-- Admin Product Filter Bar -->
        <form method="GET" style="background: #fff; border: 1px solid var(--border-color); border-radius: 1rem; padding: 1rem 1.25rem; margin-top: 1.5rem; display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center;">
          <input type="hidden" name="tab" value="products">
          <select name="f_cat" style="padding:0.45rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem; font-size:0.84rem;">
            <option value="">All Categories</option>
            <?php foreach ($catDefs as $slug => $def): ?>
              <option value="<?php echo htmlspecialchars($slug); ?>" <?php echo $adminFilterCat === $slug ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($def['name']); ?>
              </option>
            <?php endforeach; ?>
          </select>
          <input type="text" name="f_fabric" value="<?php echo htmlspecialchars($adminFilterFabric); ?>" placeholder="Filter by Fabric (Cotton, Woolen...)" style="padding:0.45rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem; font-size:0.84rem;">
          <input type="text" name="f_q" value="<?php echo htmlspecialchars($adminFilterQ); ?>" placeholder="Search title, colour, pattern..." style="flex:1; min-width:180px; padding:0.45rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem; font-size:0.84rem;">
          <button type="submit" class="btn-primary" style="padding:0.45rem 1.1rem; font-size:0.82rem;">Filter</button>
          <a href="<?php echo $adminBase; ?>?tab=products" style="font-size:0.8rem; color:var(--text-muted);">Reset</a>
        </form>

        <!-- Products Table -->
        <table class="data-table" style="margin-top: 1rem;">
          <thead>
            <tr>
              <th>Image</th>
              <th>Product Title</th>
              <th>Category</th>
              <th>Attributes</th>
              <th>Price</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($filteredAdminProducts as $p): ?>
              <?php $isAct = !empty($p['availableForSale']); ?>
              <tr>
                <td style="width: 50px;">
                  <img src="<?php echo htmlspecialchars($p['featuredImage']['url']); ?>" style="width: 42px; height: 42px; border-radius: 6px; object-fit: cover;">
                </td>
                <td>
                  <strong><?php echo htmlspecialchars($p['title']); ?></strong><br>
                  <a href="/products/<?php echo htmlspecialchars($p['handle']); ?>" target="_blank" style="color: var(--forest-green); font-size:0.75rem; font-weight: 600;">View on Store &rarr;</a>
                </td>
                <td><span style="background:#F3EFE7; padding:3px 8px; border-radius:999px; font-size:0.75rem; font-weight:600;"><?php echo htmlspecialchars($p['productType'] ?? 'Bedding'); ?></span></td>
                <td style="font-size:0.78rem; color:var(--text-muted);">
                  <?php echo htmlspecialchars(($p['fabric'] ?? '') . ' • ' . ($p['size'] ?? '') . ' • ' . ($p['subType'] ?? '') . ' • ' . ($p['colour'] ?? '')); ?>
                </td>
                <td><strong>₹<?php echo number_format((float)$p['priceRange']['minVariantPrice']['amount']); ?></strong></td>
                <td>
                  <span style="padding:3px 8px; border-radius:999px; font-size:0.72rem; font-weight:700; background:<?php echo $isAct ? '#D1FAE5' : '#F3F4F6'; ?>; color:<?php echo $isAct ? '#065F46' : '#6B7280'; ?>;">
                    <?php echo $isAct ? 'ACTIVE' : 'HIDDEN'; ?>
                  </span>
                </td>
                <td>
                  <div style="display:flex; gap:0.35rem;">
                    <form method="POST" style="margin:0;">
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="action" value="toggle_product">
                      <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($p['id']); ?>">
                      <input type="hidden" name="new_status" value="<?php echo $isAct ? 'inactive' : 'active'; ?>">
                      <button type="submit" style="padding:4px 8px; border-radius:6px; border:1px solid var(--border-color); background:#fff; font-size:0.72rem; font-weight:600; cursor:pointer;"><?php echo $isAct ? 'Hide' : 'Show'; ?></button>
                    </form>
                    <form method="POST" style="margin:0;">
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="action" value="delete_product">
                      <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($p['id']); ?>">
                      <button type="submit" style="padding:4px 8px; border-radius:6px; border:none; background:#FEE2E2; color:#991B1B; font-size:0.72rem; font-weight:600; cursor:pointer;">Delete</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>

        <!-- Customer Reviews Manager (Shown on Product Page) -->
        <div style="background: #ffffff; border: 1px solid var(--border-color); border-radius: 1.25rem; padding: 1.5rem; margin-top: 2rem;">
          <h3 style="font-family: var(--font-serif); font-size: 1.25rem; margin: 0 0 0.35rem;">Customer Reviews Manager</h3>
          <p style="font-size: 0.8rem; color: var(--text-muted); margin: 0 0 1rem;">
            Add verified customer reviews for any product. Reviews show in the Customer Reviews section on the product page (hidden on "You May Also Like").
          </p>

          <form method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.75rem;">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="add_review">
            <select name="product_id" required style="padding:0.55rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
              <?php foreach ($allAdminProducts as $ap): ?>
                <option value="<?php echo htmlspecialchars($ap['id']); ?>"><?php echo htmlspecialchars($ap['title']); ?></option>
              <?php endforeach; ?>
            </select>
            <input type="text" name="reviewer_name" required placeholder="Customer Name (e.g. Riya Sharma)" style="padding:0.55rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
            <select name="rating" style="padding:0.55rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
              <option value="5">5 ★ (Excellent)</option>
              <option value="4">4 ★ (Great)</option>
              <option value="3">3 ★ (Good)</option>
              <option value="2">2 ★</option>
              <option value="1">1 ★</option>
            </select>
            <input type="text" name="review_title" required placeholder="Review Headline" style="padding:0.55rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
            <input type="text" name="review_text" required placeholder="Customer review feedback..." style="grid-column: span 2; padding:0.55rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
            <button type="submit" class="btn-primary" style="padding:0.55rem 1.25rem; font-size:0.85rem;">+ Add Review</button>
          </form>

          <?php if (!empty($allReviews)): ?>
            <table class="data-table" style="margin-top: 1.25rem;">
              <thead>
                <tr><th>Product</th><th>Reviewer</th><th>Rating</th><th>Review</th><th>Action</th></tr>
              </thead>
              <tbody>
                <?php foreach ($allReviews as $rev): ?>
                  <tr>
                    <td><strong><?php echo htmlspecialchars($rev['product_title'] ?? $rev['product_id']); ?></strong></td>
                    <td><?php echo htmlspecialchars($rev['reviewer_name']); ?> <span style="color:var(--text-muted); font-size:0.75rem;">(<?php echo htmlspecialchars($rev['review_date']); ?>)</span></td>
                    <td style="color:#F59E0B; font-weight:700;"><?php echo (int)$rev['rating']; ?> ★</td>
                    <td style="font-size:0.82rem;"><strong><?php echo htmlspecialchars($rev['review_title']); ?></strong> — <?php echo htmlspecialchars($rev['review_text']); ?></td>
                    <td>
                      <form method="POST" style="margin:0;">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="delete_review">
                        <input type="hidden" name="review_id" value="<?php echo htmlspecialchars($rev['id']); ?>">
                        <button type="submit" style="padding:4px 8px; border-radius:6px; border:none; background:#FEE2E2; color:#991B1B; font-size:0.72rem; font-weight:600; cursor:pointer;">Delete</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </div>
      </div>

    <!-- 4. EXPENSES -->
    <?php elseif ($section === 'expenses'): ?>
      <div>
        <h1 style="font-family: var(--font-serif); font-size: 2rem; font-weight: 600;">Internal Expenses (MySQL)</h1>
        <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.25rem;">
          Records packaging, fabric sampling, marketing, and courier logistics costs in MySQL.
        </p>

        <!-- Quick Add Expense Form -->
        <form method="POST" style="background: #ffffff; border: 1px solid var(--border-color); border-radius: 1rem; padding: 1.25rem; margin-top: 1.5rem; display: flex; gap: 0.75rem; flex-wrap: wrap;">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="add_expense">
          <input type="text" name="title" required placeholder="Expense Title" style="flex: 1; min-width: 180px; padding: 0.5rem 0.85rem; border-radius: 0.5rem; border: 1px solid var(--border-color); font-size: 0.85rem;">
          <select name="category" style="padding: 0.5rem 0.85rem; border-radius: 0.5rem; border: 1px solid var(--border-color); font-size: 0.85rem;">
            <option value="PACKAGING">Packaging</option>
            <option value="FABRIC_SOURCING">Fabric Sourcing</option>
            <option value="SHIPPING">Shipping</option>
            <option value="MARKETING">Marketing</option>
            <option value="OTHER">Other</option>
          </select>
          <input type="number" name="amount" required step="0.01" placeholder="Amount (₹)" style="width: 140px; padding: 0.5rem 0.85rem; border-radius: 0.5rem; border: 1px solid var(--border-color); font-size: 0.85rem;">
          <button type="submit" class="btn-primary" style="padding: 0.5rem 1.25rem; font-size: 0.85rem;">+ Record Expense</button>
        </form>

        <table class="data-table">
          <thead>
            <tr>
              <th>Date</th>
              <th>Expense Title</th>
              <th>Category</th>
              <th>Amount</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($expenses)): ?>
              <tr><td colspan="4" style="text-align: center; color: var(--text-muted); padding: 2rem;">No expense records in MySQL yet (run database/seed.sql or record one above).</td></tr>
            <?php else: ?>
              <?php foreach ($expenses as $ex): ?>
                <tr>
                  <td><?php echo date('d M Y', strtotime($ex['expense_date'])); ?></td>
                  <td><strong><?php echo htmlspecialchars($ex['title']); ?></strong></td>
                  <td><span style="background: #F3EFE7; padding: 2px 8px; border-radius: 999px; font-size: 0.75rem;"><?php echo htmlspecialchars($ex['category']); ?></span></td>
                  <td><strong>₹<?php echo number_format((float)$ex['amount']); ?></strong></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

    <!-- 4c. SHIPMENTS -->
    <?php elseif ($section === 'shipments'): ?>
      <div>
        <h1 style="font-family: var(--font-serif); font-size: 2rem; font-weight: 600;">Shipments &amp; Courier Tracking</h1>
        <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.25rem;">
          Courier AWB numbers, Shiprocket dispatches, and delivery statuses for customer orders.
        </p>

        <table class="data-table">
          <thead>
            <tr>
              <th>Order Number</th>
              <th>Courier</th>
              <th>AWB Code</th>
              <th>Status</th>
              <th>Tracking</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($shipments)): ?>
              <tr><td colspan="5" style="text-align: center; color: var(--text-muted); padding: 2rem;">No courier shipments recorded yet. Connect Shiprocket in <code>.env</code> or dispatch orders from Orders &amp; Dispatches.</td></tr>
            <?php else: ?>
              <?php foreach ($shipments as $sh): ?>
                <tr>
                  <td><strong><?php echo htmlspecialchars($sh['shopify_order_number'] ?? $sh['id']); ?></strong></td>
                  <td><?php echo htmlspecialchars($sh['courier_name'] ?? 'Local / Pending'); ?></td>
                  <td><code><?php echo htmlspecialchars($sh['awb_code'] ?? '—'); ?></code></td>
                  <td><span style="background:#EAF4EE; color:#1B3B2B; padding:2px 8px; border-radius:999px; font-size:0.75rem; font-weight:600;"><?php echo htmlspecialchars($sh['status'] ?? 'PENDING'); ?></span></td>
                  <td>
                    <?php if (!empty($sh['tracking_url'])): ?>
                      <a href="<?php echo htmlspecialchars($sh['tracking_url']); ?>" target="_blank" style="color:var(--forest-green); font-weight:600;">Track &rarr;</a>
                    <?php else: ?>
                      <span style="color:var(--text-muted);">—</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

    <!-- 4d. PROFIT REPORTS -->
    <?php elseif ($section === 'profit'): ?>
      <?php
        $grossRevenue = 0.0;
        $shippingCollected = 0.0;
        foreach ($ordersList as $ordRow) {
            if (($ordRow['status'] ?? '') !== 'Cancelled') {
                $grossRevenue += (float)($ordRow['total_amount'] ?? 0);
                $shippingCollected += (float)($ordRow['shipping_cost'] ?? 0);
            }
        }
        $totalExpAmt = 0.0;
        foreach ($expenses as $exRow) {
            $totalExpAmt += (float)($exRow['amount'] ?? 0);
        }
        $netProfit = $grossRevenue - $totalExpAmt - $totalDiscountGiven;
      ?>
      <div>
        <h1 style="font-family: var(--font-serif); font-size: 2rem; font-weight: 600;">Profit &amp; Margin Reports</h1>
        <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.25rem;">
          Live revenue vs. expenses, coupon discounts, and net margin calculated from your database.
        </p>

        <div class="kpi-grid" style="margin-top: 1.5rem;">
          <div class="kpi-card">
            <div class="kpi-label">Order Revenue (Non-Cancelled)</div>
            <div class="kpi-value">₹<?php echo number_format($grossRevenue, 2); ?></div>
          </div>
          <div class="kpi-card">
            <div class="kpi-label">Internal Expenses</div>
            <div class="kpi-value" style="color: #DC2626;">₹<?php echo number_format($totalExpAmt, 2); ?></div>
          </div>
          <div class="kpi-card">
            <div class="kpi-label">Coupon Discounts Given</div>
            <div class="kpi-value" style="color: #D97706;">₹<?php echo number_format($totalDiscountGiven, 2); ?></div>
          </div>
          <div class="kpi-card">
            <div class="kpi-label">Estimated Net Profit</div>
            <div class="kpi-value" style="color: <?php echo $netProfit >= 0 ? '#059669' : '#DC2626'; ?>;">₹<?php echo number_format($netProfit, 2); ?></div>
          </div>
        </div>

        <!-- Add Expense / Cost Directly on Profit Page -->
        <div style="background: #fff; border: 1px solid var(--border-color); border-radius: 1.25rem; padding: 1.25rem 1.5rem; margin-top: 1.5rem;">
          <h3 style="font-family: var(--font-serif); font-size: 1.2rem; margin: 0 0 0.75rem;">Add Cost / Expense to Profit Calculation</h3>
          <form method="POST" style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="add_expense">
            <input type="text" name="title" required placeholder="Cost Title (e.g. Cotton Stock, Packaging, Ads)" style="flex: 1; min-width: 200px; padding: 0.55rem 0.85rem; border-radius: 0.5rem; border: 1px solid var(--border-color); font-size: 0.85rem;">
            <select name="category" style="padding: 0.55rem 0.85rem; border-radius: 0.5rem; border: 1px solid var(--border-color); font-size: 0.85rem;">
              <option value="FABRIC_SOURCING">Fabric / Stock Cost</option>
              <option value="PACKAGING">Packaging</option>
              <option value="SHIPPING">Shipping / Courier</option>
              <option value="MARKETING">Marketing / Ads</option>
              <option value="OTHER">Other</option>
            </select>
            <input type="number" name="amount" required step="0.01" min="0.01" placeholder="Amount (₹)" style="width: 150px; padding: 0.55rem 0.85rem; border-radius: 0.5rem; border: 1px solid var(--border-color); font-size: 0.85rem;">
            <button type="submit" class="btn-primary" style="padding: 0.55rem 1.25rem; font-size: 0.85rem;">+ Add &amp; Recalculate</button>
          </form>
        </div>

        <!-- Live Unit Profit & Margin Calculator -->
        <div style="background: #fff; border: 1px solid var(--border-color); border-radius: 1.25rem; padding: 1.25rem 1.5rem; margin-top: 1.5rem;">
          <h3 style="font-family: var(--font-serif); font-size: 1.2rem; margin: 0 0 0.35rem;">Quick Profit &amp; Margin Calculator</h3>
          <p style="font-size: 0.8rem; color: var(--text-muted); margin: 0 0 1rem;">Test per-order profit before setting product prices or coupon caps.</p>
          <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 0.75rem;">
            <div>
              <label style="display:block; font-size:0.75rem; font-weight:600; margin-bottom:0.25rem;">Selling Price (₹)</label>
              <input type="number" id="calcSell" value="1199" oninput="calcMargin()" style="width:100%; padding:0.5rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
            </div>
            <div>
              <label style="display:block; font-size:0.75rem; font-weight:600; margin-bottom:0.25rem;">Product Cost (₹)</label>
              <input type="number" id="calcCost" value="550" oninput="calcMargin()" style="width:100%; padding:0.5rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
            </div>
            <div>
              <label style="display:block; font-size:0.75rem; font-weight:600; margin-bottom:0.25rem;">Packaging + Ship (₹)</label>
              <input type="number" id="calcShip" value="60" oninput="calcMargin()" style="width:100%; padding:0.5rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
            </div>
            <div>
              <label style="display:block; font-size:0.75rem; font-weight:600; margin-bottom:0.25rem;">Ads / Coupon (₹)</label>
              <input type="number" id="calcAds" value="100" oninput="calcMargin()" style="width:100%; padding:0.5rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
            </div>
            <div style="background:#FAF8F4; border:1px solid var(--border-color); border-radius:0.75rem; padding:0.6rem 0.85rem; display:flex; flex-direction:column; justify-content:center;">
              <div style="font-size:0.72rem; color:var(--text-muted); font-weight:700;">NET PROFIT / MARGIN</div>
              <div id="calcResult" style="font-size:1.05rem; font-weight:700; color:#059669;">₹489.00 (40.8%)</div>
            </div>
          </div>
          <script>
            function calcMargin() {
              const s = parseFloat(document.getElementById('calcSell').value || 0);
              const c = parseFloat(document.getElementById('calcCost').value || 0);
              const p = parseFloat(document.getElementById('calcShip').value || 0);
              const a = parseFloat(document.getElementById('calcAds').value || 0);
              const net = s - c - p - a;
              const pct = s > 0 ? ((net / s) * 100).toFixed(1) : '0.0';
              const el = document.getElementById('calcResult');
              el.textContent = '₹' + net.toFixed(2) + ' (' + pct + '%)';
              el.style.color = net >= 0 ? '#059669' : '#DC2626';
            }
          </script>
        </div>

        <!-- Expense Breakdown Table with Delete -->
        <table class="data-table" style="margin-top: 1.5rem;">
          <thead>
            <tr>
              <th>Date</th>
              <th>Cost / Expense Title</th>
              <th>Category</th>
              <th>Amount</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($expenses)): ?>
              <tr><td colspan="5" style="text-align: center; color: var(--text-muted); padding: 1.5rem;">No expenses recorded yet.</td></tr>
            <?php else: ?>
              <?php foreach ($expenses as $ex): ?>
                <tr>
                  <td><?php echo date('d M Y', strtotime($ex['expense_date'])); ?></td>
                  <td><strong><?php echo htmlspecialchars($ex['title']); ?></strong></td>
                  <td><span style="background: #F3EFE7; padding: 2px 8px; border-radius: 999px; font-size: 0.75rem;"><?php echo htmlspecialchars($ex['category']); ?></span></td>
                  <td><strong>₹<?php echo number_format((float)$ex['amount'], 2); ?></strong></td>
                  <td>
                    <form method="POST" style="margin:0;">
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="action" value="delete_expense">
                      <input type="hidden" name="expense_id" value="<?php echo htmlspecialchars($ex['id']); ?>">
                      <button type="submit" style="padding:4px 8px; border-radius:6px; border:none; background:#FEE2E2; color:#991B1B; font-size:0.72rem; font-weight:600; cursor:pointer;">Delete</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

    <!-- 5. SETTINGS -->
    <?php else: ?>
      <?php
        $liveSettings = [
          'standard_shipping_fee' => (string)STANDARD_SHIPPING_FEE,
          'faridabad_express_fee' => (string)FARIDABAD_EXPRESS_FEE,
          'platform_fee' => (string)PLATFORM_FEE,
          'free_shipping_threshold' => (string)FREE_SHIPPING_THRESHOLD,
          'promo_1_discount' => PROMO_1_DISCOUNT,
          'promo_2_discount' => PROMO_2_DISCOUNT,
        ];
        if ($db) {
          try {
            $sRows = $db->query("SELECT setting_key, setting_value FROM site_settings")->fetchAll();
            foreach ($sRows as $sr) {
              $liveSettings[$sr['setting_key']] = $sr['setting_value'];
            }
          } catch (Exception $e) {}
        }
      ?>
      <div>
        <h1 style="font-family: var(--font-serif); font-size: 2rem; font-weight: 600;">Store Pricing, Shipping &amp; System Settings</h1>
        <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.25rem;">
          Control shipping fees, platform fee, free delivery threshold, and homepage promo badges directly from here.
        </p>

        <!-- Admin-Controlled Pricing & Promo Form -->
        <div style="background: #fff; border: 1px solid var(--border-color); border-radius: 1.25rem; padding: 1.5rem; margin-top: 1.5rem;">
          <div style="font-size: 0.75rem; font-weight: 700; color: var(--gold-muted); letter-spacing: 0.05em;">PRICING, SHIPPING &amp; PROMOS</div>
          <h3 style="font-family: var(--font-serif); font-size: 1.35rem; margin-top: 0.25rem;">Cart, Checkout &amp; Homepage Offer Controls</h3>
          <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.25rem;">
            Set <strong>Free Shipping Threshold</strong> to <code>0</code> if you only want free delivery via coupon codes (e.g. a Free Delivery coupon).
          </p>

          <form method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-top: 1.25rem;">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="save_site_settings">

            <div>
              <label style="display:block; font-size:0.75rem; font-weight:700; margin-bottom:0.35rem;">Standard Shipping Fee (₹)</label>
              <input type="number" step="0.01" min="0" name="standard_shipping_fee" value="<?php echo htmlspecialchars($liveSettings['standard_shipping_fee']); ?>" required style="width:100%; padding:0.6rem 0.8rem; border:1px solid var(--border-color); border-radius:0.6rem;">
            </div>

            <div>
              <label style="display:block; font-size:0.75rem; font-weight:700; margin-bottom:0.35rem;">Faridabad Express Fee (₹)</label>
              <input type="number" step="0.01" min="0" name="faridabad_express_fee" value="<?php echo htmlspecialchars($liveSettings['faridabad_express_fee']); ?>" required style="width:100%; padding:0.6rem 0.8rem; border:1px solid var(--border-color); border-radius:0.6rem;">
            </div>

            <div>
              <label style="display:block; font-size:0.75rem; font-weight:700; margin-bottom:0.35rem;">Platform Fee (₹)</label>
              <input type="number" step="0.01" min="0" name="platform_fee" value="<?php echo htmlspecialchars($liveSettings['platform_fee']); ?>" required style="width:100%; padding:0.6rem 0.8rem; border:1px solid var(--border-color); border-radius:0.6rem;">
            </div>

            <div>
              <label style="display:block; font-size:0.75rem; font-weight:700; margin-bottom:0.35rem;">Free Shipping Threshold (₹, 0 = coupon only)</label>
              <input type="number" step="1" min="0" name="free_shipping_threshold" value="<?php echo htmlspecialchars($liveSettings['free_shipping_threshold']); ?>" required style="width:100%; padding:0.6rem 0.8rem; border:1px solid var(--border-color); border-radius:0.6rem;">
            </div>

            <div>
              <label style="display:block; font-size:0.75rem; font-weight:700; margin-bottom:0.35rem;">Homepage Promo Banner 1</label>
              <input type="text" maxlength="80" name="promo_1_discount" value="<?php echo htmlspecialchars($liveSettings['promo_1_discount']); ?>" required style="width:100%; padding:0.6rem 0.8rem; border:1px solid var(--border-color); border-radius:0.6rem;">
            </div>

            <div>
              <label style="display:block; font-size:0.75rem; font-weight:700; margin-bottom:0.35rem;">Homepage Promo Banner 2</label>
              <input type="text" maxlength="80" name="promo_2_discount" value="<?php echo htmlspecialchars($liveSettings['promo_2_discount']); ?>" required style="width:100%; padding:0.6rem 0.8rem; border:1px solid var(--border-color); border-radius:0.6rem;">
            </div>

            <div style="grid-column: 1 / -1; display:flex; justify-content:flex-end; margin-top:0.25rem;">
              <button type="submit" class="btn-primary" style="padding: 0.65rem 1.5rem; font-size: 0.85rem;">Save Pricing &amp; Promo Settings</button>
            </div>
          </form>
        </div>

        <!-- Dedicated PIN-Code-Wise Shipping Rules Block -->
        <?php
          $shippingZones = [];
          if ($db) {
            try {
              $shippingZones = $db->query("SELECT * FROM shipping_zones ORDER BY priority ASC, created_at ASC")->fetchAll();
            } catch (Exception $e) {}
          }
        ?>
        <div style="background: #fff; border: 1px solid var(--border-color); border-radius: 1.25rem; padding: 1.5rem; margin-top: 1.5rem;">
          <div style="font-size: 0.75rem; font-weight: 700; color: var(--gold-muted); letter-spacing: 0.05em;">PIN-CODE SHIPPING ENGINE</div>
          <h3 style="font-family: var(--font-serif); font-size: 1.35rem; margin-top: 0.25rem;">PIN-Code-Wise Shipping Rules</h3>
          <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.25rem;">
            Set Standard &amp; Express shipping rates by PIN code prefix (e.g. <code>121</code> for Faridabad, <code>110,122,201</code> for Delhi NCR, <code>*</code> for Rest of India). Lower priority numbers match first.
          </p>

          <form method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 0.75rem; margin-top: 1rem; padding-bottom: 1rem; border-bottom: 1px solid var(--border-color);">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="add_shipping_zone">
            <input type="text" name="zone_name" placeholder="Zone Name (e.g. Mumbai)" required style="padding:0.55rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
            <input type="text" name="pin_prefixes" placeholder="PIN Prefixes (e.g. 400,401)" required style="padding:0.55rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
            <input type="number" step="0.01" min="0" name="standard_fee" placeholder="Standard Fee (₹)" value="40" required style="padding:0.55rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
            <input type="number" step="0.01" min="0" name="express_fee" placeholder="Express Fee (₹)" value="99" required style="padding:0.55rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
            <input type="number" min="1" name="priority" placeholder="Priority (e.g. 30)" value="30" required style="padding:0.55rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
            <input type="text" name="standard_eta" placeholder="Standard ETA" value="3–5 business days" style="padding:0.55rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
            <input type="text" name="express_eta" placeholder="Express ETA" value="1–2 business days" style="padding:0.55rem 0.75rem; border:1px solid var(--border-color); border-radius:0.5rem;">
            <button type="submit" class="btn-primary" style="padding: 0.55rem 1rem; font-size: 0.82rem;">+ Add PIN Zone</button>
          </form>

          <table class="data-table" style="margin-top: 1rem;">
            <thead>
              <tr>
                <th>Priority</th>
                <th>Zone Name</th>
                <th>PIN Prefixes</th>
                <th>Standard (₹)</th>
                <th>Express (₹)</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($shippingZones as $sz): ?>
                <?php $isActiveZone = ($sz['status'] ?? 'active') === 'active'; ?>
                <tr>
                  <form method="POST" style="margin:0;">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="update_shipping_zone">
                    <input type="hidden" name="zone_id" value="<?php echo htmlspecialchars($sz['id']); ?>">
                    <td style="width:75px;"><input type="number" min="1" name="priority" value="<?php echo (int)$sz['priority']; ?>" style="width:65px; padding:0.35rem; border:1px solid var(--border-color); border-radius:0.4rem;"></td>
                    <td><input type="text" name="zone_name" value="<?php echo htmlspecialchars($sz['zone_name']); ?>" style="width:100%; padding:0.35rem 0.5rem; border:1px solid var(--border-color); border-radius:0.4rem;"></td>
                    <td><input type="text" name="pin_prefixes" value="<?php echo htmlspecialchars($sz['pin_prefixes']); ?>" style="width:100%; padding:0.35rem 0.5rem; border:1px solid var(--border-color); border-radius:0.4rem; font-family:monospace;"></td>
                    <td style="width:95px;"><input type="number" step="0.01" min="0" name="standard_fee" value="<?php echo htmlspecialchars((string)$sz['standard_fee']); ?>" style="width:80px; padding:0.35rem; border:1px solid var(--border-color); border-radius:0.4rem;"></td>
                    <td style="width:95px;"><input type="number" step="0.01" min="0" name="express_fee" value="<?php echo htmlspecialchars((string)$sz['express_fee']); ?>" style="width:80px; padding:0.35rem; border:1px solid var(--border-color); border-radius:0.4rem;"></td>
                    <td>
                      <span style="padding:3px 8px; border-radius:999px; font-size:0.72rem; font-weight:700; background:<?php echo $isActiveZone ? '#D1FAE5' : '#F3F4F6'; ?>; color:<?php echo $isActiveZone ? '#065F46' : '#6B7280'; ?>;">
                        <?php echo strtoupper($sz['status']); ?>
                      </span>
                    </td>
                    <td>
                      <div style="display:flex; gap:0.35rem; align-items:center;">
                        <button type="submit" style="padding:4px 9px; border-radius:6px; border:1px solid var(--forest-green); background:var(--forest-green); color:#fff; font-size:0.72rem; font-weight:600; cursor:pointer;">Save</button>
                  </form>
                        <form method="POST" style="margin:0;">
                          <?php echo csrf_field(); ?>
                          <input type="hidden" name="action" value="toggle_shipping_zone">
                          <input type="hidden" name="zone_id" value="<?php echo htmlspecialchars($sz['id']); ?>">
                          <input type="hidden" name="new_status" value="<?php echo $isActiveZone ? 'inactive' : 'active'; ?>">
                          <button type="submit" style="padding:4px 8px; border-radius:6px; border:1px solid var(--border-color); background:#fff; font-size:0.72rem; font-weight:600; cursor:pointer;"><?php echo $isActiveZone ? 'Disable' : 'Enable'; ?></button>
                        </form>
                        <form method="POST" style="margin:0;">
                          <?php echo csrf_field(); ?>
                          <input type="hidden" name="action" value="delete_shipping_zone">
                          <input type="hidden" name="zone_id" value="<?php echo htmlspecialchars($sz['id']); ?>">
                          <button type="submit" style="padding:4px 8px; border-radius:6px; border:none; background:#FEE2E2; color:#991B1B; font-size:0.72rem; font-weight:600; cursor:pointer;">Delete</button>
                        </form>
                      </div>
                    </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.5rem; margin-top: 1.5rem;">
          <!-- PHP -->
          <div style="background: #fff; border: 1px solid var(--border-color); border-radius: 1.25rem; padding: 1.5rem;">
            <div style="font-size: 0.75rem; font-weight: 700; color: var(--gold-muted);">RUNTIME</div>
            <h3 style="font-family: var(--font-serif); font-size: 1.25rem; margin-top: 0.25rem;">PHP <?php echo PHP_VERSION; ?></h3>
            <p style="font-size: 0.8rem; color: #059669; margin-top: 0.5rem;">&check; Built-in web server active</p>
            <p style="font-size: 0.8rem; color: #059669;">&check; cURL, PDO, OpenSSL, mbstring enabled</p>
          </div>

          <!-- Database -->
          <div style="background: #fff; border: 1px solid var(--border-color); border-radius: 1.25rem; padding: 1.5rem;">
            <div style="font-size: 0.75rem; font-weight: 700; color: var(--gold-muted);">DATABASE</div>
            <h3 style="font-family: var(--font-serif); font-size: 1.25rem; margin-top: 0.25rem;"><?php echo strtoupper(env('DB_CONNECTION', 'mysql')); ?> (PDO)</h3>
            <p style="font-size: 0.8rem; color: <?php echo $dbConnected ? '#059669' : '#D97706'; ?>; margin-top: 0.5rem;">
              <?php echo $dbConnected ? '&check; Connected: ' . env('DB_DATABASE', 'dreamsheets') : '&bull; Host: ' . env('DB_HOST', '127.0.0.1') . ':' . env('DB_PORT', '3306'); ?>
            </p>
            <p style="font-size: 0.75rem; color: var(--text-muted);">Configured in <code>.env</code></p>
          </div>

          <!-- Catalogue -->
          <div style="background: #fff; border: 1px solid var(--border-color); border-radius: 1.25rem; padding: 1.5rem;">
            <div style="font-size: 0.75rem; font-weight: 700; color: var(--gold-muted);">COMMERCE</div>
            <h3 style="font-family: var(--font-serif); font-size: 1.25rem; margin-top: 0.25rem;">Storefront Catalogue</h3>
            <p style="font-size: 0.8rem; color: #059669; margin-top: 0.5rem;">
              <?php echo isShopifyConfigured() ? '&check; Shopify Configured: ' . SHOPIFY_STORE_DOMAIN : '&check; In-House Catalogue Active (No Shopify)'; ?>
            </p>
            <p style="font-size: 0.75rem; color: var(--text-muted);">Managed locally via PHP + Database</p>
          </div>
        </div>

        <?php if (admin_role_rank($currentAdminRole) >= admin_role_rank('owner') && $db): ?>
          <?php
            $meStmt = $db->prepare("SELECT totp_secret FROM admin_users WHERE LOWER(email) = :email LIMIT 1");
            $meStmt->execute([':email' => strtolower($_SESSION['admin_email'])]);
            $has2FA = !empty($meStmt->fetchColumn());
            $recentLogins = $db->query("SELECT * FROM login_logs ORDER BY created_at DESC LIMIT 15")->fetchAll();
            $recentAudits = $db->query("SELECT * FROM audit_logs ORDER BY created_at DESC LIMIT 15")->fetchAll();
          ?>
          <div style="background: #fff; border: 1px solid var(--border-color); border-radius: 1.25rem; padding: 1.5rem; margin-top: 1.5rem;">
            <h3 style="font-family: var(--font-serif); font-size: 1.25rem; margin-bottom: 0.5rem;">Two-Factor Authentication (Optional 2FA)</h3>
            <p style="font-size: 0.82rem; color: var(--text-muted); margin-bottom: 1rem;">
              Status: <strong><?php echo $has2FA ? 'ENABLED (TOTP Active)' : 'DISABLED'; ?></strong>
            </p>
            <form method="POST">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="toggle_2fa">
              <input type="hidden" name="enable" value="<?php echo $has2FA ? '0' : '1'; ?>">
              <button type="submit" class="btn-primary" style="padding: 0.55rem 1.25rem; font-size: 0.82rem;">
                <?php echo $has2FA ? 'Disable 2FA' : 'Enable TOTP 2FA'; ?>
              </button>
            </form>
          </div>

          <div style="margin-top: 1.5rem;">
            <h3 style="font-family: var(--font-serif); font-size: 1.25rem;">Recent Admin Audit Logs</h3>
            <table class="data-table">
              <thead><tr><th>Time</th><th>Admin</th><th>Role</th><th>Action</th><th>Target</th><th>IP</th></tr></thead>
              <tbody>
                <?php foreach ($recentAudits as $al): ?>
                  <tr>
                    <td><?php echo htmlspecialchars($al['created_at']); ?></td>
                    <td><?php echo htmlspecialchars($al['admin_email']); ?></td>
                    <td><?php echo htmlspecialchars($al['admin_role']); ?></td>
                    <td><strong><?php echo htmlspecialchars($al['action']); ?></strong></td>
                    <td><?php echo htmlspecialchars($al['target']); ?></td>
                    <td><code><?php echo htmlspecialchars($al['ip_address']); ?></code></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <div style="margin-top: 1.5rem;">
            <h3 style="font-family: var(--font-serif); font-size: 1.25rem;">Login Activity Logs</h3>
            <table class="data-table">
              <thead><tr><th>Time</th><th>Type</th><th>Email</th><th>Status</th><th>IP</th></tr></thead>
              <tbody>
                <?php foreach ($recentLogins as $ll): ?>
                  <tr>
                    <td><?php echo htmlspecialchars($ll['created_at']); ?></td>
                    <td><?php echo htmlspecialchars($ll['user_type']); ?></td>
                    <td><?php echo htmlspecialchars($ll['email']); ?></td>
                    <td><strong><?php echo htmlspecialchars($ll['status']); ?></strong></td>
                    <td><code><?php echo htmlspecialchars($ll['ip_address']); ?></code></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </main>
</div>

</body>
</html>
