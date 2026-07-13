<?php
require_once __DIR__ . '/../config.php';

// Re-checks admin/ban status fresh from the DB on every request — never
// trusts a cached session flag, in case status changed mid-session.
$adminUser = require_admin($conn);
