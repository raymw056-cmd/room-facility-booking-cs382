<?php
$pageTitle = 'Admin Dashboard - Room Booking';
$basePath = '../';
require_once '../includes/admin_check.php';
require_once '../includes/csrf.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id'], $_POST['action'])) {
    if (!is_valid_csrf_token($_POST['csrf_token'] ?? '')) {
        $_SESSION['error'] = 'Invalid form submission. Please try again.';
        header('Location: dashboard.php');
        exit;
    }

    $bookingId = (int) $_POST['booking_id'];
    $action = $_POST['action'];

    if ($bookingId <= 0 || !in_array($action, ['approve', 'reject'], true)) {
        $_SESSION['error'] = 'Invalid booking action.';
        header('Location: dashboard.php');
        exit;
    }

    $bookingStmt = $pdo->prepare('SELECT * FROM bookings WHERE id = ?');
    $bookingStmt->execute([$bookingId]);
    $booking = $bookingStmt->fetch();

    if (!$booking) {
        $_SESSION['error'] = 'Booking request not found.';
        header('Location: dashboard.php');
        exit;
    }

    if ($action === 'approve') {
        $conflictStmt = $pdo->prepare(
            "SELECT id
             FROM bookings
             WHERE id <> ?
               AND room_id = ?
               AND booking_date = ?
               AND status = 'approved'
               AND start_time < ?
               AND end_time > ?
             LIMIT 1"
        );
        $conflictStmt->execute([
            $bookingId,
            $booking['room_id'],
            $booking['booking_date'],
            $booking['end_time'],
            $booking['start_time'],
        ]);

        if ($conflictStmt->fetch()) {
            $_SESSION['error'] = 'This request overlaps with an already approved booking.';
            header('Location: dashboard.php');
            exit;
        }

        $updateStmt = $pdo->prepare("UPDATE bookings SET status = 'approved' WHERE id = ?");
        $updateStmt->execute([$bookingId]);
        $_SESSION['success'] = 'Booking request approved.';
    } else {
        $updateStmt = $pdo->prepare("UPDATE bookings SET status = 'rejected' WHERE id = ?");
        $updateStmt->execute([$bookingId]);
        $_SESSION['success'] = 'Booking request rejected.';
    }

    header('Location: dashboard.php');
    exit;
}

$roomCount = (int) $pdo->query('SELECT COUNT(*) FROM rooms')->fetchColumn();
$pendingCount = (int) $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")->fetchColumn();
$approvedCount = (int) $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'approved'")->fetchColumn();
$userCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();

$pendingStmt = $pdo->query(
    "SELECT b.*, r.name AS room_name, u.full_name, u.email
     FROM bookings b
     JOIN rooms r ON b.room_id = r.id
     JOIN users u ON b.user_id = u.id
     WHERE b.status = 'pending'
     ORDER BY b.booking_date ASC, b.start_time ASC"
);
$pendingBookings = $pendingStmt->fetchAll();

$recentStmt = $pdo->query(
    "SELECT b.*, r.name AS room_name, u.full_name
     FROM bookings b
     JOIN rooms r ON b.room_id = r.id
     JOIN users u ON b.user_id = u.id
     ORDER BY b.created_at DESC
     LIMIT 8"
);
$recentBookings = $recentStmt->fetchAll();

include '../includes/header.php';
?>

<section class="page-header">
    <div>
        <p class="eyebrow">Admin</p>
        <h1>Dashboard</h1>
    </div>
    <div class="page-actions">
        <a class="button primary" href="manage_rooms.php?add=1#room-form-section">Add New Room</a>
        <a class="button secondary" href="manage_rooms.php#room-list-section">Manage Rooms</a>
    </div>
</section>

<section class="stats-grid" aria-label="Dashboard statistics">
    <div class="stat-card">
        <span>Rooms</span>
        <strong><?php echo $roomCount; ?></strong>
    </div>
    <div class="stat-card">
        <span>Pending</span>
        <strong><?php echo $pendingCount; ?></strong>
    </div>
    <div class="stat-card">
        <span>Approved</span>
        <strong><?php echo $approvedCount; ?></strong>
    </div>
    <div class="stat-card">
        <span>Users</span>
        <strong><?php echo $userCount; ?></strong>
    </div>
</section>

<section class="section">
    <div class="section-heading">
        <h2>Pending Requests</h2>
    </div>

    <?php if (count($pendingBookings) > 0): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Room</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Purpose</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pendingBookings as $booking): ?>
                        <tr>
                            <td>
                                <strong><?php echo e($booking['full_name']); ?></strong>
                                <span class="table-subtext"><?php echo e($booking['email']); ?></span>
                            </td>
                            <td><?php echo e($booking['room_name']); ?></td>
                            <td><?php echo format_date($booking['booking_date']); ?></td>
                            <td><?php echo format_time($booking['start_time']); ?> - <?php echo format_time($booking['end_time']); ?></td>
                            <td><?php echo e($booking['purpose']); ?></td>
                            <td>
                                <form method="POST" class="inline-actions">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="booking_id" value="<?php echo (int) $booking['id']; ?>">
                                    <button class="button tiny success-button" type="submit" name="action" value="approve">Approve</button>
                                    <button class="button tiny danger-button" type="submit" name="action" value="reject">Reject</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <p>No pending booking requests.</p>
        </div>
    <?php endif; ?>
</section>

<section class="section">
    <div class="section-heading">
        <h2>Recent Bookings</h2>
    </div>

    <?php if (count($recentBookings) > 0): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Room</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentBookings as $booking): ?>
                        <tr>
                            <td><?php echo e($booking['full_name']); ?></td>
                            <td><?php echo e($booking['room_name']); ?></td>
                            <td><?php echo format_date($booking['booking_date']); ?></td>
                            <td><?php echo format_time($booking['start_time']); ?> - <?php echo format_time($booking['end_time']); ?></td>
                            <td><span class="status <?php echo e($booking['status']); ?>"><?php echo ucfirst(e($booking['status'])); ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <p>No booking records yet.</p>
        </div>
    <?php endif; ?>
</section>

<?php include '../includes/footer.php'; ?>
