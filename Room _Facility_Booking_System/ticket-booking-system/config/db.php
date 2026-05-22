<?php
// Start sessions on every page that includes this file.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Laragon usually uses root with an empty password by default.
$host = 'localhost';
$dbname = 'room_booking_system';
$dbUser = 'root';
$dbPass = '';
$charset = 'utf8mb4';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=$charset",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    die('Database connection failed. Please check config/db.php and import database.sql.');
}
