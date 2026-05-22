<?php
require_once __DIR__ . '/auth_check.php';

if ($_SESSION['role'] !== 'admin') {
    $_SESSION['error'] = 'You must be an admin to access that page.';
    header('Location: ../index.php');
    exit;
}
