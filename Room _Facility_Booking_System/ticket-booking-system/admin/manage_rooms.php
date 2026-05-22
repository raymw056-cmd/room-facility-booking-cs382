<?php
$pageTitle = 'Manage Rooms - Room Booking';
$basePath = '../';
require_once '../includes/admin_check.php';
require_once '../includes/csrf.php';

$errors = [];
$editRoom = null;
$submittedRoom = null;
$submittedFormName = '';

function validate_room_data($name, $location, $capacity, $description)
{
    $errors = [];

    if ($name === '') {
        $errors[] = 'Room name is required.';
    }

    if ($location === '') {
        $errors[] = 'Location is required.';
    }

    if ($capacity < 1) {
        $errors[] = 'Capacity must be at least 1.';
    }

    if ($description === '') {
        $errors[] = 'Description is required.';
    }

    return $errors;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_valid_csrf_token($_POST['csrf_token'] ?? '')) {
        $_SESSION['error'] = 'Invalid form submission. Please try again.';
        header('Location: manage_rooms.php');
        exit;
    }

    $formName = $_POST['form_name'] ?? '';
    $submittedFormName = $formName;

    if ($formName === 'add_room' || $formName === 'update_room') {
        $name = trim($_POST['name'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $capacity = (int) ($_POST['capacity'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $isAvailable = isset($_POST['is_available']) ? 1 : 0;
        $submittedRoom = [
            'id' => (int) ($_POST['room_id'] ?? 0),
            'name' => $name,
            'location' => $location,
            'capacity' => $capacity,
            'description' => $description,
            'is_available' => $isAvailable,
        ];

        $errors = validate_room_data($name, $location, $capacity, $description);

        if (empty($errors)) {
            if ($formName === 'add_room') {
                $stmt = $pdo->prepare(
                    'INSERT INTO rooms (name, location, capacity, description, is_available)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([$name, $location, $capacity, $description, $isAvailable]);
                $_SESSION['success'] = 'Room added successfully.';
            } else {
                $roomId = (int) ($_POST['room_id'] ?? 0);

                if ($roomId <= 0) {
                    $_SESSION['error'] = 'Invalid room selected.';
                    header('Location: manage_rooms.php');
                    exit;
                }

                $stmt = $pdo->prepare(
                    'UPDATE rooms
                     SET name = ?, location = ?, capacity = ?, description = ?, is_available = ?
                     WHERE id = ?'
                );
                $stmt->execute([$name, $location, $capacity, $description, $isAvailable, $roomId]);
                $_SESSION['success'] = 'Room updated successfully.';
            }

            header('Location: manage_rooms.php');
            exit;
        }

        if ($formName === 'update_room') {
            $editRoom = $submittedRoom;
        }
    }

    if ($formName === 'delete_room') {
        $roomId = (int) ($_POST['room_id'] ?? 0);

        if ($roomId <= 0) {
            $_SESSION['error'] = 'Invalid room selected.';
            header('Location: manage_rooms.php');
            exit;
        }

        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE room_id = ?');
        $countStmt->execute([$roomId]);
        $bookingCount = (int) $countStmt->fetchColumn();

        if ($bookingCount > 0) {
            $_SESSION['error'] = 'This room has booking records and cannot be deleted.';
        } else {
            $deleteStmt = $pdo->prepare('DELETE FROM rooms WHERE id = ?');
            $deleteStmt->execute([$roomId]);
            $_SESSION['success'] = 'Room deleted successfully.';
        }

        header('Location: manage_rooms.php');
        exit;
    }

}

if (!$editRoom && isset($_GET['edit'])) {
    $roomId = (int) $_GET['edit'];
    $stmt = $pdo->prepare('SELECT * FROM rooms WHERE id = ?');
    $stmt->execute([$roomId]);
    $editRoom = $stmt->fetch();

    if (!$editRoom) {
        $_SESSION['error'] = 'Room not found.';
        header('Location: manage_rooms.php');
        exit;
    }
}

$roomsStmt = $pdo->query(
    'SELECT r.*,
        (SELECT COUNT(*) FROM bookings b WHERE b.room_id = r.id) AS booking_count
     FROM rooms r
     ORDER BY r.name ASC'
);
$rooms = $roomsStmt->fetchAll();
$isAddView = isset($_GET['add']) || (!empty($errors) && $submittedFormName === 'add_room');
$isEditView = (bool) $editRoom;
$showRoomForm = $isAddView || $isEditView;
$showRoomList = !$showRoomForm;
$pageHeading = $isEditView ? 'Edit Room' : ($isAddView ? 'Add Room' : 'Manage Rooms');
$roomFormData = $editRoom ?: ($submittedRoom ?: [
    'name' => '',
    'location' => '',
    'capacity' => '',
    'description' => '',
    'is_available' => 1,
]);

include '../includes/header.php';
?>

<section class="page-header">
    <div>
        <p class="eyebrow">Admin</p>
        <h1><?php echo e($pageHeading); ?></h1>
    </div>
    <div class="page-actions">
        <button type="button" class="button secondary" onclick="history.back()">Back</button>
    </div>
</section>

<?php if (!empty($errors)): ?>
    <div class="message error">
        <?php foreach ($errors as $error): ?>
            <p><?php echo e($error); ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($showRoomForm): ?>
<section id="room-form-section" class="admin-form-layout">
    <form method="POST" class="form-card room-form" novalidate>
        <h2><?php echo $editRoom ? 'Edit Room' : 'Add Room'; ?></h2>
        <?php echo csrf_field(); ?>
        <div class="message error js-form-errors" role="alert" hidden></div>
        <input type="hidden" name="form_name" value="<?php echo $editRoom ? 'update_room' : 'add_room'; ?>">

        <?php if ($editRoom): ?>
            <input type="hidden" name="room_id" value="<?php echo (int) $editRoom['id']; ?>">
        <?php endif; ?>

        <label for="name">Room Name</label>
        <input type="text" id="name" name="name" value="<?php echo e($roomFormData['name']); ?>" required>

        <label for="location">Location</label>
        <input type="text" id="location" name="location" value="<?php echo e($roomFormData['location']); ?>" required>

        <label for="capacity">Capacity</label>
        <input type="number" id="capacity" name="capacity" min="1" value="<?php echo e($roomFormData['capacity']); ?>" required>

        <label for="description">Description</label>
        <textarea id="description" name="description" rows="4" required><?php echo e($roomFormData['description']); ?></textarea>

        <label class="checkbox-label">
            <input type="checkbox" name="is_available" <?php echo $roomFormData['is_available'] ? 'checked' : ''; ?>>
            Available for booking
        </label>

        <div class="form-actions">
            <button class="button primary" type="submit"><?php echo $editRoom ? 'Update Room' : 'Add Room'; ?></button>
        </div>
    </form>
</section>
<?php endif; ?>

<?php if ($showRoomList): ?>
<section id="room-list-section" class="section admin-room-list">
    <div class="section-heading">
        <h2>Room List</h2>
    </div>

    <?php if (count($rooms) > 0): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Location</th>
                        <th>Capacity</th>
                        <th>Status</th>
                        <th>Bookings</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rooms as $room): ?>
                        <tr>
                            <td><?php echo e($room['name']); ?></td>
                            <td><?php echo e($room['location']); ?></td>
                            <td><?php echo (int) $room['capacity']; ?></td>
                            <td>
                                <?php if ($room['is_available']): ?>
                                    <span class="status available">Available</span>
                                <?php else: ?>
                                    <span class="status unavailable">Unavailable</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo (int) $room['booking_count']; ?></td>
                            <td>
                                <div class="inline-actions">
                                    <a class="button tiny secondary" href="manage_rooms.php?edit=<?php echo (int) $room['id']; ?>#room-form-section">Edit</a>

                                    <?php if ((int) $room['booking_count'] === 0): ?>
                                        <form method="POST" class="room-action-form js-delete-room-form">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="form_name" value="delete_room">
                                            <input type="hidden" name="room_id" value="<?php echo (int) $room['id']; ?>">
                                            <button class="button tiny danger-button js-show-delete-confirm" type="button">Delete</button>
                                        </form>
                                    <?php else: ?>
                                        <button class="button tiny danger-button" type="button" disabled title="Cannot delete room with bookings">Delete</button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <p>No rooms have been added yet.</p>
        </div>
    <?php endif; ?>

    <div id="delete-room-modal" class="delete-modal-overlay">
        <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="delete-room-modal-title">
            <h2 id="delete-room-modal-title">Confirm Delete</h2>
            <p>Are you sure you want to delete this room?</p>
            <div class="modal-actions">
                <button class="button tiny danger-button js-confirm-delete-room" type="button">Confirm Delete</button>
                <button class="button tiny secondary js-cancel-delete-room" type="button">Cancel</button>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
