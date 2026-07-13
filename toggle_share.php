<?php
require_once __DIR__ . '/config.php';

header('Content-Type: application/json');

$userId = current_user_id();
if ($userId === null) {
    json_response(['error' => 'Not authenticated.'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Method not allowed.'], 405);
}

$token = $_POST['csrf_token'] ?? null;
if (!csrf_verify($token)) {
    json_response(['error' => 'Invalid security token.'], 403);
}

$fileId = filter_input(INPUT_POST, 'file_id', FILTER_VALIDATE_INT);
if (!$fileId) {
    json_response(['error' => 'Invalid file.'], 422);
}

$stmt = $conn->prepare('SELECT id, is_public, share_token FROM files WHERE id = ? AND user_id = ? LIMIT 1');
$stmt->bind_param('ii', $fileId, $userId);
$stmt->execute();
$file = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$file) {
    json_response(['error' => 'File not found.'], 404);
}

$makePublic = (int) $file['is_public'] === 0;

if ($makePublic) {
    $token = $file['share_token'] ?: bin2hex(random_bytes(32));
    $stmt = $conn->prepare('UPDATE files SET is_public = 1, share_token = ? WHERE id = ?');
    $stmt->bind_param('si', $token, $fileId);
    $stmt->execute();
    $stmt->close();

    $appBaseUrl = rtrim((string) env('APP_BASE_URL', ''), '/');
    json_response(['is_public' => true, 'share_url' => $appBaseUrl . '/share.php?t=' . $token]);
} else {
    $stmt = $conn->prepare('UPDATE files SET is_public = 0 WHERE id = ?');
    $stmt->bind_param('i', $fileId);
    $stmt->execute();
    $stmt->close();

    json_response(['is_public' => false]);
}
