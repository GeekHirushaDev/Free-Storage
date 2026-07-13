<?php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../includes/env.php';

use danog\MadelineProto\API;
use danog\MadelineProto\Settings;
use danog\MadelineProto\Settings\AppInfo;

/**
 * Returns a singleton, logged-in MadelineProto API instance backed by the
 * session file persisted at MADELINE_SESSION_PATH. The session must already
 * be authenticated via `php madeline/login-cli.php` (run once, manually,
 * over SSH) before this is ever called from a web request.
 */
function madeline_api(): API
{
    static $api = null;

    if ($api === null) {
        $sessionPath = env('MADELINE_SESSION_PATH', __DIR__ . '/../session/madeline.session');
        if (!str_starts_with($sessionPath, '/') && !preg_match('/^[A-Za-z]:\\\\/', $sessionPath)) {
            $sessionPath = __DIR__ . '/../' . $sessionPath;
        }

        $settings = new Settings;
        $appInfo = new AppInfo;
        $appInfo->setApiId((int) env('TG_API_ID'));
        $appInfo->setApiHash(env('TG_API_HASH'));
        $settings->setAppInfo($appInfo);

        $api = new API($sessionPath, $settings);
    }

    return $api;
}

/**
 * The configured storage group/peer, e.g. -1002687052983.
 */
function madeline_peer()
{
    return env('TG_GROUP_ID');
}
