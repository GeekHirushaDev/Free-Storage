<?php

require_once __DIR__ . '/TelegramStorage.php';

/**
 * Streams a file the given user owns (private, authenticated download).
 * Looks up strictly by numeric file id + owner, never by raw filename
 * (filenames aren't unique and shouldn't be trusted as a lookup key).
 */
function stream_owned_file(mysqli $conn, int $fileId, int $userId): void
{
    $stmt = $conn->prepare('SELECT telegram_message_id FROM files WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->bind_param('ii', $fileId, $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    stream_by_message_row($row);
}

/**
 * Streams a file via its public share token. No session/ownership check —
 * the token itself is the sole credential. Only usable while is_public=1.
 */
function stream_public_file(mysqli $conn, string $token): void
{
    $stmt = $conn->prepare('SELECT telegram_message_id FROM files WHERE share_token = ? AND is_public = 1 LIMIT 1');
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    stream_by_message_row($row);
}

function stream_by_message_row(?array $row): void
{
    if ($row === null || empty($row['telegram_message_id'])) {
        http_response_code(404);
        die('File not found or you don\'t have access.');
    }

    try {
        TelegramStorage::streamToBrowser((int) $row['telegram_message_id']);
    } catch (\Throwable $e) {
        error_log('[stream_by_message_row] ' . $e->getMessage());
        http_response_code(500);
        die('Unable to stream this file right now.');
    }
}
