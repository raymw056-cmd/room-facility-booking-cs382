<?php
header('Content-Type: application/json');

require_once '../config/db.php';
require_once '../includes/csrf.php';
require_once '../classes/Database.php';
require_once '../classes/Booking.php';

function json_response($available, $message, $statusCode = 200)
{
    http_response_code($statusCode);
    echo json_encode([
        'available' => $available,
        'message' => $message,
    ]);
    exit;
}

function is_valid_ajax_date($date)
{
    $parts = explode('-', $date);
    return count($parts) === 3 && checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]);
}

function is_valid_ajax_time($time)
{
    return preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $time);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Invalid request method.', 405);
}

if (!isset($_SESSION['user_id'])) {
    json_response(false, 'Please login before checking room availability.', 401);
}

if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    json_response(false, 'Admins can view rooms, but cannot submit booking requests.', 403);
}

if (!is_valid_csrf_token($_POST['csrf_token'] ?? '')) {
    json_response(false, 'Invalid form submission. Please refresh the page and try again.', 403);
}

$roomId = (int) ($_POST['room_id'] ?? 0);
$bookingDate = trim($_POST['booking_date'] ?? '');
$startTime = trim($_POST['start_time'] ?? '');
$endTime = trim($_POST['end_time'] ?? '');
$today = date('Y-m-d');

if ($roomId <= 0) {
    json_response(false, 'Please choose a room first.', 422);
}

if (!is_valid_ajax_date($bookingDate)) {
    json_response(false, 'Please choose a valid booking date.', 422);
}

if ($bookingDate < $today) {
    json_response(false, 'Booking date cannot be in the past.', 422);
}

if (!is_valid_ajax_time($startTime) || !is_valid_ajax_time($endTime)) {
    json_response(false, 'Please enter valid start and end times.', 422);
}

if ($startTime >= $endTime) {
    json_response(false, 'End time must be later than start time.', 422);
}

try {
    $pdo = Database::getConnection();

    $roomStmt = $pdo->prepare('SELECT is_available FROM rooms WHERE id = ?');
    $roomStmt->execute([$roomId]);
    $room = $roomStmt->fetch();

    if (!$room) {
        json_response(false, 'Room not found.', 404);
    }

    if (!$room['is_available']) {
        json_response(false, 'This room is currently unavailable for booking.');
    }

    $booking = new Booking($pdo);
    $startTimeForDb = $startTime . ':00';
    $endTimeForDb = $endTime . ':00';

    if ($booking->isAvailable($roomId, $bookingDate, $startTimeForDb, $endTimeForDb)) {
        json_response(true, 'Room is available for this time.');
    }

    json_response(false, 'This room already has a pending or approved booking at this time.');
} catch (PDOException $e) {
    json_response(false, 'Could not check availability. Please try again.', 500);
}
