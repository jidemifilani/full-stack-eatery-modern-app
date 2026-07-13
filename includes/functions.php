<?php
require_once __DIR__ . '/../config/db.php';

// ── Suppress error display in production ──────────────────────────
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// ── Secure session ────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'use_strict_mode'  => 1,
        'cookie_httponly'  => 1,
        'cookie_samesite'  => 'Lax',
        // 'cookie_secure' => 1,  // enable on HTTPS production
    ]);
}

// ── HTTP Security Headers ─────────────────────────────────────────
if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), camera=(), microphone=()');
    // CSP: allow CDNs used by Bootstrap, Bootstrap Icons, Google Fonts, Paystack
    header("Content-Security-Policy: default-src 'self'; "
        . "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://js.paystack.co; "
        . "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com; "
        . "font-src 'self' https://cdn.jsdelivr.net https://fonts.gstatic.com; "
        . "img-src 'self' data:; "
        . "connect-src 'self' https://api.paystack.co; "
        . "frame-src https://js.paystack.co;");
}

// ── CSRF helpers ──────────────────────────────────────────────────
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken()) . '">';
}

function verifyCsrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrfToken(), $token)) {
        http_response_code(403);
        die('Invalid request token. Please go back and try again.');
    }
}

// ── Rate limiting (login brute-force) ────────────────────────────
function checkRateLimit(string $key, int $maxAttempts = 5, int $windowSecs = 300): bool {
    $attempts = $_SESSION['rl'][$key] ?? ['count' => 0, 'reset' => time() + $windowSecs];
    if (time() > $attempts['reset']) {
        $attempts = ['count' => 0, 'reset' => time() + $windowSecs];
    }
    if ($attempts['count'] >= $maxAttempts) return false; // locked
    $attempts['count']++;
    $_SESSION['rl'][$key] = $attempts;
    return true;
}

function resetRateLimit(string $key): void {
    unset($_SESSION['rl'][$key]);
}

function rateLimitRemaining(string $key, int $windowSecs = 300): int {
    $attempts = $_SESSION['rl'][$key] ?? null;
    if (!$attempts || time() > $attempts['reset']) return 0;
    return max(0, $attempts['reset'] - time());
}

// ── Cart helpers ────────────────────────────────────────────────
function cartCount(): int {
    return array_sum(array_column($_SESSION['cart'] ?? [], 'qty'));
}

function cartTotal(): float {
    $total = 0;
    foreach ($_SESSION['cart'] ?? [] as $item) {
        $total += $item['price'] * $item['qty'];
    }
    return $total;
}

function addToCart(int $id, string $name, float $price, int $qty = 1): void {
    if (isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]['qty'] += $qty;
    } else {
        $_SESSION['cart'][$id] = ['id' => $id, 'name' => $name, 'price' => $price, 'qty' => $qty];
    }
}

function removeFromCart(int $id): void {
    unset($_SESSION['cart'][$id]);
}

function updateCartQty(int $id, int $qty): void {
    if ($qty <= 0) {
        removeFromCart($id);
    } else {
        $_SESSION['cart'][$id]['qty'] = $qty;
    }
}

function clearCart(): void {
    $_SESSION['cart'] = [];
}

// ── Auth helpers ─────────────────────────────────────────────────
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

function isAdminLoggedIn(): bool {
    return isset($_SESSION['admin_id']);
}

function requireAdmin(): void {
    if (!isAdminLoggedIn()) {
        header('Location: ' . BASE_URL . '/admin/login.php');
        exit;
    }
}

// ── Flash messages ───────────────────────────────────────────────
function setFlash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function showFlash(): void {
    $f = getFlash();
    if (!$f) return;
    $cls = match($f['type']) {
        'success' => 'success',
        'error'   => 'danger',
        'warning' => 'warning',
        default   => 'info',
    };
    echo "<div class='alert alert-{$cls} alert-dismissible fade show' role='alert'>"
        . htmlspecialchars($f['msg'])
        . "<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
}

// ── Settings helpers ─────────────────────────────────────────────
function getSetting(string $key, string $default = ''): string {
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            $rows = getDB()->query("SELECT setting_key, setting_value FROM settings")->fetchAll();
            foreach ($rows as $row) {
                $cache[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Exception $e) {}
    }
    return $cache[$key] ?? $default;
}

function getAllSettings(): array {
    static $cache = null;
    if ($cache !== null) return $cache;
    $cache = [];
    try {
        $rows = getDB()->query("SELECT setting_key, setting_value FROM settings")->fetchAll();
        foreach ($rows as $row) {
            $cache[$row['setting_key']] = $row['setting_value'];
        }
    } catch (Exception $e) {}
    return $cache;
}

