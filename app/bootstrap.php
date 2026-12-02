<?php
declare(strict_types=1);
date_default_timezone_set('UTC');
if (!is_dir(__DIR__ . '/../storage/sessions')) mkdir(__DIR__ . '/../storage/sessions', 0770, true);
if (is_dir(__DIR__ . '/../storage/sessions') && is_writable(__DIR__ . '/../storage/sessions')) session_save_path(__DIR__ . '/../storage/sessions');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])]);
    session_start();
}
require_once __DIR__ . '/Core.php';
require_once __DIR__ . '/Controllers.php';
require_once __DIR__ . '/SearchController.php';
require_once __DIR__ . '/SearchQuery.php';
require_once __DIR__ . '/Recurrence.php';
