<?php
require_once 'config.php';
require_once __DIR__ . '/includes/stream_file.php';

$userId = require_login();

$fileId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$fileId) {
    http_response_code(400);
    die('Invalid file.');
}

stream_owned_file($conn, $fileId, $userId);
