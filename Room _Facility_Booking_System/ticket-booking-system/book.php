<?php
$pageTitle = 'Book Room - Room Booking';
require_once 'includes/auth_check.php';
require_once 'includes/csrf.php';

if ($_SESSION['role'] === 'admin') {
    $_SESSION['error'] = 'Admins can view rooms, but cannot submit booking requests.';
    header('Location: rooms.php');
    exit;
}

function is_valid_booking_date($date)
{
    $parts = explode('-', $date);
    return count($parts) === 3 && checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]);
}

function is_valid_time_value($time)
{
    return preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $time);
}

$roomId = isset($_GET['room_id']) ? (int) $_GET['room_id'] : (int) ($_POST['room_id'] ?? 0);

if ($roomId <= 0) {
    $_SESSION['error'] = 'Please choose a room first.';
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

if (!$room['is_available']) {
    $_SESSION['error'] = 'This room is no longer available for booking.';
    header('Location: rooms.php');
    exit;
}

$errors = [];
$bookingDate = '';
$startTime = '';
$endTime = '';
$purpose = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bookingDate = trim($_POST['booking_date'] ?? '');
    $startTime = trim($_POST['start_time'] ?? '');
    $endTime = trim($_POST['end_time'] ?? '');
    $purpose = trim($_POST['purpose'] ?? '');
    $today = date('Y-m-d');

    if (!is_valid_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        if (!$room['is_available']) {
            $errors[] = 'This room is currently unavailable for booking.';
        }

        if (!is_valid_booking_date($bookingDate)) {
            $errors[] = 'Please choose a valid booking date.';
        } elseif ($bookingDate < $today) {
            $errors[] = 'Booking date cannot be in the past.';
        }

        if (!is_valid_time_value($startTime) || !is_valid_time_value($endTime)) {
            $errors[] = 'Please enter valid start and end times.';
        } elseif ($startTime >= $endTime) {
            $errors[] = 'End time must be later than start time.';
        }

        if (strlen($purpose) < 5) {
            $errors[] = 'Purpose must be at least 5 characters.';
        } elseif (strlen($purpose) > 255) {
            $errors[] = 'Purpose must be 255 characters or fewer.';
        }

        if (empty($errors)) {
            $startTimeForDb = $startTime . ':00';
            $endTimeForDb = $endTime . ':00';

            // Overlap rule: a conflict exists if an existing start is before the new end
            // and the existing end is after the new start.
            $conflictStmt = $pdo->prepare(
                "SELECT id
                 FROM bookings
                 WHERE room_id = ?
                   AND booking_date = ?
                   AND status IN ('pending', 'approved')
                   AND start_time < ?
                   AND end_time > ?
                 LIMIT 1"
            );
            $conflictStmt->execute([$roomId, $bookingDate, $endTimeForDb, $startTimeForDb]);

            if ($conflictStmt->fetch()) {
                $errors[] = 'This room already has a pending or approved booking that overlaps with your time.';
            }
        }

        if (empty($errors)) {
            $insertStmt = $pdo->prepare(
                'INSERT INTO bookings (user_id, room_id, booking_date, start_time, end_time, purpose, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $insertStmt->execute([
                $_SESSION['user_id'],
                $roomId,
                $bookingDate,
                $startTimeForDb,
                $endTimeForDb,
                $purpose,
                'pending',
            ]);

            $_SESSION['success'] = 'Booking request submitted. Please wait for admin approval.';
            header('Location: my_bookings.php');
            exit;
        }
    }
}

$scheduleStmt = $pdo->prepare(
    "SELECT booking_date, start_time, end_time, status
     FROM bookings
     WHERE room_id = ?
       AND booking_date >= CURDATE()
       AND status IN ('pending', 'approved')
     ORDER BY booking_date ASC, start_time ASC
     LIMIT 8"
);
$scheduleStmt->execute([$roomId]);
$upcomingBookings = $scheduleStmt->fetchAll();

include 'includes/header.php';
?>

<section class="booking-layout">
    <div>
        <div class="page-header compact">
            <div>
                <p class="eyebrow">Booking Request</p>
                <h1><?php echo e($room['name']); ?></h1>
                <p class="muted"><?php echo e($room['location']); ?> &middot; <?php echo (int) $room['capacity']; ?> seats</p>
            </div>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="message error">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo e($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="form-card booking-form" novalidate>
            <?php echo csrf_field(); ?>
            <div class="message error js-form-errors" role="alert" hidden></div>
            <input type="hidden" name="room_id" value="<?php echo (int) $room['id']; ?>">

            <label for="booking_date">Booking Date</label>
            <input type="date" id="booking_date" name="booking_date" min="<?php echo date('Y-m-d'); ?>" value="<?php echo e($bookingDate); ?>" required>

            <div class="form-row">
                <div>
                    <label for="start_time">Start Time</label>
                    <input type="time" id="start_time" name="start_time" value="<?php echo e($startTime); ?>" required>
                </div>
                <div>
                    <label for="end_time">End Time</label>
                    <input type="time" id="end_time" name="end_time" value="<?php echo e($endTime); ?>" required>
                </div>
            </div>

            <div
                id="availability_status"
                class="availability-status"
                data-check-url="ajax/check_availability.php"
                aria-live="polite"
                hidden
            ></div>

            <label for="purpose">Purpose</label>
            <textarea id="purpose" name="purpose" rows="4" maxlength="255" required><?php echo e($purpose); ?></textarea>

            <button class="button primary full-width" type="submit">Submit Request</button>
        </form>
    </div>

    <aside class="schedule-panel">
        <h2>Current Schedule</h2>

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
            <p class="muted">No pending or approved bookings for this room.</p>
        <?php endif; ?>
    </aside>
</section>

<?php include 'includes/footer.php'; ?>
