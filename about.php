<?php
require_once 'includes/functions.php';
$pageTitle = 'About Us';
$s         = getAllSettings();
$eateryName = $s['eatery_name'] ?? 'Akure Delight Eatery';
$tagline    = $s['tagline']     ?? 'Taste the Best of Akure';
$aboutText  = $s['about_text']  ?? "Akure's premier eatery serving fresh bakery goods, delicious meals, authentic shawarma, and wood-fired pizzas since 2024.";
$address    = $s['address']     ?? 'Akure, Ondo State';
$phone      = $s['phone']       ?? '08012345678';
$openTime   = date('g:iA', strtotime($s['opening_time'] ?? '07:00'));
$closeTime  = date('g:iA', strtotime($s['closing_time'] ?? '22:00'));
$logo       = logoImage();
?>
<?php include 'includes/header.php'; ?>

<!-- HERO -->
<section class="about-hero">
    <div class="about-hero-overlay"></div>
    <div class="container about-hero-content">
        <p class="about-label">Our Story</p>
        <h1 class="about-hero-title">Crafted with Passion,<br>Served with Love</h1>
        <p class="about-hero-sub"><?= htmlspecialchars($tagline) ?></p>
        <div class="d-flex gap-3 flex-wrap justify-content-center mt-4">
            <a href="<?= BASE_URL ?>/menu" class="btn btn-primary btn-lg px-5">Explore Menu</a>
            <a href="<?= BASE_URL ?>/reservations" class="btn btn-outline-light btn-lg px-5">Reserve a Table</a>
        </div>
    </div>
</section>

<!-- INTRO + STORY -->
<section class="py-5">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-6" data-animate>
                <div class="about-img-grid">
                    <div class="about-img-main">
                        <img src="assets/images/about-food1.jpg"
                             onerror="this.src='assets/images/food-placeholder.svg'"
                             alt="Our kitchen" loading="lazy">
                    </div>
                    <div class="about-img-accent">
                        <img src="assets/images/about-food2.jpg"
                             onerror="this.src='assets/images/food-placeholder.svg'"
                             alt="Fresh ingredients" loading="lazy">
                        <div class="about-img-badge">
                            <span class="fw-800 fs-4" style="color:var(--primary)">2024</span>
                            <span class="small d-block">Established</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6" data-animate>
                <p class="about-eyebrow">Who We Are</p>
                <h2 class="about-section-title">A Taste of Home,<br>Right in <span>Akure</span></h2>
                <p class="about-body"><?= htmlspecialchars($aboutText) ?></p>
                <p class="about-body">Every dish that leaves our kitchen is made from fresh, locally sourced ingredients, prepared by chefs who genuinely care about flavour. Whether you are dropping in for a quick bite, ordering delivery, or celebrating a special occasion, we treat every meal as an opportunity to make your day a little better.</p>
                <div class="about-info-list mt-4">
                    <div class="about-info-item">
                        <i class="bi bi-geo-alt-fill"></i>
                        <span><?= htmlspecialchars($address) ?></span>
                    </div>
                    <div class="about-info-item">
                        <i class="bi bi-clock-fill"></i>
                        <span>Open daily: <?= $openTime ?> – <?= $closeTime ?></span>
                    </div>
                    <div class="about-info-item">
                        <i class="bi bi-telephone-fill"></i>
                        <a href="tel:<?= htmlspecialchars($phone) ?>"><?= htmlspecialchars($phone) ?></a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- STATS BAR -->
<section class="about-stats-bar">
    <div class="container">
        <div class="row g-4 text-center">
            <?php $stats = [
                ['500+', 'Happy Customers',    'bi-emoji-smile-fill'],
                ['50+',  'Menu Items',          'bi-journal-text'],
                ['4',    'Food Categories',     'bi-grid-fill'],
                ['100%', 'Fresh Ingredients',   'bi-leaf-fill'],
            ]; ?>
            <?php foreach ($stats as [$num, $label, $icon]): ?>
            <div class="col-6 col-md-3" data-animate>
                <div class="about-stat">
                    <i class="bi <?= $icon ?> about-stat-icon"></i>
                    <div class="about-stat-num"><?= $num ?></div>
                    <div class="about-stat-label"><?= $label ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- WHY CHOOSE US -->
