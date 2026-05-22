<?php
$pageTitle = 'Rooms - Room Booking';
require_once 'config/db.php';
require_once 'classes/Room.php';

$isAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$canBook = !isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') === 'user';

$roomRepository = new Room($pdo);
$rooms = $roomRepository->getAll(true);

include 'includes/header.php';
?>

<section class="page-header">
    <div>
        <p class="eyebrow">Facilities</p>
        <h1>Rooms and Facilities</h1>
    </div>
</section>

<?php if (count($rooms) > 0): ?>
    <section class="room-search" aria-label="Search rooms">
        <label for="room_search">Search Rooms</label>
        <input type="search" id="room_search" name="room_search" placeholder="Search by name, location, or description">
    </section>

    <div class="room-grid">
        <?php foreach ($rooms as $room): ?>
            <article
                class="room-card"
                data-search="<?php echo e(strtolower($room['name'] . ' ' . $room['location'] . ' ' . $room['description'])); ?>"
            >
                <div class="room-card-body">
                    <div class="card-topline">
                        <?php if ($room['is_available']): ?>
                            <span class="status available">Available</span>
                        <?php else: ?>
                            <span class="status unavailable">Unavailable</span>
                        <?php endif; ?>
                        <span><?php echo (int) $room['capacity']; ?> seats</span>
                    </div>

                    <h2><?php echo e($room['name']); ?></h2>
                    <p class="muted"><?php echo e($room['location']); ?></p>
                    <p><?php echo e($room['description']); ?></p>
                </div>

                <div class="card-actions">
                    <a class="button small secondary" href="room.php?id=<?php echo (int) $room['id']; ?>">Details</a>
                    <?php if ($room['is_available'] && $canBook): ?>
                        <a class="button small primary" href="book.php?room_id=<?php echo (int) $room['id']; ?>">Book</a>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <div class="empty-state js-no-room-results" hidden>
        <p>No rooms match your search.</p>
    </div>
<?php else: ?>
    <div class="empty-state">
        <p>No rooms have been added yet.</p>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
