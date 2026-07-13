<?php
define('IN_ADMIN', true);
require_once '../includes/functions.php';
requireAdmin();
$adminTitle = 'Dashboard';

$db = getDB();
$totalOrders    = (int)$db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$pendingOrders  = (int)$db->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn();
$todayOrders    = (int)$db->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at)=CURDATE()")->fetchColumn();
$totalRevenue   = (float)$db->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid'")->fetchColumn();
$todayRevenue   = (float)$db->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE DATE(created_at)=CURDATE() AND payment_status='paid'")->fetchColumn();
$totalMenuItems = (int)$db->query("SELECT COUNT(*) FROM menu_items")->fetchColumn();
$totalUsers     = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
$pendingRevs    = (int)$db->query("SELECT COUNT(*) FROM reservations WHERE status='pending'")->fetchColumn();
$pendingReviews = (int)$db->query("SELECT COUNT(*) FROM reviews WHERE is_approved=0")->fetchColumn();

$recentOrders = $db->query("SELECT o.*, COUNT(oi.id) as item_count FROM orders o LEFT JOIN order_items oi ON o.id=oi.order_id GROUP BY o.id ORDER BY o.created_at DESC LIMIT 8")->fetchAll();

$salesByCategory = $db->query("
    SELECT c.name, SUM(oi.quantity) as qty_sold
    FROM order_items oi
    JOIN menu_items m ON oi.menu_item_id=m.id
    JOIN categories c ON m.category_id=c.id
    GROUP BY c.id
    ORDER BY qty_sold DESC
")->fetchAll();

include '_header.php';
?>

<!-- STAT CARDS -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon primary"><i class="bi bi-bag-check"></i></div>
            <div>
                <div class="stat-num"><?= number_format($totalOrders) ?></div>
                <div class="stat-lbl">Total Orders</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card secondary">
            <div class="stat-icon secondary"><i class="bi bi-clock-history"></i></div>
            <div>
                <div class="stat-num"><?= $pendingOrders ?></div>
                <div class="stat-lbl">Pending Orders</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card success">
            <div class="stat-icon success"><i class="bi bi-currency-exchange"></i></div>
            <div>
                <div class="stat-num">₦<?= number_format($totalRevenue, 0) ?></div>
                <div class="stat-lbl">Total Revenue</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card info">
            <div class="stat-icon info"><i class="bi bi-people"></i></div>
            <div>
                <div class="stat-num"><?= number_format($totalUsers) ?></div>
                <div class="stat-lbl">Registered Users</div>
            </div>
        </div>
    </div>
</div>

<!-- QUICK ACTIONS + SECONDARY STATS -->
<div class="row g-3 mb-4">
    <div class="col-md-8">
        <div class="admin-card">
            <div class="admin-card-header">
                <h6><i class="bi bi-lightning-charge me-2 text-primary"></i>Quick Actions</h6>
            </div>
            <div class="admin-card-body">
                <div class="row g-3">
                    <div class="col-6 col-md-3">
                        <a href="menu.php" class="text-decoration-none">
                            <div class="text-center p-3 rounded-3 border" style="transition:.2s;" onmouseover="this.style.background='#fff5f5';this.style.borderColor='var(--primary)'" onmouseout="this.style.background='';this.style.borderColor=''">
                                <i class="bi bi-journal-plus fs-2 text-primary d-block mb-1"></i>
                                <div class="fw-700 small">Add Menu Item</div>
                            </div>
                        </a>
                    </div>
                    <div class="col-6 col-md-3">
                        <a href="orders.php" class="text-decoration-none">
                            <div class="text-center p-3 rounded-3 border" style="transition:.2s;" onmouseover="this.style.background='#fff5f5';this.style.borderColor='var(--primary)'" onmouseout="this.style.background='';this.style.borderColor=''">
                                <i class="bi bi-bag-check fs-2 text-primary d-block mb-1"></i>
                                <div class="fw-700 small">View Orders</div>
                                <?php if($pendingOrders): ?><span class="badge bg-danger mt-1"><?= $pendingOrders ?> new</span><?php endif; ?>
                            </div>
                        </a>
                    </div>
                    <div class="col-6 col-md-3">
                        <a href="reservations.php" class="text-decoration-none">
                            <div class="text-center p-3 rounded-3 border" style="transition:.2s;" onmouseover="this.style.background='#fff5f5';this.style.borderColor='var(--primary)'" onmouseout="this.style.background='';this.style.borderColor=''">
                                <i class="bi bi-calendar2-check fs-2 text-primary d-block mb-1"></i>
                                <div class="fw-700 small">Reservations</div>
                                <?php if($pendingRevs): ?><span class="badge bg-warning text-dark mt-1"><?= $pendingRevs ?> pending</span><?php endif; ?>
                            </div>
                        </a>
                    </div>
                    <div class="col-6 col-md-3">
                        <a href="settings.php" class="text-decoration-none">
                            <div class="text-center p-3 rounded-3 border" style="transition:.2s;" onmouseover="this.style.background='#fff5f5';this.style.borderColor='var(--primary)'" onmouseout="this.style.background='';this.style.borderColor=''">
                                <i class="bi bi-gear fs-2 text-primary d-block mb-1"></i>
                                <div class="fw-700 small">Settings</div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="admin-card h-100">
            <div class="admin-card-header"><h6><i class="bi bi-bar-chart me-2 text-primary"></i>Today's Summary</h6></div>
            <div class="admin-card-body">
                <div class="d-flex justify-content-between mb-3 pb-3 border-bottom">
                    <span class="text-muted small">Today's Orders</span>
                    <span class="fw-700"><?= $todayOrders ?></span>
                </div>
                <div class="d-flex justify-content-between mb-3 pb-3 border-bottom">
                    <span class="text-muted small">Today's Revenue</span>
                    <span class="fw-700 text-success">₦<?= number_format($todayRevenue, 0) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-3 pb-3 border-bottom">
                    <span class="text-muted small">Menu Items</span>
                    <span class="fw-700"><?= $totalMenuItems ?></span>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-muted small">Pending Reviews</span>
                    <span class="fw-700 <?= $pendingReviews?'text-warning':'' ?>"><?= $pendingReviews ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- RECENT ORDERS + CATEGORY SALES -->
<div class="row g-3">
    <div class="col-lg-8">
        <div class="admin-card">
            <div class="admin-card-header">
                <h6><i class="bi bi-receipt me-2 text-primary"></i>Recent Orders</h6>
                <a href="orders.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Customer</th>
                            <th>Type</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($recentOrders): ?>
                    <?php foreach ($recentOrders as $o): ?>
                        <tr>
                            <td><span class="fw-700"><?= htmlspecialchars($o['order_number']) ?></span></td>
                            <td><?= htmlspecialchars($o['customer_name']) ?></td>
                            <td><span class="badge bg-light text-dark"><?= ucfirst(str_replace('_',' ',$o['order_type'])) ?></span></td>
                            <td class="fw-700">₦<?= number_format($o['total'], 0) ?></td>
                            <td><span class="badge-status badge-<?= $o['status'] ?>"><?= ucfirst($o['status']) ?></span></td>
                            <td class="text-muted small"><?= date('d M, H:i', strtotime($o['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="empty-state"><i class="bi bi-bag-x"></i>No orders yet</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="admin-card h-100">
            <div class="admin-card-header"><h6><i class="bi bi-pie-chart me-2 text-primary"></i>Sales by Category</h6></div>
            <div class="admin-card-body">
                <?php if ($salesByCategory): ?>
                <?php
                $maxQty = max(array_column($salesByCategory, 'qty_sold')) ?: 1;
                $colors = ['var(--primary)','var(--secondary)','#38a169','#3182ce','#d69e2e'];
                foreach ($salesByCategory as $i => $cat): ?>
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="small fw-600"><?= htmlspecialchars($cat['name']) ?></span>
                        <span class="small text-muted"><?= $cat['qty_sold'] ?> sold</span>
                    </div>
                    <div class="progress" style="height:8px;border-radius:10px;background:#f0f4f8;">
                        <div class="progress-bar" style="width:<?= round($cat['qty_sold']/$maxQty*100) ?>%;background:<?= $colors[$i%5] ?>;border-radius:10px;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php else: ?>
                <div class="empty-state py-3"><i class="bi bi-bar-chart-line"></i>No sales data yet</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '_footer.php'; ?>
