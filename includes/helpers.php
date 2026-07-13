<?php

if (!function_exists('h')) {
    function h(?string $value): string
    {
        return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('format_bytes')) {
    function format_bytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = $bytes > 0 ? floor(log($bytes, 1024)) : 0;
        $pow = min($pow, count($units) - 1);
        $bytes /= (1024 ** $pow);
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}

/**
 * Logs the real error server-side and returns a generic, non-leaking message
 * safe to show to the client (never echoes vendor/Telegram error text).
 */
if (!function_exists('fail_generic')) {
    function fail_generic(string $context, ?Throwable $e = null): string
    {
        error_log('[' . $context . '] ' . ($e ? $e->getMessage() : 'error'));
        return 'Something went wrong. Please try again.';
    }
}

if (!function_exists('json_response')) {
    function json_response(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}
