<?php
require_once 'includes/functions.php';
$pageTitle = 'Checkout';
$cart = $_SESSION['cart'] ?? [];

if (empty($cart)) {
    redirect(BASE_URL . '/cart');
}

$s           = getAllSettings();
$subtotal    = cartTotal();
$deliveryFee = (float)($s['delivery_fee'] ?? 500);
$discount    = $_SESSION['promo_discount'] ?? 0;
$paystackKey = $s['paystack_public_key'] ?? '';
$errors      = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $name      = trim($_POST['name']      ?? '');
    $phone     = trim($_POST['phone']     ?? '');
    $email     = trim($_POST['email']     ?? '');
    $orderType = in_array($_POST['order_type'] ?? '', ['delivery','pickup','dine_in']) ? $_POST['order_type'] : 'delivery';
    $address   = trim($_POST['address']   ?? '');
    $tableNum  = trim($_POST['table_number'] ?? '');
    $payMethod = in_array($_POST['payment_method'] ?? '', ['cash','paystack','transfer','card']) ? $_POST['payment_method'] : 'cash';
    $notes     = trim($_POST['notes']     ?? '');
    $paystackRef = trim($_POST['paystack_ref'] ?? '');

    if (!$name)  $errors[] = 'Full name is required.';
    if (!$phone) $errors[] = 'Phone number is required.';
    if ($orderType === 'delivery' && !$address) $errors[] = 'Delivery address is required.';
    if ($orderType === 'dine_in' && !$tableNum) $tableNum = 'TBD';

    $deliveryFeeActual = ($orderType === 'delivery') ? $deliveryFee : 0;
    $total = $subtotal + $deliveryFeeActual - $discount;

    if (empty($errors)) {
        $db          = getDB();
        $orderNumber = generateOrderNumber();
        $payStatus   = 'failed'; // default to failed; only elevate on verified payment

        if ($payMethod === 'paystack') {
            $secretKey = $s['paystack_secret_key'] ?? '';
            if (!$secretKey) {
                $errors[] = 'Online payment is not configured. Please choose cash on pickup.';
            } elseif (!$paystackRef) {
                $errors[] = 'Payment reference missing. Please complete payment first.';
            } else {
                $ch = curl_init("https://api.paystack.co/transaction/verify/" . urlencode($paystackRef));
                curl_setopt_array($ch, [
                    CURLOPT_HTTPHEADER     => ["Authorization: Bearer $secretKey"],
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT        => 15,
                    CURLOPT_SSL_VERIFYPEER => true,
                ]);
                $resp    = curl_exec($ch);
                $curlErr = curl_errno($ch);
                unset($ch);
                if ($curlErr || !$resp) {
                    $errors[] = 'Payment verification failed. Please try again or contact support.';
                } else {
                    $data = json_decode($resp, true);
                    $amountKobo = (int)round($total * 100);
                    if (($data['status'] ?? false) && ($data['data']['status'] ?? '') === 'success'
                        && (int)($data['data']['amount'] ?? 0) === $amountKobo) {
                        $payStatus = 'paid';
                    } else {
                        $errors[] = 'Payment could not be verified. Please contact support with reference: ' . htmlspecialchars($paystackRef);
                    }
                }
            }
        } else {
            $payStatus = 'pending'; // cash/pickup orders start as pending
        }

        if (empty($errors)) {
            $stmt = $db->prepare("INSERT INTO orders (order_number,user_id,customer_name,customer_phone,customer_email,delivery_address,order_type,table_number,subtotal,delivery_fee,discount,total,payment_method,payment_status,notes) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([
                $orderNumber,
                $_SESSION['user_id'] ?? null,
                $name, $phone, $email, $address,
                $orderType, $tableNum,
                $subtotal, $deliveryFeeActual, $discount, $total,
                $payMethod, $payStatus, $notes
            ]);
            $orderId = $db->lastInsertId();

            foreach ($cart as $item) {
                $db->prepare("INSERT INTO order_items (order_id,menu_item_id,item_name,quantity,unit_price,subtotal) VALUES (?,?,?,?,?,?)")
                   ->execute([$orderId, $item['id'], $item['name'], $item['qty'], $item['price'], $item['price'] * $item['qty']]);
            }

            clearCart();
            unset($_SESSION['promo_discount'], $_SESSION['promo_code']);
            // Store order number in session so guests can view their success page
            $_SESSION['guest_orders'][] = $orderNumber;
            redirect(BASE_URL . '/order-success?order=' . $orderNumber);
        }
    }
}

