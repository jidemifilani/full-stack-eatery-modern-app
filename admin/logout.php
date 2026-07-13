<?php
require_once '../includes/functions.php';
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();
session_start();
session_regenerate_id(true);
header('Location: ' . BASE_URL . '/admin/login.php');
exit;
