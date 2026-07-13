<?php

require_once __DIR__ . '/../madeline/bootstrap.php';

/**
 * Thin wrapper around MadelineProto so the rest of the app never talks to
 * Telegram directly and never sees/leaks a telegram.org URL. All file bytes
 * flow through this app's own PHP process.
 *
 * NOTE: exact MadelineProto method signatures can shift between minor
 * versions — verify against the installed `danog/madelineproto` version's
 * docs (docs.madelineproto.xyz) during the smoke-test step and adjust the
 * calls in this file if needed. The public methods below (upload,
 * uploadFromUrl, streamToBrowser, delete) are the stable contract the rest
 * of the app depends on.
 */
class TelegramStorage
{
    private static function api(): \danog\MadelineProto\API
    {
        return madeline_api();
    }

    /**
     * Uploads a local file (already on disk, e.g. $_FILES[...]['tmp_name'])
     * to the configured storage group/peer.
     *
     * @return array{message_id:int, peer:mixed}
     */
    public static function upload(string $localPath, string $displayName, string $mimeType, string $caption = ''): array
    {
        $api = self::api();
        $peer = madeline_peer();

        $media = $api->messages->sendMedia(
            peer: $peer,
            message: $caption,
            media: [
                '_' => 'inputMediaUploadedDocument',
                'file' => $api->uploadMedia($localPath, 'application/octet-stream', $displayName, $mimeType),
                'mime_type' => $mimeType,
                'attributes' => [
                    ['_' => 'documentAttributeFilename', 'file_name' => $displayName],
                ],
            ],
        );

        $messageId = self::extractMessageId($media);

        return ['message_id' => $messageId, 'peer' => $peer];
    }

    /**
     * Streams a remote URL to a local temp file (never buffering the whole
     * thing in PHP memory), enforcing $maxBytes live during the copy, then
     * uploads the resulting temp file. The temp file is always removed.
     *
     * @throws RuntimeException if the remote file exceeds $maxBytes or the fetch fails.
     */
    public static function uploadFromUrl(string $url, string $displayName, string $mimeType, int $maxBytes, string $caption = ''): array
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'remote_up_');
        $in = @fopen($url, 'rb');
        if ($in === false) {
            @unlink($tmpPath);
            throw new RuntimeException('Unable to fetch remote URL.');
        }

        $out = fopen($tmpPath, 'wb');
        $total = 0;
        $chunkSize = 1024 * 1024; // 1MB

        try {
            while (!feof($in)) {
                $chunk = fread($in, $chunkSize);
                if ($chunk === false) {
                    break;
                }
                $total += strlen($chunk);
                if ($total > $maxBytes) {
                    throw new RuntimeException('Remote file exceeds the maximum allowed size.');
                }
                fwrite($out, $chunk);
            }
        } finally {
            fclose($in);
            fclose($out);
        }

        try {
            $result = self::upload($tmpPath, $displayName, $mimeType, $caption);
            $result['bytes'] = $total;
            return $result;
        } finally {
            @unlink($tmpPath);
        }
    }

    /**
     * Streams the file identified by $messageId directly to the browser,
     * with full HTTP Range/206 support handled by MadelineProto, so
     * video-seeking behaves the same as the previous Telegram-Bot-API-based
     * implementation. Never exposes a telegram.org URL to the client.
     */
    public static function streamToBrowser(int $messageId): void
    {
        $api = self::api();
        $peer = madeline_peer();

        $messages = $api->messages->getMessages(id: [['_' => 'inputMessageID', 'id' => $messageId]]);
        $message = $messages['messages'][0] ?? null;
        if ($message === null || ($message['_'] ?? '') === 'messageEmpty' || empty($message['media'])) {
            http_response_code(404);
            die('File not found.');
        }

        $api->downloadToBrowser($message);
        exit;
    }

    public static function delete(int $messageId): bool
    {
        try {
            self::api()->messages->deleteMessages(revoke: true, id: [$messageId]);
            return true;
        } catch (\Throwable $e) {
            error_log('[TelegramStorage::delete] ' . $e->getMessage());
            return false;
        }
    }

    private static function extractMessageId($sendResult): int
    {
        // sendMedia's return shape varies by MadelineProto version; try the
        // common paths and fall back to scanning for an 'id' key.
        if (isset($sendResult['id'])) {
            return (int) $sendResult['id'];
        }
        if (isset($sendResult['updates']) && is_array($sendResult['updates'])) {
            foreach ($sendResult['updates'] as $update) {
                if (isset($update['message']['id'])) {
                    return (int) $update['message']['id'];
                }
            }
        }
        throw new RuntimeException('Could not determine Telegram message id after upload.');
    }
}
