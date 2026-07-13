<?php
require_once 'includes/functions.php';
$pageTitle = 'Contact & Reviews';
$reviewSuccess = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    verifyCsrf();
    $rname   = trim($_POST['rname'] ?? '');
    $rating  = (int)($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    if (!$rname)  $errors[] = 'Your name is required.';
    if ($rating < 1 || $rating > 5) $errors[] = 'Please select a rating.';
    if (!$comment) $errors[] = 'Please write a comment.';

    if (empty($errors)) {
        $db = getDB();
        $db->prepare("INSERT INTO reviews (user_id, customer_name, rating, comment) VALUES (?,?,?,?)")
           ->execute([$_SESSION['user_id'] ?? null, $rname, $rating, $comment]);
        $reviewSuccess = true;
    }
}
?>
<?php include 'includes/header.php'; ?>

<div style="background:linear-gradient(135deg,#1d1d2c,#2a0a0f);padding:4rem 0 2rem;" class="text-white">
    <div class="container">
        <h1 class="section-title mb-1">Contact & <span style="color:var(--secondary)">Reviews</span></h1>
        <p class="opacity-75 mb-0">Get in touch or share your experience</p>
    </div>
</div>

<div class="container py-5">
    <div class="row g-5">
        <!-- CONTACT INFO + MAP -->
        <div class="col-lg-5">
            <div class="form-card mb-4">
                <h5 class="fw-700 mb-4"><i class="bi bi-geo-alt-fill me-2 text-primary"></i>Find Us</h5>
                <ul class="list-unstyled">
                    <li class="mb-3 d-flex gap-3">
                        <i class="bi bi-geo-alt-fill text-primary mt-1"></i>
                        <div><strong>Address</strong><br>12 Oyemekun Road, Akure, Ondo State</div>
                    </li>
                    <li class="mb-3 d-flex gap-3">
                        <i class="bi bi-telephone-fill text-primary mt-1"></i>
                        <div><strong>Phone</strong><br>
                            <a href="tel:08012345678">0801 234 5678</a><br>
                            <a href="tel:08098765432">0809 876 5432</a>
                        </div>
                    </li>
                    <li class="mb-3 d-flex gap-3">
                        <i class="bi bi-envelope-fill text-primary mt-1"></i>
                        <div><strong>Email</strong><br><a href="mailto:info@akureeatery.com">info@akureeatery.com</a></div>
                    </li>
                    <li class="mb-3 d-flex gap-3">
                        <i class="bi bi-clock-fill text-primary mt-1"></i>
                        <div><strong>Hours</strong><br>Monday – Sunday<br>7:00 AM – 10:00 PM</div>
                    </li>
                </ul>
                <div class="d-flex gap-2 mt-2">
                    <a href="https://wa.me/2348012345678" class="btn btn-success btn-sm" target="_blank"><i class="bi bi-whatsapp me-1"></i>WhatsApp</a>
                    <a href="https://www.instagram.com" class="btn btn-outline-secondary btn-sm" target="_blank"><i class="bi bi-instagram me-1"></i>Instagram</a>
                    <a href="https://www.facebook.com" class="btn btn-outline-secondary btn-sm" target="_blank"><i class="bi bi-facebook me-1"></i>Facebook</a>
                </div>
            </div>
            <!-- Map placeholder -->
            <div class="rounded-4 overflow-hidden" style="height:250px;background:#e9ecef;display:flex;align-items:center;justify-content:center;">
                <div class="text-center text-muted">
                    <i class="bi bi-map" style="font-size:3rem;"></i>
                    <p class="mt-2">12 Oyemekun Road, Akure</p>
                    <a href="https://maps.google.com/?q=Oyemekun+Road+Akure" target="_blank" class="btn btn-primary btn-sm">
                        <i class="bi bi-map-fill me-1"></i>Open in Google Maps
                    </a>
                </div>
            </div>
        </div>

        <!-- REVIEW FORM -->
        <div class="col-lg-7" id="review">
            <div class="form-card">
                <h5 class="fw-700 mb-4"><i class="bi bi-chat-quote me-2 text-primary"></i>Leave a Review</h5>
                <?php if ($reviewSuccess): ?>
                <div class="text-center py-4">
                    <i class="bi bi-star-fill text-warning" style="font-size:3rem;"></i>
                    <h4 class="fw-700 mt-2">Thank You for Your Review!</h4>
                    <p class="text-muted">Your review will appear after approval. We appreciate your feedback!</p>
                    <a href="contact.php#review" class="btn btn-outline-primary">Write Another Review</a>
                </div>
                <?php else: ?>
                <?php if ($errors): ?>
                <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e) echo '<li>' . htmlspecialchars($e) . '</li>'; ?></ul></div>
                <?php endif; ?>
                <form method="POST">
                    <?= csrfField() ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Your Name *</label>
                            <input type="text" name="rname" class="form-control" required value="<?= htmlspecialchars($_SESSION['user_name'] ?? $_POST['rname'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Rating *</label>
                            <div class="d-flex gap-2 mt-1 star-rating-input">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                <label class="star-label" style="cursor:pointer;font-size:1.8rem;color:#dee2e6;">
                                    <input type="radio" name="rating" value="<?= $i ?>" class="d-none" <?= ($_POST['rating'] ?? '') == $i ? 'checked' : '' ?>>
                                    <i class="bi bi-star-fill"></i>
                                </label>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Your Review *</label>
                            <textarea name="comment" class="form-control" rows="4" required placeholder="Tell us about your experience — the food, service, ambiance..."><?= htmlspecialchars($_POST['comment'] ?? '') ?></textarea>
                        </div>
                    </div>
                    <button type="submit" name="submit_review" class="btn btn-primary w-100 mt-4">
                        <i class="bi bi-send me-2"></i>Submit Review
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
// Star rating highlight
const labels = document.querySelectorAll('.star-label');
labels.forEach((lbl, i) => {
    lbl.addEventListener('mouseenter', () => {
        labels.forEach((l, j) => l.style.color = j <= i ? '#ffc107' : '#dee2e6');
    });
    lbl.addEventListener('click', () => {
        labels.forEach((l, j) => l.style.color = j <= i ? '#ffc107' : '#dee2e6');
    });
});
document.querySelector('.star-rating-input')?.addEventListener('mouseleave', () => {
    const checked = document.querySelector('input[name="rating"]:checked');
    const idx = checked ? parseInt(checked.value) - 1 : -1;
    labels.forEach((l, j) => l.style.color = j <= idx ? '#ffc107' : '#dee2e6');
});
// Highlight pre-selected
const preChecked = document.querySelector('input[name="rating"]:checked');
if (preChecked) {
    const idx = parseInt(preChecked.value) - 1;
    labels.forEach((l, j) => l.style.color = j <= idx ? '#ffc107' : '#dee2e6');
}
</script>

<?php include 'includes/footer.php'; ?>
