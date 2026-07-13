<?php
define('IN_ADMIN', true);
require_once '../includes/functions.php';
requireAdmin();

runOrderAutomation();

$db = getDB();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { redirect(BASE_URL . '/admin/orders.php'); }

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $newStatus = $_POST['status']         ?? '';
    $payStatus = $_POST['payment_status'] ?? '';
    $validS    = ['pending','confirmed','preparing','ready','delivered','cancelled'];
    $validP    = ['pending','paid','failed'];

    if (in_array($newStatus, $validS) && in_array($payStatus, $validP)) {
        $db->prepare("UPDATE orders SET status=?, payment_status=?, updated_at=NOW() WHERE id=?")
           ->execute([$newStatus, $payStatus, $id]);
        setFlash('success', 'Order updated to <strong>' . ucfirst($newStatus) . '</strong>.');
    }
    header("Location: order-view.php?id=$id"); exit;
}

$order = $db->prepare("SELECT * FROM orders WHERE id=?");
$order->execute([$id]);
$order = $order->fetch();
if (!$order) { redirect(BASE_URL . '/admin/orders.php'); }

$items = $db->prepare("SELECT * FROM order_items WHERE order_id=?");
$items->execute([$id]);
$items = $items->fetchAll();

$adminTitle = 'Order ' . $order['order_number'];

$stages = ['pending','confirmed','preparing','ready','delivered'];
$stageInfo = [
    'pending'   => ['label'=>'Pending',   'desc'=>'Waiting for confirmation',      'icon'=>'bi-hourglass-split', 'color'=>'#f59e0b'],
    'confirmed' => ['label'=>'Confirmed', 'desc'=>'Order confirmed!',               'icon'=>'bi-check-circle',    'color'=>'#3b82f6'],
    'preparing' => ['label'=>'Preparing', 'desc'=>'Chef is preparing your food',   'icon'=>'bi-fire',            'color'=>'#f97316'],
    'ready'     => ['label'=>'Ready',     'desc'=>'Ready for pickup / delivery',   'icon'=>'bi-bag-check',       'color'=>'#10b981'],
    'delivered' => ['label'=>'Delivered', 'desc'=>'Delivered! Enjoy your meal 🎉', 'icon'=>'bi-emoji-smile',     'color'=>'#16a34a'],
    'cancelled' => ['label'=>'Cancelled', 'desc'=>'Order cancelled',               'icon'=>'bi-x-circle',        'color'=>'#ef4444'],
];

// Determine next stage
$nextStageMap = [
    'pending'   => 'confirmed',
    'confirmed' => 'preparing',
    'preparing' => 'ready',
    'ready'     => 'delivered',
];
$nextStage     = $nextStageMap[$order['status']] ?? null;
$currentIdx    = array_search($order['status'], $stages);
$isCancelled   = $order['status'] === 'cancelled';
$isTerminal    = in_array($order['status'], ['delivered','cancelled']);

$s = getAllSettings();
include '_header.php';
?>

