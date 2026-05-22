<?php
require_once __DIR__ . '/../config/db.php';

if (!isset($pageTitle)) {
    $pageTitle = 'Room / Facility Booking System';
}

if (!isset($basePath)) {
    $basePath = '';
}

if (!function_exists('e')) {
    function e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('format_date')) {
    function format_date($date)
    {
        return date('M d, Y', strtotime($date));
    }
}

if (!function_exists('format_time')) {
    function format_time($time)
    {
        return date('g:i A', strtotime($time));
    }
}

$currentPage = basename($_SERVER['PHP_SELF']);
$isAdminPage = strpos($_SERVER['PHP_SELF'], '/admin/') !== false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle); ?></title>
    <link rel="stylesheet" href="<?php echo e($basePath); ?>assets/css/style.css">
    <script src="<?php echo e($basePath); ?>assets/js/jquery.min.js"></script>
    <script src="<?php echo e($basePath); ?>assets/js/script.js"></script>
</head>
<body>
    <header class="site-header">
        <div class="header-inner">
            <a class="brand" href="<?php echo e($basePath); ?>index.php">
                <img class="brand-logo" src="<?php echo e($basePath); ?>assets/img/logo.svg" alt="" aria-hidden="true">
                <span>Room Booking</span>
            </a>

            <button class="menu-toggle" type="button" aria-label="Open navigation" aria-expanded="false">
                <span></span>
                <span></span>
                <span></span>
            </button>

            <nav class="main-nav" aria-label="Main navigation">
                <a class="<?php echo $currentPage === 'index.php' ? 'active' : ''; ?>" href="<?php echo e($basePath); ?>index.php">Home</a>
                <a class="<?php echo $currentPage === 'rooms.php' || $currentPage === 'room.php' ? 'active' : ''; ?>" href="<?php echo e($basePath); ?>rooms.php">Rooms</a>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if ($_SESSION['role'] !== 'admin'): ?>
                        <a class="<?php echo $currentPage === 'my_bookings.php' ? 'active' : ''; ?>" href="<?php echo e($basePath); ?>my_bookings.php">My Bookings</a>
                    <?php endif; ?>

                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <a class="<?php echo $isAdminPage ? 'active' : ''; ?>" href="<?php echo e($basePath); ?>admin/dashboard.php">Admin</a>
                    <?php endif; ?>

                    <a href="<?php echo e($basePath); ?>logout.php">Logout</a>
                <?php else: ?>
                    <a class="<?php echo $currentPage === 'login.php' ? 'active' : ''; ?>" href="<?php echo e($basePath); ?>login.php">Login</a>
                    <a class="nav-button" href="<?php echo e($basePath); ?>register.php">Register</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="container">
        <?php if (!empty($_SESSION['success'])): ?>
            <div class="message success" role="status">
                <?php echo e($_SESSION['success']); ?>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (!empty($_SESSION['error'])): ?>
            <div class="message error" role="alert">
                <?php echo e($_SESSION['error']); ?>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
