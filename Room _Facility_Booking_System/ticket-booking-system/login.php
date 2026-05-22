<?php
$pageTitle = 'Login - Room Booking';
require_once 'config/db.php';
require_once 'includes/csrf.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!is_valid_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'A valid email address is required.';
        }

        if ($password === '') {
            $errors[] = 'Password is required.';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];

                $_SESSION['success'] = 'Welcome back, ' . $user['full_name'] . '.';

                if ($user['role'] === 'admin') {
                    header('Location: admin/dashboard.php');
                } else {
                    header('Location: rooms.php');
                }
                exit;
            }

            $errors[] = 'Invalid email or password.';
        }
    }
}

include 'includes/header.php';
?>

<section class="auth-layout">
    <div class="auth-panel">
        <h1>Login</h1>

        <?php if (!empty($errors)): ?>
            <div class="message error">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo e($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="form-card" novalidate>
            <?php echo csrf_field(); ?>

            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" value="<?php echo e($email); ?>" required>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>

            <button class="button primary full-width" type="submit">Login</button>
        </form>

        <p class="auth-switch">Need an account? <a href="register.php">Register</a></p>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
