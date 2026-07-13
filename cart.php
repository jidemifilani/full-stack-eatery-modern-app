<?php
require_once 'includes/functions.php';
$pageTitle = 'Shopping Cart';
$cart      = $_SESSION['cart'] ?? [];
$subtotal  = cartTotal();
$deliveryFee = 500;
$discount  = $_SESSION['promo_discount'] ?? 0;
$total     = $subtotal + $deliveryFee - $discount;
?>
<?php include 'includes/header.php'; ?>

<div style="background:#f8f9fa;padding:3rem 0 1.5rem;">
    <div class="container">
        <h1 class="section-title mb-0">Shopping <span>Cart</span></h1>
        <p class="text-muted"><?= cartCount() ?> item<?= cartCount() !== 1 ? 's' : '' ?> in your cart</p>
    </div>
</div>

<div class="container py-4">
<?php if (empty($cart)): ?>
    <div class="empty-state py-5">
        <i class="bi bi-bag text-muted"></i>
        <h4>Your cart is empty</h4>
        <p class="text-muted">Add some delicious items from our menu!</p>
        <a href="<?= BASE_URL ?>/menu" class="btn btn-primary btn-lg"><i class="bi bi-journal-text me-2"></i>Browse Menu</a>
    </div>
<?php else: ?>
<div class="row g-4">
    <!-- CART ITEMS -->
    <div class="col-lg-8">
        <?php foreach ($cart as $id => $item): ?>
        <div class="cart-item-row" id="cart-row-<?= $id ?>">
            <div class="row align-items-center g-3">
                <div class="col-auto">
                    <div style="width:70px;height:70px;background:#f0ebe3;border-radius:12px;display:flex;align-items:center;justify-content:center;">
                        <i class="bi bi-cup-hot-fill text-muted" style="font-size:2rem;"></i>
                    </div>
                </div>
                <div class="col">
                    <div class="fw-700"><?= htmlspecialchars($item['name']) ?></div>
                    <div class="text-muted small"><?= price($item['price']) ?> each</div>
                </div>
                <div class="col-auto">
                    <div class="qty-control">
                        <button class="qty-btn" data-action="dec" data-id="<?= $id ?>"><i class="bi bi-dash"></i></button>
                        <span class="qty-num" id="qty-<?= $id ?>"><?= $item['qty'] ?></span>
                        <button class="qty-btn" data-action="inc" data-id="<?= $id ?>"><i class="bi bi-plus"></i></button>
                    </div>
                </div>
                <div class="col-auto text-end">
                    <div class="menu-price"><?= price($item['price'] * $item['qty']) ?></div>
                </div>
                <div class="col-auto">
                    <button class="btn btn-sm btn-outline-danger btn-remove-cart" data-id="<?= $id ?>" title="Remove">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>

        <!-- PROMO CODE -->
        <div class="form-card mt-3">
            <h6 class="fw-700 mb-3"><i class="bi bi-tag-fill me-2 text-primary"></i>Promo Code</h6>
            <div class="input-group" style="max-width:360px;">
                <input type="text" id="promoCode" class="form-control" placeholder="Enter promo code" value="<?= htmlspecialchars($_SESSION['promo_code'] ?? '') ?>">
                <button class="btn btn-outline-primary" id="applyPromo">Apply</button>
            </div>
            <div id="promoResult" class="mt-2 small"></div>
            <div class="mt-1 text-muted" style="font-size:.78rem;">Try: <code>WELCOME10</code> or <code>AKURE500</code></div>
        </div>

        <div class="mt-3">
            <a href="<?= BASE_URL ?>/menu" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-2"></i>Continue Shopping</a>
        </div>
    </div>

    <!-- ORDER SUMMARY -->
    <div class="col-lg-4">
        <div class="order-summary-card">
            <h5 class="fw-700 mb-4">Order Summary</h5>
            <div class="d-flex justify-content-between mb-2">
                <span class="text-muted">Subtotal</span>
                <span id="cart-subtotal"><?= price($subtotal) ?></span>
            </div>
            <div class="d-flex justify-content-between mb-2">
                <span class="text-muted">Delivery Fee</span>
                <span><?= price($deliveryFee) ?></span>
            </div>
            <div class="d-flex justify-content-between mb-2 <?= $discount > 0 ? '' : 'd-none' ?>" id="discountRow">
                <span class="text-muted text-success">Promo Discount</span>
                <span class="text-success" id="discountAmt"><?= $discount > 0 ? '-' . price($discount) : '' ?></span>
            </div>
            <hr>
            <div class="d-flex justify-content-between mb-4">
                <span class="fw-700 fs-5">Total</span>
                <span class="fw-700 fs-5 text-primary" id="cart-total"><?= price($total) ?></span>
            </div>
            <a href="<?= BASE_URL ?>/checkout" class="btn btn-primary w-100 btn-lg">
                <i class="bi bi-credit-card me-2"></i>Proceed to Checkout
            </a>
            <p class="text-muted text-center small mt-3 mb-0">
                <i class="bi bi-shield-check me-1"></i>Secure & easy checkout
            </p>
        </div>
    </div>
</div>
<?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
