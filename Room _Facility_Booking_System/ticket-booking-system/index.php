<?php
$pageTitle = 'Home - Room / Facility Booking System';
require_once 'config/db.php';

$isAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$canBook = !isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') === 'user';

$stmt = $pdo->query('SELECT * FROM rooms WHERE is_available = 1 ORDER BY id DESC LIMIT 3');
$featuredRooms = $stmt->fetchAll();

include 'includes/header.php';
?>

<section class="hero">
    <div class="hero-content">
        <p class="eyebrow">College Facility Reservations</p>
        <h1>Room / Facility Booking System</h1>
        <p class="hero-text">Reserve meeting rooms, labs, and halls with simple approval tracking.</p>
        <div class="hero-actions">
            <a class="button primary" href="rooms.php">View Rooms</a>
            <?php if (!isset($_SESSION['user_id'])): ?>
                <a class="button secondary" href="register.php">Create Account</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="section-heading">
        <h2>Available Facilities</h2>
        <a href="rooms.php">See all</a>
    </div>

    <?php if (count($featuredRooms) > 0): ?>
        <div class="room-grid">
            <?php foreach ($featuredRooms as $room): ?>
                <article class="room-card">
                    <div class="room-card-body">
                        <div class="card-topline">
                            <span class="status available">Available</span>
                            <span><?php echo (int) $room['capacity']; ?> seats</span>
                        </div>
                        <h3><?php echo e($room['name']); ?></h3>
                        <p class="muted"><?php echo e($room['location']); ?></p>
                        <p><?php echo e($room['description']); ?></p>
                    </div>
                    <div class="card-actions">
                        <a class="button small secondary" href="room.php?id=<?php echo (int) $room['id']; ?>">Details</a>
                    <?php if ($canBook): ?>
                        <a class="button small primary" href="book.php?room_id=<?php echo (int) $room['id']; ?>">Book</a>
                    <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <p>No available rooms have been added yet.</p>
        </div>
    <?php endif; ?>
</section>

<?php include 'includes/footer.php'; ?>