function updateSetting(string $key, string $value): void {
    getDB()->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=?")->execute([$key, $value, $value]);
}

// ── Misc helpers ─────────────────────────────────────────────────
function price(float $amount): string {
    return CURRENCY . number_format($amount, 2);
}

function generateOrderNumber(): string {
    return 'ORD-' . strtoupper(bin2hex(random_bytes(4)));
}

function sanitize(string $val): string {
    return htmlspecialchars(trim($val), ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): never {
    header("Location: $url");
    exit;
}

function menuItemImage(?string $img): string {
    if ($img && file_exists(__DIR__ . '/../uploads/menu/' . $img)) {
        return BASE_URL . '/uploads/menu/' . $img;
    }
    return BASE_URL . '/assets/images/food-placeholder.svg';
}

function logoImage(): string {
    $logo = getSetting('logo');
    if ($logo && file_exists(__DIR__ . '/../uploads/logo/' . $logo)) {
        return BASE_URL . '/uploads/logo/' . $logo;
    }
    return '';
}

function getCategories(): array {
    $db = getDB();
    return $db->query("SELECT * FROM categories WHERE is_active=1 ORDER BY display_order")->fetchAll();
}

function getAllCategories(): array {
    return getDB()->query("SELECT * FROM categories ORDER BY display_order")->fetchAll();
}

function getMenuItems(?int $categoryId = null, bool $featuredOnly = false): array {
    $db = getDB();
    $sql = "SELECT m.*, c.name AS category_name, c.slug AS category_slug
            FROM menu_items m JOIN categories c ON m.category_id = c.id
            WHERE m.is_available = 1 AND c.is_active = 1";
    $params = [];
    if ($categoryId) { $sql .= " AND m.category_id = ?"; $params[] = $categoryId; }
    if ($featuredOnly) { $sql .= " AND m.is_featured = 1"; }
    $sql .= " ORDER BY m.is_featured DESC, m.name";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getMenuItem(int $id): ?array {
    $db = getDB();
    $stmt = $db->prepare("SELECT m.*, c.name AS category_name FROM menu_items m JOIN categories c ON m.category_id=c.id WHERE m.id=?");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function getApprovedReviews(int $limit = 6): array {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM reviews WHERE is_approved=1 ORDER BY created_at DESC LIMIT ?");
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

// ── Order automation ─────────────────────────────────────────────
function runOrderAutomation(): void {
    if (!getSetting('auto_order_enabled', '1')) return;
    $db = getDB();

    $confirmMin = (int)getSetting('auto_confirm_minutes', '2');
    $prepareMin = (int)getSetting('auto_prepare_minutes', '5');
    $readyMin   = (int)getSetting('auto_ready_minutes',   '25');

    if ($confirmMin > 0) {
        $db->prepare(
            "UPDATE orders SET status='confirmed', updated_at=NOW()
             WHERE status='pending' AND payment_status='paid'
             AND created_at <= DATE_SUB(NOW(), INTERVAL ? MINUTE)"
        )->execute([$confirmMin]);
    }
    if ($prepareMin > 0) {
        $db->prepare(
            "UPDATE orders SET status='preparing', updated_at=NOW()
             WHERE status='confirmed'
             AND updated_at <= DATE_SUB(NOW(), INTERVAL ? MINUTE)"
        )->execute([$prepareMin]);
    }
    if ($readyMin > 0) {
        $db->prepare(
            "UPDATE orders SET status='ready', updated_at=NOW()
             WHERE status='preparing'
             AND updated_at <= DATE_SUB(NOW(), INTERVAL ? MINUTE)"
        )->execute([$readyMin]);
    }
}

function uploadImage(array $file, string $dir): ?string {
    if (empty($file['name']) || $file['error'] !== UPLOAD_ERR_OK) return null;
    if ($file['size'] > 3 * 1024 * 1024) return null;

    // Verify real MIME type via magic bytes
    $allowedMime = ['image/jpeg','image/png','image/webp','image/gif'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!in_array($mime, $allowedMime, true)) return null;

    // Verify it's a real image (secondary check)
    if (!getimagesize($file['tmp_name'])) return null;

    $extMap = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'];
    $ext    = $extMap[$mime];

    $uploadDir = __DIR__ . '/../uploads/' . $dir . '/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    // Deny PHP execution in upload directories
    $htaccess = $uploadDir . '.htaccess';
    if (!file_exists($htaccess)) {
        file_put_contents($htaccess, "php_flag engine off\nOptions -ExecCGI -Indexes\n");
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
        return $filename;
    }
    return null;
}