<!-- BREADCRUMB + HEADER -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="orders.php" class="text-decoration-none text-primary">Orders</a></li>
            <li class="breadcrumb-item active fw-700"><?= htmlspecialchars($order['order_number']) ?></li>
        </ol>
    </nav>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/track-order.php?order=<?= urlencode($order['order_number']) ?>"
           target="_blank" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-eye me-1"></i>Customer View
        </a>
        <?php if (!$isTerminal): ?>
        <form method="POST" onsubmit="return confirm('Cancel this order?')">
            <?= csrfField() ?>
            <input type="hidden" name="status" value="cancelled">
            <input type="hidden" name="payment_status" value="<?= htmlspecialchars($order['payment_status']) ?>">
            <button class="btn btn-outline-danger btn-sm"><i class="bi bi-x-circle me-1"></i>Cancel Order</button>
        </form>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4">
    <!-- LEFT: TRACKING + ITEMS -->
    <div class="col-lg-8">

        <!-- ── TRACKING TIMELINE CARD ── -->
        <div class="admin-card mb-4">
            <div class="admin-card-header">
                <h6 class="mb-0"><i class="bi bi-geo-alt-fill me-2" style="color:var(--primary)"></i>Order Progress</h6>
                <span class="badge-status badge-<?= $order['status'] ?>"><?= $stageInfo[$order['status']]['label'] ?></span>
            </div>
            <div class="admin-card-body">

                <!-- TIMELINE STEPS -->
                <div class="order-track-steps mb-4">
                    <?php foreach ($stages as $i => $st):
                        $info    = $stageInfo[$st];
                        $done    = (!$isCancelled && $currentIdx !== false && $i < $currentIdx);
                        $current = ($st === $order['status'] && !$isCancelled);
                        $future  = (!$done && !$current);
                    ?>
                    <div class="order-track-step <?= $done?'done':($current?'current':'') ?>">
                        <div class="step-dot">
                            <?php if ($done): ?>
                                <i class="bi bi-check-lg"></i>
                            <?php elseif ($current && !$isCancelled): ?>
                                <i class="bi <?= $info['icon'] ?>"></i>
                            <?php else: ?>
                                <span><?= $i+1 ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if ($i < count($stages) - 1): ?>
                        <div class="step-line <?= $done?'done':'' ?>"></div>
                        <?php endif; ?>
                        <div class="step-label">
                            <div class="fw-700 small"><?= $info['label'] ?></div>
                            <div class="text-muted" style="font-size:.72rem;"><?= $info['desc'] ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($isCancelled): ?>
                <div class="alert alert-danger mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-x-octagon fs-5"></i>
                    <div><strong>Order Cancelled</strong> — Use the manual override below to restore it if needed.</div>
                </div>
                <?php elseif ($order['status'] === 'delivered'): ?>
                <div class="alert alert-success mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-emoji-smile fs-5"></i>
                    <div><strong>Order Delivered!</strong> — This order is complete.</div>
                </div>
                <?php else: ?>
                <!-- ONE-CLICK NEXT STAGE BUTTON -->
                <?php
                $btnConf = [
                    'confirmed' => ['Confirm Order',    'btn-info',     'bi-check-circle-fill'],
                    'preparing' => ['Start Preparing',  'btn-warning',  'bi-fire'],
                    'ready'     => ['Mark Ready',       'btn-success',  'bi-bag-check-fill'],
                    'delivered' => ['Mark Delivered',   'btn-success',  'bi-emoji-smile-fill'],
                ];
                if ($nextStage && isset($btnConf[$nextStage])):
                    [$btnLabel, $btnClass, $btnIcon] = $btnConf[$nextStage];
                ?>
                <form method="POST" id="nextStageForm">
                    <?= csrfField() ?>
                    <input type="hidden" name="status" value="<?= $nextStage ?>">
                    <input type="hidden" name="payment_status" value="<?= htmlspecialchars($order['payment_status']) ?>">
                    <button type="submit" class="btn <?= $btnClass ?> btn-lg w-100 fw-700 next-stage-btn">
                        <i class="bi <?= $btnIcon ?> me-2 fs-5"></i>
                        <?= $btnLabel ?>
                        <span class="ms-2 opacity-75 small">→ <?= ucfirst($nextStage) ?></span>
                    </button>
                </form>
                <?php endif; ?>
                <?php endif; ?>

                <!-- MANUAL OVERRIDE -->
                <details class="mt-3">
                    <summary class="text-muted small" style="cursor:pointer;user-select:none;">
                        <i class="bi bi-sliders me-1"></i>Manual override / payment status
                    </summary>
                    <form method="POST" class="mt-3 p-3 bg-light rounded">
                        <?= csrfField() ?>
                        <div class="row g-3 align-items-end">
                            <div class="col-sm-5">
                                <label class="form-label fw-600 small">Order Status</label>
                                <select name="status" class="form-select form-select-sm">
                                    <?php foreach (array_merge($stages, ['cancelled']) as $st): ?>
                                    <option value="<?= $st ?>" <?= $order['status']===$st?'selected':'' ?>><?= ucfirst($st) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-sm-5">
                                <label class="form-label fw-600 small">Payment Status</label>
                                <select name="payment_status" class="form-select form-select-sm">
                                    <?php foreach (['pending','paid','failed'] as $ps): ?>
                                    <option value="<?= $ps ?>" <?= $order['payment_status']===$ps?'selected':'' ?>><?= ucfirst($ps) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-sm-2">
                                <button type="submit" class="btn btn-primary btn-sm w-100">Save</button>
                            </div>
                        </div>
                    </form>
                </details>
            </div>
        </div>

        <!-- ── ORDER ITEMS ── -->
        <div class="admin-card mb-4">
            <div class="admin-card-header"><h6 class="mb-0"><i class="bi bi-bag me-2 text-primary"></i>Items Ordered</h6></div>
            <div class="table-responsive">
                <table class="admin-table">
                    <thead><tr><th>Item</th><th class="text-center">Qty</th><th class="text-end">Unit</th><th class="text-end">Subtotal</th></tr></thead>
                    <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td class="fw-600"><?= htmlspecialchars($item['item_name']) ?></td>
                        <td class="text-center"><?= $item['quantity'] ?></td>
                        <td class="text-end">₦<?= number_format($item['unit_price'], 2) ?></td>
                        <td class="text-end fw-700">₦<?= number_format($item['subtotal'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr><td colspan="3" class="text-muted small">Subtotal</td><td class="text-end">₦<?= number_format($order['subtotal'],2) ?></td></tr>
                        <tr><td colspan="3" class="text-muted small">Delivery Fee</td><td class="text-end">₦<?= number_format($order['delivery_fee'],2) ?></td></tr>
                        <?php if ($order['discount'] > 0): ?>
                        <tr><td colspan="3" class="text-success small">Discount</td><td class="text-end text-success">-₦<?= number_format($order['discount'],2) ?></td></tr>
                        <?php endif; ?>
                        <tr><td colspan="3" class="fw-700">Total</td><td class="text-end fw-800 fs-5" style="color:var(--primary)">₦<?= number_format($order['total'],2) ?></td></tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- RIGHT: CUSTOMER + ORDER META -->
    <div class="col-lg-4">

        <!-- ORDER INFO -->
        <div class="admin-card mb-4">
            <div class="admin-card-header"><h6 class="mb-0"><i class="bi bi-receipt me-2 text-primary"></i>Order Info</h6></div>
            <div class="admin-card-body p-0">
                <table class="table table-sm table-borderless mb-0" style="font-size:.875rem;">
                    <tr class="border-bottom">
                        <td class="text-muted ps-3 py-2">Order #</td>
                        <td class="fw-700 pe-3 py-2"><?= htmlspecialchars($order['order_number']) ?></td>
                    </tr>
                    <tr class="border-bottom">
                        <td class="text-muted ps-3 py-2">Placed</td>
                        <td class="pe-3 py-2"><?= date('d M Y, H:i', strtotime($order['created_at'])) ?></td>
                    </tr>
                    <tr class="border-bottom">
                        <td class="text-muted ps-3 py-2">Last Update</td>
                        <td class="pe-3 py-2"><?= date('d M Y, H:i', strtotime($order['updated_at'] ?? $order['created_at'])) ?></td>
                    </tr>
                    <tr class="border-bottom">
                        <td class="text-muted ps-3 py-2">Type</td>
                        <td class="pe-3 py-2"><?= ucfirst(str_replace('_',' ',$order['order_type'])) ?></td>
                    </tr>
                    <?php if ($order['table_number']): ?>
                    <tr class="border-bottom">
                        <td class="text-muted ps-3 py-2">Table</td>
                        <td class="pe-3 py-2"><?= htmlspecialchars($order['table_number']) ?></td>
                    </tr>
                    <?php endif; ?>
                    <tr class="border-bottom">
                        <td class="text-muted ps-3 py-2">Payment</td>
                        <td class="pe-3 py-2"><?= ucfirst(str_replace('_',' ',$order['payment_method'])) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted ps-3 py-2">Pay Status</td>
                        <td class="pe-3 py-2">
                            <span class="badge-status badge-<?= $order['payment_status']==='paid'?'paid':($order['payment_status']==='failed'?'cancelled':'pending') ?>">
                                <?= ucfirst($order['payment_status']) ?>
                            </span>
                        </td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- CUSTOMER -->
        <div class="admin-card mb-4">
            <div class="admin-card-header"><h6 class="mb-0"><i class="bi bi-person-fill me-2 text-primary"></i>Customer</h6></div>
            <div class="admin-card-body">
                <div class="fw-700 fs-6 mb-2"><?= htmlspecialchars($order['customer_name']) ?></div>
                <a href="tel:<?= htmlspecialchars($order['customer_phone']) ?>"
                   class="d-flex align-items-center gap-2 text-decoration-none text-dark mb-2">
                    <i class="bi bi-telephone-fill text-primary"></i>
                    <?= htmlspecialchars($order['customer_phone']) ?>
                </a>
                <?php if ($order['customer_email']): ?>
                <a href="mailto:<?= htmlspecialchars($order['customer_email']) ?>"
                   class="d-flex align-items-center gap-2 text-decoration-none text-dark mb-2">
                    <i class="bi bi-envelope-fill text-primary"></i>
                    <?= htmlspecialchars($order['customer_email']) ?>
                </a>
                <?php endif; ?>
                <?php if ($order['delivery_address']): ?>
                <div class="d-flex align-items-start gap-2 text-muted small mt-1">
                    <i class="bi bi-geo-alt-fill text-primary mt-1 flex-shrink-0"></i>
                    <?= htmlspecialchars($order['delivery_address']) ?>
                </div>
                <?php endif; ?>

                <!-- NOTIFY CUSTOMER -->
                <?php if ($nextStage): $nextLabel = ucfirst($nextStage); ?>
                <div class="border-top mt-3 pt-3">
                    <div class="small text-muted fw-600 mb-2">Notify Customer</div>
                    <div class="d-flex gap-2">
                        <a href="tel:<?= htmlspecialchars($order['customer_phone']) ?>"
                           class="btn btn-sm btn-outline-primary flex-fill">
                            <i class="bi bi-telephone me-1"></i>Call
                        </a>
                        <a href="https://wa.me/<?= preg_replace('/\D/','',$order['customer_phone']) ?>?text=<?= urlencode(
                            "Hi " . $order['customer_name'] . "! Your order " . $order['order_number'] .
                            " from Akure Delight Eatery is now *" . ucfirst($order['status']) . "*. " .
                            ($stageInfo[$order['status']]['desc'] ?? '') . " 🍽️"
                        ) ?>" class="btn btn-sm btn-success flex-fill" target="_blank" rel="noopener">
                            <i class="bi bi-whatsapp me-1"></i>WhatsApp
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($order['notes']): ?>
        <div class="admin-card mb-4">
            <div class="admin-card-header"><h6 class="mb-0"><i class="bi bi-chat-quote me-2 text-primary"></i>Customer Note</h6></div>
            <div class="admin-card-body">
                <p class="text-muted fst-italic small mb-0">"<?= htmlspecialchars($order['notes']) ?>"</p>
            </div>
        </div>
        <?php endif; ?>

        <!-- AUTO-REFRESH INFO -->
        <?php $auto = getAllSettings(); ?>
        <?php if ((int)($auto['auto_order_enabled'] ?? 1)): ?>
        <div class="admin-card mb-0">
            <div class="admin-card-header"><h6 class="mb-0"><i class="bi bi-robot me-2 text-primary"></i>Auto-Advance Active</h6></div>
            <div class="admin-card-body p-3">
                <div class="d-flex flex-column gap-1" style="font-size:.8rem;">
                    <div><i class="bi bi-check-circle text-success me-1"></i>Pending → Confirmed after <strong><?= (int)($auto['auto_confirm_minutes']??2) ?> min</strong> (paid only)</div>
                    <div><i class="bi bi-check-circle text-success me-1"></i>Confirmed → Preparing after <strong><?= (int)($auto['auto_prepare_minutes']??5) ?> min</strong></div>
                    <div><i class="bi bi-check-circle text-success me-1"></i>Preparing → Ready after <strong><?= (int)($auto['auto_ready_minutes']??25) ?> min</strong></div>
                </div>
                <a href="settings.php?tab=automation" class="btn btn-outline-secondary btn-sm mt-3 w-100">
                    <i class="bi bi-sliders me-1"></i>Configure Automation
                </a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
/* ── Order tracking steps ── */
.order-track-steps {
    display: flex;
    align-items: flex-start;
    gap: 0;
    position: relative;
}
.order-track-step {
    display: flex;
    flex-direction: column;
    align-items: center;
    flex: 1;
    position: relative;
}
.step-dot {
    width: 44px; height: 44px;
    border-radius: 50%;
    background: #e5e7eb;
    color: #9ca3af;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.1rem; font-weight: 700;
    position: relative; z-index: 2;
    transition: all .3s;
}
.order-track-step.done .step-dot {
    background: #16a34a; color: #fff;
}
.order-track-step.current .step-dot {
    background: var(--primary); color: #fff;
    box-shadow: 0 0 0 5px rgba(230,57,70,.18);
    animation: pulse-ring 1.8s ease-in-out infinite;
}
@keyframes pulse-ring {
    0%,100% { box-shadow: 0 0 0 5px rgba(230,57,70,.18); }
    50%      { box-shadow: 0 0 0 10px rgba(230,57,70,.06); }
}
.step-line {
    position: absolute;
    top: 22px; left: calc(50% + 22px);
    width: calc(100% - 44px);
    height: 3px;
    background: #e5e7eb;
    z-index: 1;
    transition: background .3s;
}
.step-line.done { background: #16a34a; }
.step-label {
    text-align: center;
    margin-top: 8px;
    padding: 0 4px;
}
.next-stage-btn {
    font-size: 1rem;
    padding: .75rem 1.5rem;
    border-radius: 12px;
    transition: all .2s;
}
.next-stage-btn:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,0,0,.15); }
</style>

<?php include '_footer.php'; ?>
