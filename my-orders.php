<?php
require_once 'includes/functions.php';
$pageTitle = 'My Orders';
requireLogin();

$db   = getDB();
$stmt = $db->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll();
?>
<?php include 'includes/header.php'; ?>

<div style="background:#f8f9fa;padding:3rem 0 1.5rem;">
    <div class="container">
        <h1 class="section-title mb-0">My <span>Orders</span></h1>
        <p class="text-muted">Your order history</p>
    </div>
</div>

<div class="container py-4">
<?php if (empty($orders)): ?>
    <div class="empty-state">
        <i class="bi bi-bag text-muted"></i>
        <h4>No orders yet</h4>
        <p class="text-muted">You haven't placed any orders. Start ordering!</p>
        <a href="menu.php" class="btn btn-primary">Browse Menu</a>
    </div>
<?php else: ?>
    <?php foreach ($orders as $order): ?>
    <div class="form-card mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="fw-700"><?= htmlspecialchars($order['order_number']) ?></span>
                <span class="mx-2 text-muted">•</span>
                <span class="text-muted small"><?= date('d M Y, g:ia', strtotime($order['created_at'])) ?></span>
            </div>
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <span class="status-badge status-<?= $order['status'] ?>"><?= ucfirst($order['status']) ?></span>
                <span class="fw-700 text-primary"><?= price($order['total']) ?></span>
                <a href="track-order.php?order=<?= urlencode($order['order_number']) ?>" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-search me-1"></i>Track
                </a>
            </div>
        </div>
        <div class="mt-2 small text-muted">
            <span class="me-3"><i class="bi bi-bag me-1"></i><?= ucfirst(str_replace('_', ' ', $order['order_type'])) ?></span>
            <span><i class="bi bi-credit-card me-1"></i><?= ucfirst($order['payment_method']) ?> — <?= ucfirst($order['payment_status']) ?></span>
        </div>
    </div>
    <?php endforeach; ?>
<?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
