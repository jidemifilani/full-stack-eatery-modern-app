<?php
require_once 'includes/functions.php';
$pageTitle  = 'Home';
$featured   = getMenuItems(null, true);
$categories = getCategories();
$reviews    = getApprovedReviews(4);
$s          = getAllSettings();
$tagline    = $s['tagline']     ?? 'Taste the Best of Akure';
$eateryName = $s['eatery_name'] ?? 'Akure Delight Eatery';
?>
<?php include 'includes/header.php'; ?>

<!-- HERO -->
<section class="hero">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7 hero-content">
                <div class="hero-badge"><i class="bi bi-award-fill me-1"></i>Akure&rsquo;s #1 Eatery</div>
                <h1><?= htmlspecialchars($tagline) ?><br><span>in Akure</span></h1>
                <p class="lead mt-3 mb-4 opacity-80">Bakery treats, hearty meals, authentic shawarma, and wood-fired pizzas &mdash; all under one roof. Serving Akure with love since 2024.</p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="<?= BASE_URL ?>/menu" class="btn btn-lg" style="background:var(--secondary);color:#fff;font-weight:700;border-radius:12px;padding:.85rem 2.2rem;">
                        <i class="bi bi-bag-fill me-2"></i>Order Now
                    </a>
                    <a href="<?= BASE_URL ?>/reservations" class="btn btn-lg btn-outline-light" style="border-radius:12px;padding:.85rem 2.2rem;font-weight:600;">
                        <i class="bi bi-calendar-check me-2"></i>Reserve a Table
                    </a>
                </div>
                <div class="hero-stats">
                    <div class="hero-stat"><div class="num">500+</div><div class="lbl">Daily Orders</div></div>
                    <div class="hero-stat"><div class="num">4.8&#9733;</div><div class="lbl">Customer Rating</div></div>
                    <div class="hero-stat"><div class="num">30min</div><div class="lbl">Avg Delivery</div></div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- PERKS -->
<section class="perks-section">
    <div class="container">
        <div class="row g-3 g-md-4">
            <?php
            $perks = [
                ['bi-shield-check-fill', '#10b981', 'Fresh Quality',     'Premium local ingredients sourced daily'],
                ['bi-bicycle',           '#f97316', 'Fast Delivery',     'Hot food at your door in ~30 minutes'],
                ['bi-phone-fill',        '#6366f1', 'Easy Online Order', 'Order in seconds, pay securely online'],
                ['bi-emoji-smile-fill',  '#e63946', '100% Satisfaction', 'Love it or we make it right &mdash; guaranteed'],
            ];
            foreach ($perks as [$icon, $color, $title, $desc]):
            ?>
            <div class="col-6 col-md-3">
                <div class="perk-card">
                    <div class="perk-icon" style="background:<?= $color ?>18;color:<?= $color ?>;">
                        <i class="bi <?= $icon ?>"></i>
                    </div>
                    <div class="perk-title"><?= htmlspecialchars($title) ?></div>
                    <p class="perk-desc"><?= $desc ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- SPECIALTIES -->
<section class="specialties-section">
    <div class="container">
        <div class="text-center mb-5">
            <p class="text-uppercase fw-bold small" style="color:var(--primary);letter-spacing:3px;">What We Serve</p>
            <h2 class="specialties-title">Our <span>Specialties</span></h2>
            <div class="specialties-underline mx-auto"></div>
            <p class="text-muted mt-2 mb-0">Four delicious worlds under one roof</p>
        </div>
        <?php
        $catPalette = ['#e63946','#f97316','#0d9488','#ca8a04'];
        ?>
        <div class="row g-4">
            <?php foreach ($categories as $i => $cat):
                $color = $catPalette[$i % count($catPalette)];
                $db2   = getDB();
                $cnt   = $db2->prepare("SELECT COUNT(*) FROM menu_items WHERE category_id=? AND is_available=1");
                $cnt->execute([$cat['id']]);
                $itemCount = $cnt->fetchColumn();
            ?>
            <div class="col-6 col-lg-3">
                <a href="<?= BASE_URL ?>/menu?category=<?= urlencode($cat['slug']) ?>"
                   class="specialty-card" style="--cat-color:<?= htmlspecialchars($color) ?>">
                    <div class="specialty-top-bar"></div>
                    <div class="specialty-body">
                        <div class="specialty-icon" style="background:<?= $color ?>18;color:<?= htmlspecialchars($color) ?>;">
                            <i class="bi <?= $cat['icon'] ?>"></i>
                        </div>
                        <h5 class="specialty-name"><?= htmlspecialchars($cat['name']) ?></h5>
                        <p class="specialty-desc"><?= htmlspecialchars(substr($cat['description'] ?? '', 0, 70)) ?><?= strlen($cat['description'] ?? '') > 70 ? '&hellip;' : '' ?></p>
                        <div class="specialty-footer">
                            <span class="specialty-count"><?= (int)$itemCount ?> items</span>
                            <span class="specialty-browse">Browse <i class="bi bi-arrow-right"></i></span>
                        </div>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- FEATURED ITEMS -->
