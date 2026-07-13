<?php
require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => env('SESSION_COOKIE_SECURE', '1') === '1',
    ]);
    session_start();
}

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/auth.php';

define('MAX_UPLOAD_BYTES', (int) env('MAX_UPLOAD_BYTES', 1825361100));