<section class="py-5 bg-white">
    <div class="container">
        <div class="text-center mb-5">
            <p class="about-eyebrow">Why Choose Us</p>
            <h2 class="about-section-title">More than just <span>great food</span></h2>
        </div>
        <div class="row g-4">
            <?php $features = [
                ['bi-award-fill',       '#e63946', 'Top Quality',          'We use only the freshest ingredients sourced daily from trusted local suppliers.'],
                ['bi-lightning-fill',   '#f97316', 'Fast Service',         'Hot food, fast delivery — we respect your time as much as we love feeding you.'],
                ['bi-heart-fill',       '#e63946', 'Made with Love',       'Every recipe is crafted with care, ensuring every bite feels like home.'],
                ['bi-bag-check-fill',   '#16a34a', 'Easy Ordering',        'Order online in seconds — from browsing to checkout, it is simple and secure.'],
                ['bi-shield-fill-check','#3b82f6', 'Hygiene First',        'Our kitchen meets the highest food safety standards because your health matters.'],
                ['bi-headset',          '#8b5cf6', '24/7 Support',         'Questions? Our team is always available on WhatsApp to help you out.'],
            ]; ?>
            <?php foreach ($features as [$icon, $color, $title, $desc]): ?>
            <div class="col-md-6 col-lg-4" data-animate>
                <div class="about-feature-card">
                    <div class="about-feature-icon" style="background:<?= $color ?>18;color:<?= $color ?>">
                        <i class="bi <?= $icon ?>"></i>
                    </div>
                    <h5 class="about-feature-title"><?= $title ?></h5>
                    <p class="about-feature-desc"><?= $desc ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- WHAT WE SERVE -->
<section class="py-5" style="background:#fff8f3;">
    <div class="container">
        <div class="text-center mb-5">
            <p class="about-eyebrow">Our Specialities</p>
            <h2 class="about-section-title">Something for <span>everyone</span></h2>
        </div>
        <div class="row g-4 justify-content-center">
            <?php
            $specialities = [
                ['bi-cake2',         '#e63946', 'Bakery',       'Freshly baked bread, cakes, pastries and more — straight out of the oven.'],
                ['bi-bowl-hot',      '#f97316', 'Nigerian Meals','Jollof rice, fried rice, pepper soup and all your favourite local dishes.'],
                ['bi-egg-fried',     '#eab308', 'Shawarma',     'Authentic wraps loaded with grilled protein, fresh veggies and signature sauce.'],
                ['bi-fire',          '#ef4444', 'Pizzas',       'Wood-fired pizzas with hand-stretched dough and generous toppings.'],
            ];
            foreach ($specialities as [$icon, $color, $name, $desc]): ?>
            <div class="col-6 col-lg-3" data-animate>
                <div class="about-speciality">
                    <div class="about-speciality-icon" style="background:<?= $color ?>;">
                        <i class="bi <?= $icon ?>"></i>
                    </div>
                    <h6 class="fw-800 mt-3 mb-1"><?= $name ?></h6>
                    <p class="text-muted small mb-0"><?= $desc ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- CTA -->
<section class="about-cta">
    <div class="container text-center">
        <h2 class="fw-800 text-white mb-2">Ready to taste the difference?</h2>
        <p class="text-white-50 mb-4">Order now and get your food delivered fresh to your door.</p>
        <div class="d-flex gap-3 justify-content-center flex-wrap">
            <a href="<?= BASE_URL ?>/menu" class="btn btn-light btn-lg px-5 fw-700" style="color:var(--primary)">
                <i class="bi bi-bag me-2"></i>Order Now
            </a>
            <a href="<?= BASE_URL ?>/contact" class="btn btn-outline-light btn-lg px-5">
                <i class="bi bi-chat-dots me-2"></i>Contact Us
            </a>
        </div>
    </div>
</section>

