<?php
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = 'Please login first.';
    $loginPath = strpos($_SERVER['SCRIPT_NAME'], '/admin/') !== false ? '../login.php' : 'login.php';
    header('Location: ' . $loginPath);
    exit;
}
