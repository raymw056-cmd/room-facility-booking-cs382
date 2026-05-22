<?php
$pageTitle = 'My Bookings - Room Booking';
require_once 'includes/auth_check.php';

$stmt = $pdo->prepare(
    "SELECT b.*, r.name AS room_name, r.location
     FROM bookings b
     JOIN rooms r ON b.room_id = r.id
     WHERE b.user_id = ?
     ORDER BY b.booking_date DESC, b.start_time DESC"
);
$stmt->execute([$_SESSION['user_id']]);
$bookings = $stmt->fetchAll();

include 'includes/header.php';
?>

<section class="page-header">
    <div>
        <p class="eyebrow">Requests</p>
        <h1>My Bookings</h1>
    </div>
    <a class="button primary" href="rooms.php">Book a Room</a>
</section>

<?php if (count($bookings) > 0): ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Room</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Purpose</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bookings as $booking): ?>
                    <tr>
                        <td>
                            <strong><?php echo e($booking['room_name']); ?></strong>
                            <span class="table-subtext"><?php echo e($booking['location']); ?></span>
                        </td>
                        <td><?php echo format_date($booking['booking_date']); ?></td>
                        <td><?php echo format_time($booking['start_time']); ?> - <?php echo format_time($booking['end_time']); ?></td>
                        <td><?php echo e($booking['purpose']); ?></td>
                        <td>
                            <span class="status <?php echo e($booking['status']); ?>"><?php echo ucfirst(e($booking['status'])); ?></span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="empty-state">
        <p>You have not submitted any booking requests yet.</p>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