$total = $subtotal + $deliveryFee - $discount;
?>
<?php include 'includes/header.php'; ?>

<div style="background:#f8f9fa;padding:3rem 0 1.5rem;">
    <div class="container">
        <h1 class="section-title mb-0">Check<span>out</span></h1>
        <p class="text-muted">Complete your order below</p>
    </div>
</div>

<div class="container py-4">
    <?php if ($errors): ?>
    <div class="alert alert-danger rounded-3">
        <ul class="mb-0"><?php foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>"; ?></ul>
    </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-7">
            <form method="POST" id="checkoutForm">
                <?= csrfField() ?>
                <input type="hidden" name="paystack_ref" id="paystackRef" value="">

                <!-- CONTACT INFO -->
                <div class="form-card mb-4">
                    <h5 class="fw-700 mb-3"><i class="bi bi-person-fill me-2 text-primary"></i>Contact Information</h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Full Name *</label>
                            <input type="text" name="name" class="form-control" required
                                   value="<?= htmlspecialchars($_SESSION['user_name'] ?? $_POST['name'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone Number *</label>
                            <input type="tel" name="phone" class="form-control" required placeholder="080XXXXXXXX"
                                   value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email" class="form-control" placeholder="Optional"
                                   value="<?= htmlspecialchars($_SESSION['user_email'] ?? $_POST['email'] ?? '') ?>">
                        </div>
                    </div>
                </div>

                <!-- ORDER TYPE -->
                <div class="form-card mb-4">
                    <h5 class="fw-700 mb-3"><i class="bi bi-truck me-2 text-primary"></i>Order Type</h5>
                    <div class="row g-3 mb-3">
                        <?php foreach ([
                            ['delivery', 'bi-truck',   'Delivery',  'We bring it to you (₦' . number_format($deliveryFee,0) . ' fee)'],
                            ['takeaway', 'bi-bag',     'Takeaway',  'Pick up at the eatery'],
                            ['dine_in',  'bi-shop',    'Dine In',   'Eat at our restaurant'],
                        ] as [$val,$icon,$label,$desc]): ?>
                        <div class="col-md-4">
                            <label class="d-block" style="cursor:pointer;">
                                <input type="radio" name="order_type" value="<?= $val ?>" class="d-none order-type-radio"
                                       <?= ($_POST['order_type'] ?? 'delivery') === $val ? 'checked' : '' ?>>
                                <div class="order-type-card text-center p-3 rounded-3 border <?= ($_POST['order_type'] ?? 'delivery') === $val ? 'border-primary bg-light' : '' ?>" style="border-width:2px!important;transition:all .2s;">
                                    <i class="bi <?= $icon ?> fs-2 text-primary"></i>
                                    <div class="fw-700 mt-1 small"><?= $label ?></div>
                                    <div class="text-muted" style="font-size:.75rem;"><?= $desc ?></div>
                                </div>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div id="deliveryFields">
                        <label class="form-label">Delivery Address *</label>
                        <textarea name="address" class="form-control" rows="2"
                                  placeholder="Enter full delivery address in Akure"><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
                    </div>
                    <div id="tableFields" class="d-none">
                        <label class="form-label">Table Number</label>
                        <input type="text" name="table_number" class="form-control" placeholder="e.g. Table 5"
                               value="<?= htmlspecialchars($_POST['table_number'] ?? '') ?>">
                    </div>
                </div>

                <!-- PAYMENT METHOD -->
                <div class="form-card mb-4">
                    <h5 class="fw-700 mb-3"><i class="bi bi-credit-card-fill me-2 text-primary"></i>Payment Method</h5>
                    <div class="alert alert-warning py-2 small mb-3">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        <strong>Payment required before delivery.</strong> Choose your preferred payment method below.
                    </div>
                    <div class="row g-3">
                        <?php
                        $payOptions = [];
                        if ($paystackKey) {
                            $payOptions[] = ['paystack', 'bi-shield-check', 'Pay Online (Paystack)', 'Instant card/bank payment via Paystack'];
                        }
                        $payOptions[] = ['transfer', 'bi-phone',        'Bank Transfer',            'Send to our account before pickup/delivery'];
                        $payOptions[] = ['cash',     'bi-cash-stack',   'Cash on Delivery',         'Pay cash when your order arrives'];
                        $payOptions[] = ['card',     'bi-credit-card',  'Card (POS)',                'Pay by POS at pickup or door'];
                        $defaultPay = $paystackKey ? 'paystack' : 'transfer';
                        $selectedPay = $_POST['payment_method'] ?? $defaultPay;
                        foreach ($payOptions as [$val,$icon,$label,$hint]):
                        ?>
                        <div class="col-6 col-md-3">
                            <label class="d-block" style="cursor:pointer;">
                                <input type="radio" name="payment_method" value="<?= $val ?>" class="d-none pay-radio"
                                       <?= $selectedPay === $val ? 'checked' : '' ?>>
                                <div class="pay-card text-center p-3 rounded-3 border <?= $selectedPay === $val ? 'border-primary bg-light' : '' ?>" style="border-width:2px!important;transition:all .2s;" title="<?= htmlspecialchars($hint) ?>">
                                    <i class="bi <?= $icon ?> fs-3 text-primary"></i>
                                    <div class="fw-700 mt-1" style="font-size:.78rem;"><?= $label ?></div>
                                    <div class="text-muted" style="font-size:.68rem;line-height:1.2;"><?= $hint ?></div>
                                </div>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div id="payNote" class="alert mt-3 py-2 small d-none"></div>
                </div>

                <!-- NOTES -->
                <div class="form-card mb-4">
                    <h5 class="fw-700 mb-3"><i class="bi bi-chat-dots me-2 text-primary"></i>Special Instructions</h5>
                    <textarea name="notes" class="form-control" rows="2"
                              placeholder="Allergies, spice level, special requests…"><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary btn-lg w-100" id="placeOrderBtn">
                    <i class="bi bi-bag-check-fill me-2"></i>Place Order
                </button>
            </form>
        </div>

        <!-- ORDER SUMMARY -->
        <div class="col-lg-5">
            <div class="order-summary-card">
                <h5 class="fw-700 mb-4">Your Order</h5>
                <?php foreach ($cart as $item): ?>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <span class="fw-600"><?= htmlspecialchars($item['name']) ?></span>
                        <span class="text-muted ms-1">×<?= $item['qty'] ?></span>
                    </div>
                    <span><?= price($item['price'] * $item['qty']) ?></span>
                </div>
                <?php endforeach; ?>
                <hr>
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-muted">Subtotal</span><span id="checkoutSubtotal"><?= price($subtotal) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-1" id="deliveryFeeRow">
                    <span class="text-muted">Delivery Fee</span>
                    <span id="deliveryFeeAmt"><?= price($deliveryFee) ?></span>
                </div>
                <?php if ($discount > 0): ?>
                <div class="d-flex justify-content-between mb-1 text-success">
                    <span>Promo Discount</span><span>-<?= price($discount) ?></span>
                </div>
                <?php endif; ?>
                <hr>
                <div class="d-flex justify-content-between">
                    <span class="fw-700 fs-5">Total</span>
                    <span class="fw-700 fs-5 text-primary" id="checkoutTotal"><?= price($total) ?></span>
                </div>

                <div class="mt-3 pt-3 border-top">
                    <div class="small text-muted d-flex align-items-center gap-2 mb-2">
                        <i class="bi bi-shield-fill-check text-success"></i> Secure checkout
                    </div>
                    <div class="small text-muted d-flex align-items-center gap-2">
                        <i class="bi bi-clock text-primary"></i> Estimated delivery: 30–60 min
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($paystackKey): ?>
<script src="https://js.paystack.co/v1/inline.js"></script>
<?php endif; ?>

