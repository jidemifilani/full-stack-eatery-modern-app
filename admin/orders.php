<?php
define('IN_ADMIN', true);
require_once '../includes/functions.php';
requireAdmin();
$adminTitle = 'Orders';
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $id     = (int)($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $valid  = ['pending','confirmed','preparing','ready','delivered','cancelled'];
    if ($id && in_array($status, $valid)) {
        $db->prepare("UPDATE orders SET status=? WHERE id=?")->execute([$status,$id]);
        setFlash('success', 'Order status updated.');
    }
    header('Location: orders.php' . ($_GET ? '?'.http_build_query($_GET) : '')); exit;
}

$statusFilter = $_GET['status'] ?? '';
$typeFilter   = $_GET['type']   ?? '';
$search       = trim($_GET['q'] ?? '');

$sql    = "SELECT o.*, COUNT(oi.id) as item_count FROM orders o LEFT JOIN order_items oi ON o.id=oi.order_id WHERE 1=1";
$params = [];
if ($statusFilter) { $sql .= " AND o.status=?";     $params[] = $statusFilter; }
if ($typeFilter)   { $sql .= " AND o.order_type=?"; $params[] = $typeFilter; }
if ($search)       { $sql .= " AND (o.order_number LIKE ? OR o.customer_name LIKE ? OR o.customer_phone LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
$sql .= " GROUP BY o.id ORDER BY o.created_at DESC LIMIT 100";

$stmt = $db->prepare($sql); $stmt->execute($params);
$orders = $stmt->fetchAll();

$statuses = ['pending','confirmed','preparing','ready','delivered','cancelled'];
include '_header.php';
?>

<!-- FILTERS -->
<div class="d-flex flex-wrap gap-2 mb-4">
    <form class="d-flex flex-wrap gap-2" method="GET">
        <div class="search-box">
            <i class="bi bi-search"></i>
            <input type="text" name="q" class="form-control" placeholder="Order #, name, phone…" value="<?= htmlspecialchars($search) ?>" style="min-width:200px;">
        </div>
        <select name="status" class="form-select" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Statuses</option>
            <?php foreach ($statuses as $st): ?>
            <option value="<?= $st ?>" <?= $statusFilter===$st?'selected':'' ?>><?= ucfirst($st) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="type" class="form-select" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Types</option>
            <option value="delivery"  <?= $typeFilter==='delivery' ?'selected':'' ?>>Delivery</option>
            <option value="takeaway"  <?= $typeFilter==='takeaway' ?'selected':'' ?>>Takeaway</option>
            <option value="dine_in"   <?= $typeFilter==='dine_in'  ?'selected':'' ?>>Dine In</option>
        </select>
        <button class="btn btn-outline-secondary btn-sm">Search</button>
    </form>
    <span class="text-muted small ms-auto d-flex align-items-center"><?= count($orders) ?> order(s)</span>
</div>

<div class="admin-card">
    <div class="table-responsive">
        <table class="admin-table">
            <thead><tr><th>Order #</th><th>Customer</th><th>Type</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
            <tbody>
            <?php if ($orders): ?>
            <?php foreach ($orders as $o): ?>
            <tr>
                <td>
                    <a href="order-view.php?id=<?= $o['id'] ?>" class="fw-700 text-decoration-none text-primary">
                        <?= htmlspecialchars($o['order_number']) ?>
                    </a>
                </td>
                <td>
                    <div class="fw-600"><?= htmlspecialchars($o['customer_name']) ?></div>
                    <div class="text-muted small"><?= htmlspecialchars($o['customer_phone']) ?></div>
                </td>
                <td><span class="badge bg-light text-dark"><?= ucfirst(str_replace('_',' ',$o['order_type'])) ?></span></td>
                <td><?= $o['item_count'] ?> item(s)</td>
                <td class="fw-700">₦<?= number_format($o['total'], 0) ?></td>
                <td>
                    <span class="badge-status badge-<?= $o['payment_status'] === 'paid' ? 'paid' : ($o['payment_status']==='failed'?'cancelled':'pending') ?>">
                        <?= ucfirst($o['payment_status']) ?>
                    </span>
                </td>
                <td><span class="badge-status badge-<?= $o['status'] ?>"><?= ucfirst($o['status']) ?></span></td>
                <td class="text-muted small"><?= date('d M H:i', strtotime($o['created_at'])) ?></td>
                <td>
                    <form method="POST" class="d-flex gap-1 align-items-center">
                        <?= csrfField() ?>
                        <input type="hidden" name="id" value="<?= $o['id'] ?>">
                        <select name="status" class="form-select form-select-sm" style="width:120px;">
                            <?php foreach ($statuses as $st): ?>
                            <option value="<?= $st ?>" <?= $o['status']===$st?'selected':'' ?>><?= ucfirst($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-sm btn-primary btn-icon" title="Update"><i class="bi bi-check-lg"></i></button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php else: ?>
            <tr><td colspan="9"><div class="empty-state"><i class="bi bi-bag-x"></i>No orders found</div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '_footer.php'; ?>
