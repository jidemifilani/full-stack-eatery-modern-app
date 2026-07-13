<?php
require_once 'includes/functions.php';
$pageTitle = 'Reserve a Table';
$success = false;
$errors  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $name     = trim($_POST['name'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $date     = $_POST['date'] ?? '';
    $time     = $_POST['time'] ?? '';
    $party    = (int)($_POST['party'] ?? 0);
    $pref     = trim($_POST['table_preference'] ?? '');
    $special  = trim($_POST['special_requests'] ?? '');

    if (!$name)  $errors[] = 'Name is required.';
    if (!$phone) $errors[] = 'Phone number is required.';
    if (!$date)  $errors[] = 'Date is required.';
    if (!$time)  $errors[] = 'Time is required.';
    if ($party < 1 || $party > 20) $errors[] = 'Party size must be between 1 and 20.';

    // Date must be today or future
    if ($date && strtotime($date) < strtotime(date('Y-m-d'))) {
        $errors[] = 'Reservation date must be today or in the future.';
    }

    if (empty($errors)) {
        $db = getDB();
        $db->prepare("INSERT INTO reservations (customer_name, customer_phone, customer_email, reservation_date, reservation_time, party_size, table_preference, special_requests) VALUES (?,?,?,?,?,?,?,?)")
           ->execute([$name, $phone, $email, $date, $time, $party, $pref, $special]);
        $success = true;
    }
}
?>
<?php include 'includes/header.php'; ?>

<div style="background:linear-gradient(135deg,#1d1d2c,#2a0a0f);padding:4rem 0 2rem;" class="text-white">
    <div class="container">
        <h1 class="section-title mb-1">Reserve a <span style="color:var(--secondary)">Table</span></h1>
        <p class="opacity-75 mb-0">Book your spot at Akure Delight Eatery</p>
    </div>
</div>

<div class="container py-5">
    <div class="row g-5 align-items-start">
        <div class="col-lg-7">
            <?php if ($success): ?>
            <div class="form-card text-center py-5">
                <i class="bi bi-calendar-check-fill text-success" style="font-size:4rem;"></i>
                <h3 class="fw-700 mt-3 text-success">Reservation Submitted!</h3>
                <p class="text-muted">We'll call you on <strong><?= htmlspecialchars($phone) ?></strong> to confirm your reservation.</p>
                <a href="<?= BASE_URL ?>/reservations" class="btn btn-primary mt-2">Make Another Reservation</a>
            </div>
            <?php else: ?>
            <div class="form-card">
                <h5 class="fw-700 mb-4"><i class="bi bi-calendar-plus me-2 text-primary"></i>Reservation Details</h5>
                <?php if ($errors): ?>
                <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e) echo '<li>' . htmlspecialchars($e) . '</li>'; ?></ul></div>
                <?php endif; ?>
                <form method="POST">
                    <?= csrfField() ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Full Name *</label>
                            <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($_SESSION['user_name'] ?? $_POST['name'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone Number *</label>
                            <input type="tel" name="phone" class="form-control" required placeholder="080XXXXXXXX" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Email (optional)</label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($_SESSION['user_email'] ?? $_POST['email'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Date *</label>
                            <input type="date" name="date" class="form-control" required min="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($_POST['date'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Time *</label>
                            <select name="time" class="form-select" required>
                                <option value="">Select time</option>
                                <?php
                                $open  = strtotime('07:30');
                                $close = strtotime('21:30');
                                for ($t = $open; $t <= $close; $t += 1800):
                                    $tval = date('H:i', $t);
                                    $tlbl = date('g:i A', $t);
                                    $sel  = ($_POST['time'] ?? '') === $tval ? 'selected' : '';
                                ?>
                                <option value="<?= $tval ?>" <?= $sel ?>><?= $tlbl ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Party Size *</label>
                            <input type="number" name="party" class="form-control" required min="1" max="20" value="<?= htmlspecialchars($_POST['party'] ?? '2') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Table Preference</label>
                            <select name="table_preference" class="form-select">
                                <option value="">No preference</option>
                                <option value="Indoor">Indoor</option>
                                <option value="Outdoor">Outdoor / Balcony</option>
                                <option value="Corner">Corner Table</option>
                                <option value="Private">Private Booth</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Special Requests</label>
                            <textarea name="special_requests" class="form-control" rows="2" placeholder="Birthday setup, dietary restrictions, accessibility needs..."><?= htmlspecialchars($_POST['special_requests'] ?? '') ?></textarea>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 mt-4 btn-lg">
                        <i class="bi bi-calendar-check me-2"></i>Confirm Reservation
                    </button>
                </form>
            </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-5">
            <div class="form-card bg-dark text-white mb-4">
                <h5 class="fw-700 mb-3"><i class="bi bi-info-circle me-2" style="color:var(--secondary);"></i>Reservation Info</h5>
                <ul class="list-unstyled">
                    <li class="mb-3 d-flex gap-2"><i class="bi bi-clock-fill" style="color:var(--secondary);"></i><span>Opening: <strong>7:00 AM – 10:00 PM</strong> daily</span></li>
                    <li class="mb-3 d-flex gap-2"><i class="bi bi-people-fill" style="color:var(--secondary);"></i><span>We have <strong>20 tables</strong> available</span></li>
                    <li class="mb-3 d-flex gap-2"><i class="bi bi-telephone-fill" style="color:var(--secondary);"></i><span>We'll confirm via <strong>phone call</strong></span></li>
                    <li class="mb-3 d-flex gap-2"><i class="bi bi-calendar-x" style="color:var(--secondary);"></i><span>Cancel <strong>2 hours</strong> before your booking</span></li>
                    <li class="d-flex gap-2"><i class="bi bi-heart-fill" style="color:var(--secondary);"></i><span>Special events? We can <strong>decorate</strong> for you!</span></li>
                </ul>
            </div>
            <div class="form-card">
                <h6 class="fw-700 mb-3">Contact Us</h6>
                <div class="d-flex flex-column gap-2">
                    <a href="tel:08012345678" class="btn btn-outline-primary"><i class="bi bi-telephone me-2"></i>0801 234 5678</a>
                    <a href="https://wa.me/2348012345678" class="btn btn-success" target="_blank"><i class="bi bi-whatsapp me-2"></i>WhatsApp Us</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
