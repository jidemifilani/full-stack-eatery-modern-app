<?php
require_once 'includes/functions.php';
$pageTitle = 'Order Placed!';
$orderNum  = $_GET['order'] ?? '';
if (!$orderNum) redirect(BASE_URL . '/');

// Validate format before querying
if (!preg_match('/^ORD-[A-F0-9]{8}$/i', $orderNum)) redirect(BASE_URL . '/');

$db = getDB();
$stmt = $db->prepare("SELECT o.*, oi.item_name, oi.quantity, oi.unit_price, oi.subtotal AS item_subtotal FROM orders o JOIN order_items oi ON oi.order_id = o.id WHERE o.order_number = ?");
$stmt->execute([$orderNum]);
$rows = $stmt->fetchAll();
if (!$rows) redirect(BASE_URL . '/');
$order = $rows[0];

// Ownership check
if (isLoggedIn()) {
    if ($order['user_id'] && (int)$order['user_id'] !== (int)$_SESSION['user_id']) {
        redirect(BASE_URL . '/');
    }
} else {
    // Guest: only allow if order number was stored in session at checkout
    if (!in_array($orderNum, $_SESSION['guest_orders'] ?? [], true)) {
        redirect(BASE_URL . '/login');
    }
}
?>
<?php include 'includes/header.php'; ?>

<div class="container py-5">
    <div class="text-center mb-5">
        <div style="width:100px;height:100px;background:#d1e7dd;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 1.5rem;font-size:3rem;">
            <i class="bi bi-check-circle-fill text-success"></i>
        </div>
        <h1 class="fw-800 text-success">Order Placed Successfully!</h1>
        <p class="lead text-muted">Thank you, <?= htmlspecialchars($order['customer_name']) ?>! We've received your order.</p>
        <div class="badge bg-primary fs-5 px-4 py-2 mb-4"><?= htmlspecialchars($order['order_number']) ?></div>
    </div>

    <div class="row g-4 justify-content-center">
        <div class="col-lg-7">
            <div class="form-card">
                <h5 class="fw-700 mb-3"><i class="bi bi-receipt me-2 text-primary"></i>Order Details</h5>
                <div class="row g-2 mb-3 small">
                    <div class="col-6"><strong>Order Type:</strong> <?= ucfirst(str_replace('_', ' ', $order['order_type'])) ?></div>
                    <div class="col-6"><strong>Payment:</strong> <?= ucfirst($order['payment_method']) ?></div>
                    <?php if ($order['delivery_address']): ?>
                    <div class="col-12"><strong>Address:</strong> <?= htmlspecialchars($order['delivery_address']) ?></div>
                    <?php endif; ?>
                </div>
                <table class="table table-sm">
                    <thead><tr><th>Item</th><th class="text-center">Qty</th><th class="text-end">Price</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['item_name']) ?></td>
                        <td class="text-center"><?= $row['quantity'] ?></td>
                        <td class="text-end"><?= price($row['item_subtotal']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr><td colspan="2" class="text-muted">Delivery Fee</td><td class="text-end"><?= price($order['delivery_fee']) ?></td></tr>
                        <?php if ($order['discount'] > 0): ?>
                        <tr class="text-success"><td colspan="2">Discount</td><td class="text-end">-<?= price($order['discount']) ?></td></tr>
                        <?php endif; ?>
                        <tr class="fw-700"><td colspan="2">Total</td><td class="text-end text-primary"><?= price($order['total']) ?></td></tr>
                    </tfoot>
                </table>

                <div class="alert alert-info mt-3">
                    <i class="bi bi-info-circle me-2"></i>
                    We'll call you on <strong><?= htmlspecialchars($order['customer_phone']) ?></strong> to confirm your order.
                    Expected time: <strong>30–45 minutes</strong>.
                </div>

                <div class="d-flex flex-wrap gap-3 mt-3">
                    <a href="<?= BASE_URL ?>/track-order?order=<?= urlencode($orderNum) ?>" class="btn btn-primary">
                        <i class="bi bi-search me-2"></i>Track Order
                    </a>
                    <a href="<?= BASE_URL ?>/menu" class="btn btn-outline-primary">Order More</a>
                    <a href="https://wa.me/2348012345678?text=My+order+is+<?= urlencode($orderNum) ?>" class="btn btn-outline-success" target="_blank">
                        <i class="bi bi-whatsapp me-2"></i>WhatsApp Us
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
