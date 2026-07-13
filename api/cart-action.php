<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');

// CSRF: accept token from POST body OR X-CSRF-Token header (for AJAX)
$csrfFromPost   = $_POST['csrf_token'] ?? '';
$csrfFromHeader = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
$csrfProvided   = $csrfFromPost ?: $csrfFromHeader;
if (!$csrfProvided || !hash_equals(csrfToken(), $csrfProvided)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid request token']);
    exit;
}

$action = $_POST['action'] ?? '';

switch ($action) {
    case 'add':
        $id    = (int)($_POST['id'] ?? 0);
        $name  = trim($_POST['name'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $qty   = max(1, (int)($_POST['qty'] ?? 1));
        if ($id && $name && $price > 0) {
            // Verify item exists in DB
            $item = getMenuItem($id);
            if ($item) {
                addToCart($id, $item['name'], $item['price'], $qty);
                echo json_encode(['success' => true, 'cart_count' => cartCount(), 'cart_total' => cartTotal()]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Item not found']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid data']);
        }
        break;

    case 'update':
        $id  = (int)($_POST['id'] ?? 0);
        $qty = (int)($_POST['qty'] ?? 0);
        if ($id) {
            updateCartQty($id, $qty);
            echo json_encode(['success' => true, 'cart_count' => cartCount(), 'cart_total' => cartTotal()]);
        } else {
            echo json_encode(['success' => false]);
        }
        break;

    case 'remove':
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            removeFromCart($id);
            echo json_encode(['success' => true, 'cart_count' => cartCount(), 'cart_total' => cartTotal()]);
        } else {
            echo json_encode(['success' => false]);
        }
        break;

    case 'promo':
        $code = strtoupper(trim($_POST['code'] ?? ''));
        if (!$code) { echo json_encode(['success' => false, 'message' => 'Enter a promo code']); break; }

        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM promo_codes WHERE code = ? AND is_active = 1 AND (expires_at IS NULL OR expires_at >= CURDATE()) AND used_count < max_uses");
        $stmt->execute([$code]);
        $promo = $stmt->fetch();

        if (!$promo) {
            echo json_encode(['success' => false, 'message' => 'Invalid or expired promo code']);
            break;
        }

        $subtotal = cartTotal();
        if ($subtotal < $promo['min_order']) {
            echo json_encode(['success' => false, 'message' => 'Minimum order of ' . CURRENCY . number_format($promo['min_order'], 2) . ' required']);
            break;
        }

        $discount = $promo['discount_type'] === 'percentage'
            ? ($subtotal * $promo['discount_value'] / 100)
            : $promo['discount_value'];
        $discount = min($discount, $subtotal);

        $_SESSION['promo_discount'] = $discount;
        $_SESSION['promo_code']     = $code;

        echo json_encode([
            'success'   => true,
            'message'   => 'Promo applied! You save ' . CURRENCY . number_format($discount, 2),
            'discount'  => $discount,
            'new_total' => $subtotal + 500 - $discount,
        ]);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Unknown action']);
}
