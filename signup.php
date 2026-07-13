<?php
require_once 'config.php';

if (current_user_id() !== null) {
    header('Location: index.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!preg_match('/^[A-Za-z0-9_.-]{3,32}$/', $username)) {
        $error = 'Username must be 3-32 characters (letters, numbers, _ . -).';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } else {
        $stmt = $conn->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $exists = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($exists) {
            $error = 'That username is already taken.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('INSERT INTO users (username, password) VALUES (?, ?)');
            $stmt->bind_param('ss', $username, $hash);
            $stmt->execute();
            $stmt->close();

            header('Location: login.php?signup=success');
            exit;
        }
    }
}

$pageTitle = 'Sign Up - Free Storage';
require __DIR__ . '/includes/header.partial.php';
?>
    <div class="container d-flex justify-content-center align-items-center min-vh-100">
        <div class="glass-card animate__animated animate__fadeInUp" style="max-width: 420px; width: 100%;">
            <h2 class="text-center mb-4">Create your account</h2>
            <form method="POST">
                <?php echo csrf_field(); ?>
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" class="form-control glass-input" id="username" name="username" required autofocus>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control glass-input" id="password" name="password" minlength="8" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Sign Up</button>
                <p class="text-center mt-3">
                    Already have an account? <a href="login.php" class="text-primary">Login</a>
                </p>
            </form>
            <?php if ($error): ?>
                <div class="alert alert-danger mt-3 animate__animated animate__shakeX"><?php echo h($error); ?></div>
            <?php endif; ?>
        </div>
    </div>
<?php
require __DIR__ . '/includes/footer.partial.php';
