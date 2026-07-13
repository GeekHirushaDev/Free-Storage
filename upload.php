<?php
require_once 'config.php';
require_once __DIR__ . '/includes/TelegramStorage.php';

$userId = require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die('Method not allowed');
}

csrf_require();

set_time_limit(0);

$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
if ($title === '' || $description === '') {
    http_response_code(422);
    die('Title and description are required.');
}

function detect_file_type(string $mimeType): ?string
{
    if (str_starts_with($mimeType, 'video/')) return 'video';
    if (str_starts_with($mimeType, 'image/')) return 'photo';
    if ($mimeType === 'application/pdf') return 'pdf';
    return null;
}

$fileName = '';
$fileType = '';
$fileSize = 0;
$mimeType = '';

try {
    if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $tmpPath = $_FILES['file']['tmp_name'];
        $fileName = basename($_FILES['file']['name']);
        $fileSize = filesize($tmpPath);

        if ($fileSize > MAX_UPLOAD_BYTES) {
            http_response_code(413);
            die('File exceeds the maximum allowed size.');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $tmpPath) ?: 'application/octet-stream';
        finfo_close($finfo);

        $fileType = detect_file_type($mimeType);
        if ($fileType === null) {
            http_response_code(415);
            die('Unsupported file type.');
        }

        $caption = $title . "\n" . $description;
        $result = TelegramStorage::upload($tmpPath, $fileName, $mimeType, $caption);
    } elseif (!empty($_POST['remote_url'])) {
        $remoteUrl = filter_var($_POST['remote_url'], FILTER_VALIDATE_URL);
        if (!$remoteUrl || !preg_match('#^https?://#i', $remoteUrl)) {
            http_response_code(422);
            die('Invalid URL.');
        }

        $fileName = basename(parse_url($remoteUrl, PHP_URL_PATH) ?: 'remote-file');
        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        $mimeGuess = 'application/octet-stream';
        if (in_array($extension, ['mp4', 'mkv', 'webm', 'mov'], true)) $mimeGuess = 'video/mp4';
        elseif (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) $mimeGuess = 'image/jpeg';
        elseif ($extension === 'pdf') $mimeGuess = 'application/pdf';

        $fileType = detect_file_type($mimeGuess);
        if ($fileType === null) {
            http_response_code(415);
            die('Unsupported remote file type.');
        }

        $caption = $title . "\n" . $description;
        $result = TelegramStorage::uploadFromUrl($remoteUrl, $fileName, $mimeGuess, MAX_UPLOAD_BYTES, $caption);
        $fileSize = (int) ($result['bytes'] ?? 0);
        $mimeType = $mimeGuess;
    } else {
        http_response_code(422);
        die('No file or URL provided.');
    }

    $stmt = $conn->prepare(
        'INSERT INTO files (user_id, title, description, filename, telegram_message_id, telegram_peer, file_type, file_size)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $peerStr = (string) $result['peer'];
    $messageId = (int) $result['message_id'];
    $stmt->bind_param(
        'isssissi',
        $userId,
        $title,
        $description,
        $fileName,
        $messageId,
        $peerStr,
        $fileType,
        $fileSize
    );
    $stmt->execute();
    $stmt->close();

    echo 'success';
} catch (\Throwable $e) {
    http_response_code(500);
    echo fail_generic('upload', $e);
}
