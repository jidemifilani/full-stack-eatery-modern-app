<?php
/**
 * PHP built-in dev-server router.
 * Run with: php -S localhost:8080 router.php
 *
 * Maps clean URLs (/menu, /login, …) to PHP files.
 * Also passes .php URLs through so existing redirect() calls still work.
 * Static assets (css, js, images) are served directly.
 */

$uri  = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri  = rtrim($uri, '/') ?: '/';
$root = __DIR__;

// ── 1. Serve static files unchanged ─────────────────────────────
if ($uri !== '/' && file_exists($root . $uri)) {
    $ext = strtolower(pathinfo($uri, PATHINFO_EXTENSION));
    $static = ['css','js','png','jpg','jpeg','gif','svg','webp','ico',
               'woff','woff2','ttf','eot','map','txt'];
    if (in_array($ext, $static, true)) {
        return false; // let built-in server handle it
    }
}

// ── 2. Route map: clean URL → PHP file ──────────────────────────
$routes = [
    '/'                    => 'index.php',
    '/menu'                => 'menu.php',
    '/about'               => 'about.php',
    '/contact'             => 'contact.php',
    '/reservations'        => 'reservations.php',
    '/login'               => 'login.php',
    '/logout'              => 'logout.php',
    '/register'            => 'register.php',
    '/cart'                => 'cart.php',
    '/checkout'            => 'checkout.php',
    '/track-order'         => 'track-order.php',
    '/order-success'       => 'order-success.php',
    '/my-orders'           => 'my-orders.php',

    // Admin
    '/admin'               => 'admin/index.php',
    '/admin/login'         => 'admin/login.php',
    '/admin/logout'        => 'admin/logout.php',
    '/admin/orders'        => 'admin/orders.php',
    '/admin/order'         => 'admin/order-view.php',
    '/admin/menu'          => 'admin/menu.php',
    '/admin/categories'    => 'admin/categories.php',
    '/admin/settings'      => 'admin/settings.php',
    '/admin/reviews'       => 'admin/reviews.php',
    '/admin/reservations'  => 'admin/reservations.php',

    // API (keep as-is; called by JS)
    '/api/cart-action'     => 'api/cart-action.php',
    '/api/order-status'    => 'api/order-status.php',
];

// ── 3. Also handle legacy .php URLs so redirect() calls still work ─
$phpAliases = [];
foreach ($routes as $clean => $file) {
    $phpAliases['/' . $file] = $file;
}
// Special case: /api/*.php
$phpAliases['/api/cart-action.php']  = 'api/cart-action.php';
$phpAliases['/api/order-status.php'] = 'api/order-status.php';

// ── 4. Resolve ───────────────────────────────────────────────────
$target = $routes[$uri] ?? $phpAliases[$uri] ?? null;

if ($target && file_exists($root . '/' . $target)) {
    // Patch server vars so included scripts see the right name
    $_SERVER['SCRIPT_NAME']     = '/' . $target;
    $_SERVER['SCRIPT_FILENAME'] = $root . '/' . $target;
    include $root . '/' . $target;
    exit;
}

// ── 5. 404 fallback ──────────────────────────────────────────────
http_response_code(404);
echo '<!DOCTYPE html><html><body><h1>404 Not Found</h1></body></html>';