<script>
const subtotalVal  = <?= $subtotal ?>;
const discountVal  = <?= $discount ?>;
const deliveryFeeVal = <?= $deliveryFee ?>;
const paystackKey  = <?= json_encode($paystackKey) ?>;

// Order type toggle
const radios = document.querySelectorAll('.order-type-radio');
const deliveryFields = document.getElementById('deliveryFields');
const tableFields    = document.getElementById('tableFields');
const deliveryFeeEl  = document.getElementById('deliveryFeeAmt');
const totalEl        = document.getElementById('checkoutTotal');
const deliveryFeeRow = document.getElementById('deliveryFeeRow');

function updateOrderType(val) {
    deliveryFields.classList.toggle('d-none', val !== 'delivery');
    tableFields.classList.toggle('d-none', val !== 'dine_in');
    const fee = val === 'delivery' ? deliveryFeeVal : 0;
    deliveryFeeRow.classList.toggle('d-none', fee === 0);
    if (deliveryFeeEl) deliveryFeeEl.textContent = '₦' + fee.toLocaleString('en-NG', {minimumFractionDigits:2});
    const total = subtotalVal + fee - discountVal;
    if (totalEl) totalEl.textContent = '₦' + total.toLocaleString('en-NG', {minimumFractionDigits:2});
    // update card styles
    document.querySelectorAll('.order-type-card').forEach(c => c.classList.remove('border-primary','bg-light'));
    radios.forEach(r => { if (r.checked) r.closest('label').querySelector('.order-type-card').classList.add('border-primary','bg-light'); });
}
radios.forEach(r => r.addEventListener('change', () => updateOrderType(r.value)));
updateOrderType(document.querySelector('.order-type-radio:checked')?.value || 'delivery');

