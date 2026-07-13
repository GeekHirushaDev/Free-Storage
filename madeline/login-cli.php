<?php
// One-time interactive login. Run manually over SSH:
//   php madeline/login-cli.php
//
// This will prompt for the phone number, the login code sent to that
// Telegram account, and (if enabled) the 2FA password. On success it writes
// a persisted session to MADELINE_SESSION_PATH (default: session/madeline.session).
//
// Do NOT run this from a web request. Do NOT commit the resulting session
// files (they are git-ignored). If the session is ever compromised, revoke
// it from Telegram's app settings ("Active Sessions") immediately.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    die('This script must be run from the command line, not the web.');
}

require_once __DIR__ . '/bootstrap.php';

$api = madeline_api();
$api->start();

$self = $api->getSelf();
echo "Logged in as: " . ($self['username'] ?? $self['first_name'] ?? 'unknown') . PHP_EOL;

$peer = madeline_peer();
if ($peer) {
    try {
        $info = $api->getInfo($peer);
        echo 'Storage group resolved OK: ' . ($info['Chat']['title'] ?? $peer) . PHP_EOL;
    } catch (\Throwable $e) {
        echo 'Warning: could not resolve TG_GROUP_ID (' . $peer . '): ' . $e->getMessage() . PHP_EOL;
        echo 'Make sure this account is a member of the storage group and TG_GROUP_ID is correct.' . PHP_EOL;
    }
} else {
    echo 'Warning: TG_GROUP_ID is not set in .env yet.' . PHP_EOL;
}

echo 'Session saved. You can now use the web app.' . PHP_EOL;
