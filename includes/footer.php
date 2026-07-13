<?php
$s         = $s         ?? getAllSettings();
$eateryName= $eateryName ?? ($s['eatery_name'] ?? 'Akure Delight Eatery');
$address   = $address   ?? ($s['address']      ?? 'Akure, Ondo State');
$phone     = $phone     ?? ($s['phone']        ?? '08012345678');
$phone2    = $phone2    ?? ($s['phone2']       ?? '');
$email     = isset($s['email']) ? $s['email']  : 'info@akureeatery.com';
$openTime  = $openTime  ?? ($s['opening_time'] ?? '07:00');
$closeTime = $closeTime ?? ($s['closing_time'] ?? '22:00');
$whatsapp  = $whatsapp  ?? ($s['whatsapp']     ?? '2348012345678');
$aboutText = $s['about_text'] ?? 'Akure\'s premier eatery serving fresh bakery goods, delicious meals, authentic shawarma, and wood-fired pizzas since 2024.';
$logo      = $logo      ?? logoImage();
$openDisp  = date('g:iA', strtotime($openTime));
$closeDisp = date('g:iA', strtotime($closeTime));
?>

<!-- BACK TO TOP -->
<button id="backToTop" title="Back to top" aria-label="Back to top">
    <i class="bi bi-arrow-up"></i>
</button>

<!-- FOOTER -->
<footer class="footer mt-5">
    <div class="footer-top py-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="footer-brand d-flex align-items-center gap-2 mb-3">
                        <?php if ($logo): ?>
                        <img src="<?= $logo ?>" alt="logo" style="height:38px;object-fit:contain;border-radius:8px;">
                        <?php else: ?>
                        <div class="brand-icon"><i class="bi bi-cup-hot-fill"></i></div>
                        <div>
                            <div class="brand-name text-white"><?= htmlspecialchars($eateryName) ?></div>
                            <div class="brand-sub">Eatery</div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <p class="footer-about mb-3"><?= htmlspecialchars($aboutText) ?></p>
                    <div class="social-links d-flex gap-2 flex-wrap">
                        <?php if (!empty($s['facebook'])): ?>
                        <a href="<?= htmlspecialchars($s['facebook']) ?>" class="social-btn" target="_blank" rel="noopener"><i class="bi bi-facebook"></i></a>
                        <?php endif; ?>
                        <?php if (!empty($s['instagram'])): ?>
                        <a href="<?= htmlspecialchars($s['instagram']) ?>" class="social-btn" target="_blank" rel="noopener"><i class="bi bi-instagram"></i></a>
                        <?php endif; ?>
                        <a href="https://wa.me/<?= htmlspecialchars($whatsapp) ?>" class="social-btn" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i></a>
                        <?php if (!empty($s['twitter'])): ?>
                        <a href="<?= htmlspecialchars($s['twitter']) ?>" class="social-btn" target="_blank" rel="noopener"><i class="bi bi-twitter-x"></i></a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-6 col-lg-2">
                    <h6 class="footer-heading">Quick Links</h6>
                    <ul class="footer-links">
                        <li><a href="<?= BASE_URL ?>/">Home</a></li>
                        <li><a href="<?= BASE_URL ?>/about">About Us</a></li>
                        <li><a href="<?= BASE_URL ?>/menu">Menu</a></li>
                        <li><a href="<?= BASE_URL ?>/reservations">Reserve a Table</a></li>
                        <li><a href="<?= BASE_URL ?>/track-order">Track Order</a></li>
                        <li><a href="<?= BASE_URL ?>/contact">Contact Us</a></li>
                    </ul>
                </div>
                <div class="col-6 col-lg-3">
                    <h6 class="footer-heading">Our Menu</h6>
                    <ul class="footer-links">
                        <?php foreach (getCategories() as $cat): ?>
                        <li><a href="<?= BASE_URL ?>/menu?category=<?= $cat['slug'] ?>">
                            <i class="bi <?= $cat['icon'] ?> me-1 text-primary"></i><?= htmlspecialchars($cat['name']) ?>
                        </a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="col-lg-3">
                    <h6 class="footer-heading">Contact Us</h6>
                    <ul class="footer-links contact-list">
                        <li><i class="bi bi-geo-alt-fill"></i><?= htmlspecialchars($address) ?></li>
                        <li><i class="bi bi-telephone-fill"></i><a href="tel:<?= htmlspecialchars($phone) ?>"><?= htmlspecialchars($phone) ?></a></li>
                        <?php if ($phone2): ?><li><i class="bi bi-telephone-fill"></i><a href="tel:<?= htmlspecialchars($phone2) ?>"><?= htmlspecialchars($phone2) ?></a></li><?php endif; ?>
                        <?php if ($email): ?><li><i class="bi bi-envelope-fill"></i><a href="mailto:<?= htmlspecialchars($email) ?>"><?= htmlspecialchars($email) ?></a></li><?php endif; ?>
                        <li><i class="bi bi-clock-fill"></i>Mon–Sun: <?= $openDisp ?> – <?= $closeDisp ?></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <div class="footer-bottom py-3">
        <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
            <p class="mb-0 small text-muted">&copy; <?= date('Y') ?> <?= htmlspecialchars($eateryName) ?>. All rights reserved.</p>
            <p class="mb-0 small text-muted">Designed with <i class="bi bi-heart-fill text-danger"></i> in Akure, Nigeria</p>
        </div>
    </div>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JS -->
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<?= $extraScripts ?? '' ?>
</body>
</html>
