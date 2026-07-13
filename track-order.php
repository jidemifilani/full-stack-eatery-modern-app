<?php
require_once 'includes/functions.php';
$pageTitle = 'Track Order';
$order     = null;
$items     = [];
$error     = '';
$orderNum  = trim($_GET['order'] ?? $_POST['order_number'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST') verifyCsrf();

if ($orderNum) {
    // Validate format before querying
    if (!preg_match('/^ORD-[A-F0-9]{8}$/i', $orderNum)) {
        $error = 'Invalid order number format.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM orders WHERE order_number = ?");
        $stmt->execute([$orderNum]);
        $order = $stmt->fetch();
        if ($order) {
            $stmt2 = $db->prepare("SELECT * FROM order_items WHERE order_id = ?");
            $stmt2->execute([$order['id']]);
            $items = $stmt2->fetchAll();
        } else {
            $error = 'Order not found. Please check your order number.';
        }
    }
}

$s        = getAllSettings();
$whatsapp = $s['whatsapp'] ?? '2348012345678';

$stages = ['pending','confirmed','preparing','ready','delivered'];
$stageInfo = [
    'pending'   => ['Pending',   'Waiting for confirmation',      'bi-hourglass-split', '#f59e0b'],
    'confirmed' => ['Confirmed', 'Order confirmed!',               'bi-check-circle',    '#3b82f6'],
    'preparing' => ['Preparing', 'Chef is preparing your food',   'bi-fire',            '#f97316'],
    'ready'     => ['Ready',     'Ready for pickup / delivery',   'bi-bag-check',       '#10b981'],
    'delivered' => ['Delivered', 'Delivered! Enjoy your meal 🎉', 'bi-emoji-smile',     '#16a34a'],
    'cancelled' => ['Cancelled', 'Order cancelled',               'bi-x-circle',        '#ef4444'],
];
$currentIdx = $order ? array_search($order['status'], $stages) : -1;
$isActive   = $order && !in_array($order['status'], ['delivered','cancelled']);
?>
<?php include 'includes/header.php'; ?>

<div style="background:linear-gradient(135deg,var(--dark) 0%,#2d2d3f 100%);padding:3.5rem 0 2rem;">
    <div class="container text-center">
        <h1 class="fw-800 text-white mb-1">Track Your <span style="color:var(--secondary)">Order</span></h1>
        <p class="text-white-50 mb-0">Real-time updates on your order status</p>
    </div>
</div>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-7">

            <!-- SEARCH FORM -->
            <div class="form-card mb-4">
                <form method="GET" class="d-flex gap-3">
                    <input type="text" name="order" class="form-control form-control-lg"
                           placeholder="e.g. ORD-ABCD1234"
                           value="<?= htmlspecialchars($orderNum) ?>" required
                           style="border-radius:10px;">
                    <button class="btn btn-primary btn-lg px-4" style="border-radius:10px;">
                        <i class="bi bi-search me-1"></i>Track
                    </button>
                </form>
                <?php if ($error): ?>
                <div class="alert alert-danger mt-3 mb-0">
                    <i class="bi bi-exclamation-triangle me-2"></i><?= $error ?>
                </div>
                <?php endif; ?>
            </div>

            <?php if ($order): ?>

            <!-- STATUS HEADER -->
            <?php $isCancelled = $order['status'] === 'cancelled'; ?>
            <div class="form-card mb-4" style="border-left:5px solid <?= $stageInfo[$order['status']][3] ?? '#6c757d' ?>;">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                    <div>
                        <h5 class="fw-700 mb-1"><?= htmlspecialchars($order['order_number']) ?></h5>
                        <div class="text-muted small"><?= date('D, d M Y \a\t g:ia', strtotime($order['created_at'])) ?></div>
                        <div class="mt-2 d-flex align-items-center gap-2 flex-wrap">
                            <span class="status-badge status-<?= $order['status'] ?>" id="statusBadge">
                                <?= $stageInfo[$order['status']][0] ?? ucfirst($order['status']) ?>
                            </span>
                            <span class="text-muted small" id="statusDesc">
                                <?= $stageInfo[$order['status']][1] ?? '' ?>
                            </span>
                        </div>
                    </div>
                    <div class="text-end">
                        <div class="text-muted small">Total</div>
                        <div class="fw-800 fs-4" style="color:var(--primary)"><?= price($order['total']) ?></div>
                        <div class="small mt-1">
                            <span class="badge <?= $order['payment_status']==='paid'?'bg-success':'bg-warning text-dark' ?>">
                                <?= ucfirst($order['payment_status']) ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (!$isCancelled): ?>
            <!-- ANIMATED TIMELINE -->
            <div class="form-card mb-4">
                <h6 class="fw-700 mb-4">Order Progress</h6>
                <div class="track-timeline" id="trackTimeline">
                    <?php foreach ($stages as $i => $st):
                        $info    = $stageInfo[$st];
                        $done    = ($currentIdx !== false && $i < $currentIdx);
                        $current = ($st === $order['status']);
                    ?>
                    <div class="track-step <?= $done?'done':($current?'current':'') ?>"
                         data-stage="<?= $st ?>">
                        <div class="track-dot">
                            <?php if ($done): ?>
                                <i class="bi bi-check-lg"></i>
                            <?php elseif ($current): ?>
                                <i class="bi <?= $info[2] ?>"></i>
                            <?php else: ?>
                                <i class="bi bi-circle"></i>
                            <?php endif; ?>
                        </div>
                        <?php if ($i < count($stages)-1): ?>
                        <div class="track-connector <?= $done?'done':'' ?>"></div>
                        <?php endif; ?>
                        <div class="track-step-label">
                            <div class="fw-700"><?= $info[0] ?></div>
                            <div class="text-muted small"><?= $info[1] ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($isActive): ?>
                <div class="d-flex align-items-center gap-2 text-muted small mt-3 border-top pt-3" id="refreshBanner">
                    <span class="spinner-border spinner-border-sm text-primary" style="width:.7rem;height:.7rem;"></span>
                    <span id="refreshMsg">Checking for updates…</span>
                    <button class="btn btn-link btn-sm p-0 ms-auto text-primary" onclick="pollNow()">Refresh now</button>
                </div>
                <?php endif; ?>
            </div>

            <?php else: ?>
            <!-- CANCELLED STATE -->
            <div class="form-card mb-4" style="border:2px solid #ef4444;">
                <div class="text-center py-3">
                    <i class="bi bi-x-octagon-fill text-danger fs-1 mb-3 d-block"></i>
                    <h6 class="fw-700">Order Cancelled</h6>
                    <p class="text-muted small mb-0">This order has been cancelled. Contact us if you need help.</p>
                </div>
            </div>
            <?php endif; ?>

            <!-- ORDER ITEMS -->
            <div class="form-card mb-4">
                <h6 class="fw-700 mb-3">Items Ordered</h6>
                <table class="table table-sm">
                    <thead><tr><th>Item</th><th class="text-center">Qty</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['item_name']) ?></td>
                        <td class="text-center"><?= $item['quantity'] ?></td>
                        <td class="text-end"><?= price($item['subtotal']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr><td colspan="2" class="text-muted small">Delivery Fee</td><td class="text-end"><?= price($order['delivery_fee']) ?></td></tr>
                        <?php if ($order['discount'] > 0): ?>
                        <tr class="text-success"><td colspan="2" class="small">Discount</td><td class="text-end">-<?= price($order['discount']) ?></td></tr>
                        <?php endif; ?>
                        <tr class="fw-700"><td colspan="2">Total</td><td class="text-end" style="color:var(--primary)"><?= price($order['total']) ?></td></tr>
                    </tfoot>
                </table>
            </div>

            <div class="d-flex gap-3 flex-wrap">
                <a href="<?= BASE_URL ?>/menu" class="btn btn-outline-primary">
                    <i class="bi bi-bag me-2"></i>Order Again
                </a>
                <a href="https://wa.me/<?= htmlspecialchars($whatsapp) ?>?text=Hi%2C+I+need+help+with+order+<?= urlencode($order['order_number']) ?>"
                   class="btn btn-success" target="_blank" rel="noopener">
                    <i class="bi bi-whatsapp me-2"></i>Need Help?
                </a>
            </div>

            <?php endif; ?>
        </div>
    </div>
</div>

<!-- TRACKING STYLES -->
<style>
.track-timeline { display:flex; align-items:flex-start; }
.track-step     { display:flex; flex-direction:column; align-items:center; flex:1; position:relative; }
.track-dot {
    width:48px; height:48px; border-radius:50%;
    background:#e5e7eb; color:#9ca3af;
    display:flex; align-items:center; justify-content:center;
    font-size:1.15rem; position:relative; z-index:2;
    transition: background .35s, color .35s, box-shadow .35s;
}
.track-step.done .track-dot    { background:#16a34a; color:#fff; }
.track-step.current .track-dot {
    background:var(--primary); color:#fff;
    box-shadow:0 0 0 6px rgba(230,57,70,.18);
    animation: track-pulse 2s ease-in-out infinite;
}
@keyframes track-pulse {
    0%,100% { box-shadow:0 0 0 6px rgba(230,57,70,.18); }
    50%      { box-shadow:0 0 0 14px rgba(230,57,70,.04); }
}
.track-connector {
    position:absolute; top:24px; left:calc(50% + 24px);
    width:calc(100% - 48px); height:3px;
    background:#e5e7eb; z-index:1;
    transition: background .35s;
}
.track-connector.done { background:#16a34a; }
.track-step-label {
    text-align:center; margin-top:9px; padding:0 3px; font-size:.8rem; line-height:1.3;
}
</style>

<?php if ($order && $isActive): ?>
<script>
(function() {
    const orderNum   = <?= json_encode($orderNum) ?>;
    const apiUrl     = <?= json_encode(BASE_URL . '/api/order-status.php') ?>;
    const stageOrder = ['pending','confirmed','preparing','ready','delivered'];
    const stageInfo  = {
        pending:   { label:'Pending',   desc:'Waiting for confirmation',      icon:'bi-hourglass-split' },
        confirmed: { label:'Confirmed', desc:'Order confirmed!',               icon:'bi-check-circle'    },
        preparing: { label:'Preparing', desc:'Chef is preparing your food',   icon:'bi-fire'            },
        ready:     { label:'Ready',     desc:'Ready for pickup / delivery',   icon:'bi-bag-check'       },
        delivered: { label:'Delivered', desc:'Delivered! Enjoy your meal 🎉', icon:'bi-emoji-smile'     },
        cancelled: { label:'Cancelled', desc:'Order cancelled',               icon:'bi-x-circle'        },
    };
    let lastStatus = <?= json_encode($order['status']) ?>;
    let pollTimer;

    function updateTimeline(newStatus) {
        const idx = stageOrder.indexOf(newStatus);
        document.querySelectorAll('.track-step').forEach((el, i) => {
            el.classList.remove('done','current');
            const dot = el.querySelector('.track-dot');
            const con = el.querySelector('.track-connector');
            const st  = el.dataset.stage;
            if (i < idx) {
                el.classList.add('done');
                dot.innerHTML = '<i class="bi bi-check-lg"></i>';
                if (con) con.classList.add('done');
            } else if (st === newStatus) {
                el.classList.add('current');
                const info = stageInfo[st] || {};
                dot.innerHTML = `<i class="bi ${info.icon || 'bi-circle-fill'}"></i>`;
                if (con) con.classList.remove('done');
            } else {
                dot.innerHTML = '<i class="bi bi-circle"></i>';
                if (con) con.classList.remove('done');
            }
        });
        const info  = stageInfo[newStatus] || {};
        const badge = document.getElementById('statusBadge');
        const desc  = document.getElementById('statusDesc');
        if (badge) { badge.textContent = info.label || newStatus; badge.className = `status-badge status-${newStatus}`; }
        if (desc)  { desc.textContent  = info.desc  || ''; }
    }

    window.pollNow = function() {
        clearTimeout(pollTimer);
        const msg = document.getElementById('refreshMsg');
        if (msg) msg.textContent = 'Checking for updates…';
        fetch(`${apiUrl}?order=${encodeURIComponent(orderNum)}`)
            .then(r => r.json())
            .then(data => {
                if (data.error) return;
                if (data.status !== lastStatus) {
                    lastStatus = data.status;
                    updateTimeline(data.status);
                    if (msg) msg.textContent = 'Status updated! ✓';
                    if (['delivered','cancelled'].includes(data.status)) {
                        const banner = document.getElementById('refreshBanner');
                        if (banner) banner.style.display = 'none';
                        return;
                    }
                } else {
                    if (msg) msg.textContent = 'Up to date · checks every 15 s';
                }
                pollTimer = setTimeout(window.pollNow, 15000);
            })
            .catch(() => { pollTimer = setTimeout(window.pollNow, 15000); });
    };
    pollTimer = setTimeout(window.pollNow, 15000);
})();
</script>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
