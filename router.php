<?php
/**
 * DreamSheets - Hardened Server Routing Script
 * - Blocks sensitive files (.env, .git, database/, data/, config/, lib/, includes/, *.sqlite, *.sql, *.log)
 * - Disables PHP execution inside /public/uploads/
 * - Prevents directory traversal / LFI
 * - Hides /admin (returns 404) and routes non-obvious ADMIN_PORTAL_PATH (/ds-control-9x4k)
 */

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// 0. Block path traversal & null bytes
if (strpos($uri, '..') !== false || strpos($uri, "\0") !== false) {
    http_response_code(400);
    echo '400 Bad Request';
    return true;
}

// 1. Block direct access to sensitive files, dotfiles, and internal directories
$blockedPatterns = [
    '#^/\.#',                                                   // .env, .env.local, .git, .htaccess, .next
    '#^/(config|database|data|lib|includes|src|prisma|node_modules)(/|$)#i',
    '#^/public/uploads/.*\.(php\d*|phtml|phar|sh|bat|exe)$#i',  // Disable PHP execution in uploads
    '#\.(sqlite|sqlite3|db|sql|log|env|bak|md|bat|ts|tsx|lock)$#i',
    '#^/(package\.json|package-lock\.json|tsconfig\.json|next\.config\.ts|verify_fix\.js|router\.php)$#i',
];
foreach ($blockedPatterns as $pattern) {
    if (preg_match($pattern, $uri)) {
        http_response_code(403);
        echo '403 Forbidden';
        return true;
    }
}

// 2. Hide obvious /admin paths (return 404 Not Found)
if (preg_match('#^/admin(/|$)#i', $uri)) {
    http_response_code(404);
    echo '404 Not Found';
    return true;
}

// 3. Non-obvious Admin Portal Routing (/ds-control-9x4k)
$adminPortal = '/ds-control-9x4k';
if ($uri === $adminPortal || $uri === $adminPortal . '/' || $uri === $adminPortal . '/index.php') {
    require __DIR__ . '/admin/index.php';
    return true;
}
if ($uri === $adminPortal . '/login' || $uri === $adminPortal . '/login.php') {
    require __DIR__ . '/admin/login.php';
    return true;
}
if ($uri === $adminPortal . '/logout' || $uri === $adminPortal . '/logout.php') {
    require __DIR__ . '/admin/logout.php';
    return true;
}

// 4. Direct static file requests (css, js, images, etc.)
if ($uri !== '/' && file_exists(__DIR__ . $uri) && !is_dir(__DIR__ . $uri)) {
    $realBase = realpath(__DIR__);
    $realFile = realpath(__DIR__ . $uri);
    if ($realFile !== false && str_starts_with($realFile, $realBase)) {
        return false;
    }
    http_response_code(403);
    return true;
}

// 5. /products/[handle]
if (preg_match('#^/products/([a-zA-Z0-9_\-\.]+)/?$#', $uri, $m)) {
    $_GET['handle'] = $m[1];
    require __DIR__ . '/product.php';
    return true;
}

// 6. /collections/[handle] or /collection/[handle]
if (preg_match('#^/(?:collections|collection)/([a-zA-Z0-9_\-\.]+)/?$#', $uri, $m)) {
    $rawHandle = strtolower($m[1]);
    $canonicalMap = [
        'bedsheets'     => 'sheet-sets',
        'pillow-covers' => 'pillowcases',
        'pillows'       => 'pillowcases',
    ];
    $_GET['handle'] = $canonicalMap[$rawHandle] ?? $rawHandle;
    require __DIR__ . '/collection.php';
    return true;
}

// 7. Clean storefront routes
$routes = [
    '/cart'               => '/cart.php',
    '/checkout'           => '/checkout.php',
    '/order-success'      => '/order-success.php',
    '/order-details'      => '/order-details.php',
    '/wishlist'           => '/wishlist.php',
    '/search'             => '/search.php',
    '/about'              => '/about.php',
    '/blogs'              => '/blogs.php',
    '/api/create-order'   => '/api/create-order.php',
    '/api/verify-payment' => '/api/verify-payment.php',
];
$trimmed = rtrim($uri, '/') ?: '/';
if ($trimmed === '/') {
    require __DIR__ . '/index.php';
    return true;
}
if (isset($routes[$trimmed])) {
    require __DIR__ . $routes[$trimmed];
    return true;
}

// 8. Safe fallback: only allow root-level or /api/ .php files inside __DIR__ (prevent LFI)
if (preg_match('#^/(?:api/)?[a-zA-Z0-9_\-]+(?:\.php)?$#', $uri)) {
    $candidate = str_ends_with($uri, '.php') ? __DIR__ . $uri : __DIR__ . $uri . '.php';
    $realBase = realpath(__DIR__);
    $realTarget = realpath($candidate);
    if ($realTarget !== false && str_starts_with($realTarget, $realBase) && is_file($realTarget)) {
        require $realTarget;
        return true;
    }
}

http_response_code(404);
echo '404 Not Found';
return true;