<style>
/* ── Hero ── */
.about-hero {
    min-height: 480px;
    background: linear-gradient(135deg, var(--dark) 0%, #2a0a0f 100%);
    display: flex; align-items: center; justify-content: center;
    position: relative; overflow: hidden; text-align: center;
}
.about-hero::before {
    content: '';
    position: absolute; inset: 0;
    background: url('assets/images/hero-food.jpg') center/cover no-repeat;
    opacity: .12;
}
.about-hero-content { position: relative; z-index: 1; padding: 4rem 1rem; }
.about-label {
    display: inline-block;
    background: var(--primary); color: #fff;
    padding: .25rem .9rem; border-radius: 50px;
    font-size: .75rem; font-weight: 700; letter-spacing: 1px;
    text-transform: uppercase; margin-bottom: 1rem;
}
.about-hero-title {
    font-size: clamp(2rem, 5vw, 3.25rem);
    font-weight: 800; color: #fff; line-height: 1.15;
    margin-bottom: .75rem;
}
.about-hero-sub { color: rgba(255,255,255,.65); font-size: 1.05rem; }

/* ── Eyebrow + Section title ── */
.about-eyebrow {
    color: var(--primary); font-weight: 700; font-size: .8rem;
    text-transform: uppercase; letter-spacing: 1.5px; margin-bottom: .4rem;
}
.about-section-title {
    font-size: clamp(1.6rem, 3.5vw, 2.25rem);
    font-weight: 800; color: #1a1a2e; line-height: 1.2;
    margin-bottom: 1.25rem;
}
.about-section-title span { color: var(--primary); }

/* ── Image grid ── */
.about-img-grid { position: relative; padding-bottom: 2rem; padding-right: 2rem; }
.about-img-main {
    border-radius: 20px; overflow: hidden;
    box-shadow: 0 20px 60px rgba(0,0,0,.14);
}
.about-img-main img { width: 100%; height: 380px; object-fit: cover; display: block; }
.about-img-accent {
    position: absolute; bottom: 0; right: 0;
    width: 44%; border-radius: 16px; overflow: hidden;
    box-shadow: 0 10px 30px rgba(0,0,0,.18);
    background: #fff;
}
.about-img-accent img { width: 100%; height: 160px; object-fit: cover; display: block; }
.about-img-badge {
    padding: .75rem; text-align: center;
    background: #fff; border-top: 1px solid #f0e8e0;
}

/* ── Body text ── */
.about-body { color: #555; line-height: 1.85; font-size: .95rem; margin-bottom: 1rem; }

/* ── Info list ── */
.about-info-list { display: flex; flex-direction: column; gap: .6rem; }
.about-info-item {
    display: flex; align-items: center; gap: .75rem;
    font-size: .9rem; color: #444;
}
.about-info-item i { color: var(--primary); font-size: 1rem; flex-shrink: 0; }
.about-info-item a { color: #444; text-decoration: none; }
.about-info-item a:hover { color: var(--primary); }

/* ── Stats bar ── */
.about-stats-bar {
    background: var(--dark); padding: 4rem 0;
}
.about-stat { padding: 1rem; }
.about-stat-icon { font-size: 2rem; color: var(--secondary); margin-bottom: .5rem; display: block; }
.about-stat-num  { font-size: 2.25rem; font-weight: 800; color: #fff; line-height: 1; }
.about-stat-label{ font-size: .82rem; color: rgba(255,255,255,.5); margin-top: .25rem; }

/* ── Feature cards ── */
.about-feature-card {
    background: #fff; border: 1.5px solid #f0e8e0;
    border-radius: 18px; padding: 1.75rem;
    transition: transform .2s, box-shadow .2s; height: 100%;
}
.about-feature-card:hover { transform: translateY(-4px); box-shadow: 0 12px 36px rgba(0,0,0,.08); }
.about-feature-icon {
    width: 52px; height: 52px; border-radius: 14px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.3rem; margin-bottom: 1rem;
}
.about-feature-title { font-size: 1rem; font-weight: 700; color: #1a1a2e; margin-bottom: .4rem; }
.about-feature-desc  { font-size: .85rem; color: #777; line-height: 1.7; margin: 0; }

/* ── Specialities ── */
.about-speciality { text-align: center; padding: 1rem .5rem; }
.about-speciality-icon {
    width: 72px; height: 72px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.75rem; color: #fff; margin: 0 auto;
    box-shadow: 0 8px 24px rgba(0,0,0,.12);
}

/* ── CTA ── */
.about-cta {
    background: linear-gradient(135deg, var(--primary) 0%, #c0392b 100%);
    padding: 5rem 1rem;
}
</style>

<?php include 'includes/footer.php'; ?>
