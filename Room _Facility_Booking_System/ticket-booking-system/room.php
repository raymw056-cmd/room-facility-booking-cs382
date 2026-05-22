<?php
$pageTitle = 'Room Details - Room Booking';
require_once 'config/db.php';

$isAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$canBook = !isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') === 'user';
$roomId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($roomId <= 0) {
    $_SESSION['error'] = 'Invalid room selected.';
    header('Location: rooms.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM rooms WHERE id = ?');
$stmt->execute([$roomId]);
$room = $stmt->fetch();

if (!$room) {
    $_SESSION['error'] = 'Room not found.';
    header('Location: rooms.php');
    exit;
}

if (!$room['is_available'] && !$isAdmin) {
    $_SESSION['error'] = 'This room is no longer available for booking.';
    header('Location: rooms.php');
    exit;
}

$scheduleStmt = $pdo->prepare(
    "SELECT b.*, u.full_name
     FROM bookings b
     JOIN users u ON b.user_id = u.id
     WHERE b.room_id = ?
       AND b.booking_date >= CURDATE()
       AND b.status IN ('pending', 'approved')
     ORDER BY b.booking_date ASC, b.start_time ASC
     LIMIT 10"
);
$scheduleStmt->execute([$roomId]);
$upcomingBookings = $scheduleStmt->fetchAll();

include 'includes/header.php';
?>

<section class="details-layout">
    <article class="details-main">
        <div class="card-topline">
            <?php if ($room['is_available']): ?>
                <span class="status available">Available</span>
            <?php else: ?>
                <span class="status unavailable">Unavailable</span>
            <?php endif; ?>
            <span><?php echo (int) $room['capacity']; ?> seats</span>
        </div>

        <h1><?php echo e($room['name']); ?></h1>
        <p class="muted"><?php echo e($room['location']); ?></p>
        <p><?php echo e($room['description']); ?></p>

        <div class="details-actions">
            <a class="button secondary" href="rooms.php">Back to Rooms</a>
            <?php if ($room['is_available'] && $canBook): ?>
                <a class="button primary" href="book.php?room_id=<?php echo (int) $room['id']; ?>">Request Booking</a>
            <?php endif; ?>
        </div>
    </article>

    <aside class="schedule-panel">
        <h2>Upcoming Schedule</h2>

        <?php if (count($upcomingBookings) > 0): ?>
            <div class="schedule-list">
                <?php foreach ($upcomingBookings as $booking): ?>
                    <div class="schedule-item">
                        <strong><?php echo format_date($booking['booking_date']); ?></strong>
                        <span><?php echo format_time($booking['start_time']); ?> - <?php echo format_time($booking['end_time']); ?></span>
                        <span class="status <?php echo e($booking['status']); ?>"><?php echo ucfirst(e($booking['status'])); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="muted">No upcoming pending or approved bookings.</p>
        <?php endif; ?>
    </aside>
</section>

<?php include 'includes/footer.php'; ?>
