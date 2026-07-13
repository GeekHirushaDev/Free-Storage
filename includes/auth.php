<?php

if (!function_exists('current_user_id')) {
    function current_user_id(): ?int
    {
        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }
}

if (!function_exists('require_login')) {
    function require_login(): int
    {
        $userId = current_user_id();
        if ($userId === null) {
            header('Location: login.php');
            exit;
        }
        return $userId;
    }
}

if (!function_exists('current_user')) {
    function current_user(mysqli $conn): ?array
    {
        $userId = current_user_id();
        if ($userId === null) {
            return null;
        }
        $stmt = $conn->prepare('SELECT id, username, is_admin, is_banned FROM users WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }
}

if (!function_exists('is_admin')) {
    function is_admin(mysqli $conn): bool
    {
        $user = current_user($conn);
        return $user !== null && (int) $user['is_admin'] === 1;
    }
}

if (!function_exists('require_admin')) {
    function require_admin(mysqli $conn): array
    {
        require_login();
        $user = current_user($conn);
        if ($user === null || (int) $user['is_admin'] !== 1 || (int) $user['is_banned'] === 1) {
            http_response_code(403);
            die('Forbidden.');
        }
        return $user;
    }
}

// --- Login throttling ---

const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_WINDOW_MINUTES = 15;

if (!function_exists('login_identifier')) {
    function login_identifier(string $username): string
    {
        // Combine username + IP so one bad actor can't lock out a legitimate user,
        // while still throttling both dimensions.
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        return strtolower($username) . '|' . $ip;
    }
}

if (!function_exists('login_is_throttled')) {
    function login_is_throttled(mysqli $conn, string $username): bool
    {
        $identifier = login_identifier($username);
        $stmt = $conn->prepare(
            'SELECT COUNT(*) AS attempts FROM login_attempts
             WHERE identifier = ? AND success = 0 AND attempted_at > (NOW() - INTERVAL ? MINUTE)'
        );
        $minutes = LOGIN_WINDOW_MINUTES;
        $stmt->bind_param('si', $identifier, $minutes);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return ((int) $row['attempts']) >= LOGIN_MAX_ATTEMPTS;
    }
}

if (!function_exists('login_record_attempt')) {
    function login_record_attempt(mysqli $conn, string $username, bool $success): void
    {
        $identifier = login_identifier($username);
        $successInt = $success ? 1 : 0;
        $stmt = $conn->prepare('INSERT INTO login_attempts (identifier, success) VALUES (?, ?)');
        $stmt->bind_param('si', $identifier, $successInt);
        $stmt->execute();
        $stmt->close();
    }
}