// Payment method card styles + contextual notes
const payNotes = {
    paystack:  { cls: 'alert-info',    icon: 'bi-shield-check',          msg: "You'll complete payment on Paystack's secure page. Your order is confirmed instantly after payment." },
    transfer:  { cls: 'alert-warning', icon: 'bi-phone',                  msg: 'After placing your order you will receive our bank details to transfer the exact amount before delivery/pickup.' },
    cash:      { cls: 'alert-secondary',icon: 'bi-cash-stack',            msg: 'Pay in cash when your order is delivered or when you pick it up at the eatery.' },
    card:      { cls: 'alert-secondary',icon: 'bi-credit-card',           msg: 'Have your card ready for the POS machine at the door (delivery) or at the counter (takeaway/dine-in).' },
};
function updatePayCard(selected) {
    document.querySelectorAll('.pay-card').forEach(c => c.classList.remove('border-primary','bg-light'));
    selected.closest('label').querySelector('.pay-card').classList.add('border-primary','bg-light');
    const note = document.getElementById('payNote');
    if (note) {
        const n = payNotes[selected.value];
        if (n) {
            note.className = 'alert mt-3 py-2 small ' + n.cls;
            note.innerHTML = `<i class="bi ${n.icon} me-1"></i>${n.msg}`;
        } else {
            note.className = 'alert mt-3 py-2 small d-none';
        }
    }
}
document.querySelectorAll('.pay-radio').forEach(r => {
    r.addEventListener('change', function() { updatePayCard(this); });
    if (r.checked) updatePayCard(r);
});

// Update button label when payment method changes
const btnLabels = {
    paystack: '<i class="bi bi-shield-check me-2"></i>Pay with Paystack & Place Order',
    transfer: '<i class="bi bi-bag-check-fill me-2"></i>Place Order — Pay by Transfer',
    cash:     '<i class="bi bi-bag-check-fill me-2"></i>Place Order — Pay Cash on Delivery',
    card:     '<i class="bi bi-bag-check-fill me-2"></i>Place Order — Pay by Card (POS)',
};
function updatePlaceBtn() {
    const v = document.querySelector('.pay-radio:checked')?.value || 'cash';
    const btn = document.getElementById('placeOrderBtn');
    if (btn) btn.innerHTML = btnLabels[v] || btnLabels.cash;
}
document.querySelectorAll('.pay-radio').forEach(r => r.addEventListener('change', updatePlaceBtn));
updatePlaceBtn();

// Form submit — intercept for Paystack
document.getElementById('checkoutForm').addEventListener('submit', function(e) {
    const payMethod = document.querySelector('.pay-radio:checked')?.value;
    if (!paystackKey || payMethod !== 'paystack') return; // proceed normally for non-paystack

    e.preventDefault();

    const name  = document.querySelector('[name="name"]').value.trim();
    const phone = document.querySelector('[name="phone"]').value.trim();
    const email = document.querySelector('[name="email"]').value.trim() || 'no-reply@guest.com';
    if (!name || !phone) {
        document.querySelector('[name="name"]').reportValidity();
        return;
    }

    const orderType = document.querySelector('.order-type-radio:checked')?.value || 'delivery';
    const fee   = orderType === 'delivery' ? deliveryFeeVal : 0;
    const total = Math.round((subtotalVal + fee - discountVal) * 100); // kobo

    const btn = document.getElementById('placeOrderBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Opening payment…';

    const handler = PaystackPop.setup({
        key:       paystackKey,
        email:     email,
        amount:    total,
        currency:  'NGN',
        ref:       'PSK_' + Date.now() + '_' + Math.random().toString(36).slice(2,8).toUpperCase(),
        metadata:  { customer_name: name, phone: phone },
        callback: function(response) {
            document.getElementById('paystackRef').value = response.reference;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Confirming payment…';
            document.getElementById('checkoutForm').submit();
        },
        onClose: function() {
            btn.disabled = false;
            updatePlaceBtn();
        }
    });
    handler.openIframe();
});
</script>

<?php include 'includes/footer.php'; ?>
