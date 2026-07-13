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

    if ($username === '' || $password === '') {
        $error = 'Please enter your username and password.';
    } elseif (login_is_throttled($conn, $username)) {
        $error = 'Too many failed attempts. Please try again later.';
    } else {
        $stmt = $conn->prepare('SELECT id, username, password, is_banned FROM users WHERE username = ? LIMIT 1');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            if ((int) $user['is_banned'] === 1) {
                login_record_attempt($conn, $username, false);
                $error = 'This account has been disabled.';
            } else {
                login_record_attempt($conn, $username, true);
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                header('Location: index.php');
                exit;
            }
        } else {
            login_record_attempt($conn, $username, false);
            $error = 'Invalid username or password.';
        }
    }
}

$pageTitle = 'Login - Free Storage';
require __DIR__ . '/includes/header.partial.php';
?>
    <div class="container d-flex justify-content-center align-items-center min-vh-100">
        <div class="glass-card animate__animated animate__fadeInUp" style="max-width: 420px; width: 100%;">
            <h2 class="text-center mb-4">Welcome back</h2>
            <form method="POST">
                <?php echo csrf_field(); ?>
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" class="form-control glass-input" id="username" name="username" required autofocus>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control glass-input" id="password" name="password" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Login</button>
                <p class="text-center mt-3">
                    Don&rsquo;t have an account? <a href="signup.php" class="text-primary">Sign Up</a>
                </p>
            </form>
            <?php if ($error): ?>
                <div class="alert alert-danger mt-3 animate__animated animate__shakeX"><?php echo h($error); ?></div>
            <?php endif; ?>
        </div>
    </div>
    <?php if (($_GET['signup'] ?? '') === 'success'): ?>
    <script>
        window.addEventListener('DOMContentLoaded', () => {
            Swal.fire({ icon: 'success', title: 'Account created', text: 'Please log in.', timer: 2500, showConfirmButton: false });
        });
    </script>
    <?php endif; ?>
<?php
require __DIR__ . '/includes/footer.partial.php';
