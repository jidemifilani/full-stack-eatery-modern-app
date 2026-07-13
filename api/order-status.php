<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store');

runOrderAutomation();

$orderNum = trim($_GET['order'] ?? '');
if (!$orderNum || !preg_match('/^ORD-[A-F0-9]{8}$/i', $orderNum)) {
    http_response_code(400);
    echo json_encode(['error' => 'invalid order number']);
    exit;
}

$db   = getDB();
$stmt = $db->prepare("SELECT status, payment_status, updated_at, user_id FROM orders WHERE order_number = ?");
$stmt->execute([$orderNum]);
$row  = $stmt->fetch();

if (!$row) {
    http_response_code(404);
    echo json_encode(['error' => 'not found']);
    exit;
}

// Ownership check: logged-in users can only poll their own orders;
// guests can only poll orders stored in their session from checkout.
if (isLoggedIn()) {
    if ($row['user_id'] && (int)$row['user_id'] !== (int)$_SESSION['user_id'] && !isAdminLoggedIn()) {
        http_response_code(403);
        echo json_encode(['error' => 'forbidden']);
        exit;
    }
} else {
    $guestOrders = $_SESSION['guest_orders'] ?? [];
    if (!in_array($orderNum, $guestOrders, true) && !isAdminLoggedIn()) {
        http_response_code(403);
        echo json_encode(['error' => 'forbidden']);
        exit;
    }
}

echo json_encode([
    'status'         => $row['status'],
    'payment_status' => $row['payment_status'],
    'updated_at'     => $row['updated_at'],
]);
