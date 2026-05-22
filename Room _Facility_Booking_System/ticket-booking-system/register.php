<?php
$pageTitle = 'Register - Room Booking';
require_once 'config/db.php';
require_once 'includes/csrf.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$errors = [];
$fullName = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!is_valid_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        if ($fullName === '') {
            $errors[] = 'Full name is required.';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'A valid email address is required.';
        }

        if (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters.';
        }

        if ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->execute([$email]);

            if ($stmt->fetch()) {
                $errors[] = 'That email is already registered.';
            }
        }

        if (empty($errors)) {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare(
                'INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$fullName, $email, $hashedPassword, 'user']);

            $_SESSION['success'] = 'Registration successful. You can now login.';
            header('Location: login.php');
            exit;
        }
    }
}

include 'includes/header.php';
?>

<section class="auth-layout">
    <div class="auth-panel">
        <h1>Create Account</h1>

        <?php if (!empty($errors)): ?>
            <div class="message error">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo e($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="form-card register-form" novalidate>
            <?php echo csrf_field(); ?>
            <div class="message error js-form-errors" role="alert" hidden></div>

            <label for="full_name">Full Name</label>
            <input type="text" id="full_name" name="full_name" value="<?php echo e($fullName); ?>" required>

            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" value="<?php echo e($email); ?>" required>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" minlength="6" required>
            <small class="form-help">Password must be at least 6 characters.</small>

            <label for="confirm_password">Confirm Password</label>
            <input type="password" id="confirm_password" name="confirm_password" minlength="6" required>

            <button class="button primary full-width" type="submit">Register</button>
        </form>

        <p class="auth-switch">Already have an account? <a href="login.php">Login</a></p>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
