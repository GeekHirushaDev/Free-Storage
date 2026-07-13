<?php
require_once 'config.php';
require_once __DIR__ . '/includes/stream_file.php';

// Public, no-login route. Authorization is the token itself.
$token = $_GET['t'] ?? '';
if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
    http_response_code(404);
    die('File not found.');
}

stream_public_file($conn, $token);
