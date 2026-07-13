<?php
require_once '../includes/functions.php';

if (isAdminLoggedIn()) {
    redirect(BASE_URL . '/admin/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    if (!checkRateLimit('admin_login', 5, 300)) {
        $wait  = rateLimitRemaining('admin_login');
        $error = "Too many attempts. Please wait {$wait} seconds.";
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email && $password) {
            $db   = getDB();
            $stmt = $db->prepare("SELECT * FROM admin_users WHERE email=? AND is_active=1");
            $stmt->execute([$email]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                resetRateLimit('admin_login');
                session_regenerate_id(true);
                $_SESSION['admin_id']   = $admin['id'];
                $_SESSION['admin_name'] = $admin['full_name'];
                $_SESSION['admin_role'] = $admin['role'];
                redirect(BASE_URL . '/admin/index.php');
            } else {
                $error = 'Invalid email or password.';
            }
        } else {
            $error = 'Please enter your email and password.';
        }
    }
}

$s = getAllSettings();
$logo = logoImage();
$eateryName = $s['eatery_name'] ?? 'Akure Delight Eatery';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login — <?= htmlspecialchars($eateryName) ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing: border-box; }
body {
    font-family: 'Poppins', sans-serif;
    margin: 0;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, <?= htmlspecialchars($s['theme_dark'] ?? '#1d1d2c') ?> 0%, #2a0a0f 100%);
    padding: 1.5rem;
}
.login-card {
    background: #fff;
    border-radius: 20px;
    padding: 2.5rem 2rem;
    width: 100%;
    max-width: 420px;
    box-shadow: 0 24px 60px rgba(0,0,0,.3);
}
.login-brand { text-align: center; margin-bottom: 2rem; }
.login-icon {
    width: 64px; height: 64px;
    background: linear-gradient(135deg, <?= htmlspecialchars($s['theme_primary'] ?? '#e63946') ?>, <?= htmlspecialchars($s['theme_secondary'] ?? '#f4a261') ?>);
    border-radius: 18px;
    display: inline-flex; align-items: center; justify-content: center;
    font-size: 1.8rem; color: #fff;
    margin-bottom: 1rem;
}
.login-title  { font-size: 1.5rem; font-weight: 800; color: #1d1d2c; margin: 0 0 .25rem; }
.login-sub    { font-size: .85rem; color: #718096; }
.form-label   { font-weight: 600; font-size: .875rem; color: #4a5568; }
.form-control {
    border: 1.5px solid #e2e8f0;
    border-radius: 10px;
    padding: .65rem 1rem;
    font-family: inherit;
    font-size: .9rem;
    transition: border-color .2s, box-shadow .2s;
}
.form-control:focus {
    border-color: <?= htmlspecialchars($s['theme_primary'] ?? '#e63946') ?>;
    box-shadow: 0 0 0 3px rgba(230,57,70,.1);
    outline: none;
}
.btn-login {
    width: 100%;
    padding: .75rem;
    background: <?= htmlspecialchars($s['theme_primary'] ?? '#e63946') ?>;
    border: 0;
    border-radius: 12px;
    color: #fff;
    font-family: inherit;
    font-size: 1rem;
    font-weight: 700;
    cursor: pointer;
    transition: opacity .2s, transform .15s;
    margin-top: .5rem;
}
.btn-login:hover { opacity: .9; transform: translateY(-1px); }
.back-link { text-align:center; margin-top:1.5rem; }
.back-link a { color: #718096; font-size: .85rem; text-decoration: none; }
.back-link a:hover { color: <?= htmlspecialchars($s['theme_primary'] ?? '#e63946') ?>; }
.alert-danger { border-radius: 10px; font-size: .875rem; }
</style>
</head>
<body>
<div class="login-card">
    <div class="login-brand">
        <?php if ($logo): ?>
        <img src="<?= $logo ?>" alt="logo" style="height:60px;object-fit:contain;margin-bottom:1rem;display:block;margin-inline:auto;">
        <?php else: ?>
        <div class="login-icon"><i class="bi bi-cup-hot-fill"></i></div>
        <?php endif; ?>
        <div class="login-title"><?= htmlspecialchars($eateryName) ?></div>
        <div class="login-sub">Admin Panel — Sign In</div>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-danger py-2 mb-3"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" novalidate>
        <?= csrfField() ?>
        <div class="mb-3">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-control" placeholder="admin@example.com"
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autofocus>
        </div>
        <div class="mb-4">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" placeholder="••••••••" required>
        </div>
        <button type="submit" class="btn-login"><i class="bi bi-shield-lock me-2"></i>Sign In</button>
    </form>

    <div class="back-link">
        <a href="<?= BASE_URL ?>/index.php"><i class="bi bi-arrow-left me-1"></i>Back to website</a>
    </div>
</div>
</body>
</html>
