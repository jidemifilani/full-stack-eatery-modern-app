<?php
require_once 'includes/functions.php';
$pageTitle = 'Login';
if (isLoggedIn()) redirect(BASE_URL . '/');

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    // Rate limit: max 5 attempts per 5 minutes per session
    if (!checkRateLimit('login', 5, 300)) {
        $wait = rateLimitRemaining('login');
        $errors[] = "Too many attempts. Please wait {$wait} seconds before trying again.";
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$email || !$password) {
            $errors[] = 'Email and password are required.';
        } else {
            $db   = getDB();
            $stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            if ($user && password_verify($password, $user['password'])) {
                resetRateLimit('login');
                session_regenerate_id(true);
                $_SESSION['user_id']    = $user['id'];
                $_SESSION['user_name']  = $user['full_name'];
                $_SESSION['user_email'] = $user['email'];
                setFlash('success', 'Welcome back, ' . htmlspecialchars($user['full_name']) . '!');
                // Safe redirect: only allow same-origin paths
                $redirect = $_GET['redirect'] ?? '';
                if (!$redirect || !str_starts_with($redirect, BASE_URL)) {
                    $redirect = BASE_URL . '/';
                }
                redirect($redirect);
            } else {
                $errors[] = 'Invalid email or password.';
            }
        }
    }
}
?>
<?php include 'includes/header.php'; ?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="text-center mb-4">
                <div class="brand-icon mx-auto mb-3"><i class="bi bi-cup-hot-fill"></i></div>
                <h2 class="fw-700">Welcome Back</h2>
                <p class="text-muted">Sign in to your account</p>
            </div>
            <div class="form-card">
                <?php if ($errors): ?>
                <div class="alert alert-danger"><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div>
                <?php endif; ?>
                <form method="POST">
                    <?= csrfField() ?>
                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 btn-lg">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Login
                    </button>
                </form>
                <hr>
                <p class="text-center text-muted mb-0">Don't have an account?
                    <a href="<?= BASE_URL ?>/register" class="fw-600 text-primary">Sign Up</a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