<?php if ($featured): ?>
<section class="py-5 bg-white">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <h2 class="section-title mb-0">Fan <span>Favourites</span></h2>
                <div class="divider"></div>
            </div>
            <a href="<?= BASE_URL ?>/menu" class="btn btn-outline-primary">View All <i class="bi bi-arrow-right ms-1"></i></a>
        </div>
        <div class="row g-4">
            <?php foreach (array_slice($featured, 0, 8) as $item): ?>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="menu-card">
                    <div class="menu-card-img">
                        <img src="<?= menuItemImage($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" loading="lazy">
                        <div class="menu-badge"><i class="bi bi-star-fill me-1"></i>Popular</div>
                    </div>
                    <div class="menu-card-body">
                        <div class="menu-card-title"><?= htmlspecialchars($item['name']) ?></div>
                        <div class="menu-card-desc"><?= htmlspecialchars(substr($item['description'] ?? '', 0, 70)) ?>...</div>
                        <div class="menu-card-footer">
                            <div class="menu-price"><?= price($item['price']) ?></div>
                            <button class="btn-add btn-add-to-cart"
                                data-id="<?= (int)$item['id'] ?>"
                                data-name="<?= htmlspecialchars($item['name'], ENT_QUOTES) ?>"
                                data-price="<?= (float)$item['price'] ?>"
                                title="Add to cart">
                                <i class="bi bi-plus-lg"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ORDER STEPS -->
<section class="py-5" style="background:linear-gradient(135deg,#1d1d2c,#2a0a0f);">
    <div class="container text-center text-white">
        <h2 class="section-title mb-1">How to <span style="color:var(--secondary)">Order</span></h2>
        <div class="divider center" style="background:linear-gradient(90deg,var(--secondary),var(--primary));"></div>
        <p class="mb-5 opacity-75">Getting your food is quick and easy</p>
        <div class="row g-4">
            <?php $steps = [
                ['1','bi-journal-text','Browse the Menu','Pick your favourites from our menu'],
                ['2','bi-bag-plus','Add to Cart','Select items and quantities'],
                ['3','bi-credit-card','Place Order','Choose delivery or dine-in and pay'],
                ['4','bi-check-circle','Enjoy!','Fresh food delivered or ready to pick up'],
            ]; foreach ($steps as [$n, $icon, $title, $desc]): ?>
            <div class="col-6 col-md-3">
                <div class="rounded-4 p-4" style="background:rgba(255,255,255,.06);">
                    <div style="width:56px;height:56px;background:var(--primary);border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:1.5rem;margin:0 auto 1rem;">
                        <i class="bi <?= $icon ?> text-white"></i>
                    </div>
                    <div class="fw-bold mb-1"><?= htmlspecialchars($title) ?></div>
                    <div class="small opacity-75"><?= htmlspecialchars($desc) ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="mt-5">
            <a href="<?= BASE_URL ?>/menu" class="btn btn-lg" style="background:var(--secondary);color:#fff;border-radius:12px;padding:.8rem 2.5rem;font-weight:700;">
                <i class="bi bi-bag-fill me-2"></i>Order Now
            </a>
        </div>
    </div>
</section>

<!-- REVIEWS -->
<?php if ($reviews): ?>
<section class="py-5 bg-white">
    <div class="container">
        <div class="text-center mb-4">
            <h2 class="section-title">What Customers <span>Say</span></h2>
            <div class="divider center"></div>
        </div>
        <div class="row g-4">
            <?php foreach ($reviews as $r): ?>
            <div class="col-md-6 col-lg-3">
                <div class="review-card">
                    <div class="stars mb-2">
                        <?= str_repeat('<i class="bi bi-star-fill"></i>', (int)$r['rating']) ?>
                        <?= str_repeat('<i class="bi bi-star"></i>', 5 - (int)$r['rating']) ?>
                    </div>
                    <p class="small text-muted fst-italic mb-3">&ldquo;<?= htmlspecialchars($r['comment']) ?>&rdquo;</p>
                    <div class="fw-bold small"><?= htmlspecialchars($r['customer_name']) ?></div>
                    <div class="text-muted" style="font-size:.75rem;"><?= date('M Y', strtotime($r['created_at'])) ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-4">
            <a href="<?= BASE_URL ?>/contact#review" class="btn btn-outline-primary">Leave a Review <i class="bi bi-chat-quote ms-1"></i></a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- CTA BANNER -->
<section class="py-5" style="background:linear-gradient(135deg,var(--primary),#c1121f);">
    <div class="container text-center text-white">
        <h2 class="fw-bold mb-2">Hungry? We&rsquo;ve Got You! <i class="bi bi-emoji-smile-fill"></i></h2>
        <p class="lead mb-4 opacity-75">Call us now or order online &mdash; delivery all over Akure!</p>
        <div class="d-flex flex-wrap justify-content-center gap-3">
            <a href="tel:<?= htmlspecialchars($phone ?? '08012345678') ?>" class="btn btn-light btn-lg fw-bold">
                <i class="bi bi-telephone-fill me-2"></i><?= htmlspecialchars($phone ?? '08012345678') ?>
            </a>
            <a href="https://wa.me/<?= htmlspecialchars($whatsapp ?? '2348012345678') ?>" class="btn btn-outline-light btn-lg fw-bold" target="_blank" rel="noopener">
                <i class="bi bi-whatsapp me-2"></i>WhatsApp Order
            </a>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
