<?php
/** Loaded by every page: configuration, database, helpers, language, session. */
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('ROOT_ABOVE', dirname(ROOT));
require ROOT . '/config/config.php';

date_default_timezone_set(APP_TIMEZONE);
mb_internal_encoding('UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');

require ROOT . '/includes/db.php';
require ROOT . '/includes/functions.php';
require ROOT . '/includes/csrf.php';
require ROOT . '/includes/lang.php';
require ROOT . '/includes/html.php';
require ROOT . '/includes/upload.php';

set_exception_handler(static function (Throwable $e): void {
    error_log('[TCRIC] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    $detail = APP_DEBUG ? '<pre>' . htmlspecialchars((string) $e) . '</pre>' : '';
    $missing = array_keys(array_filter(['DB_NAME' => DB_NAME, 'DB_USER' => DB_USER], static fn($v) => $v === ''));
    $code = $e instanceof PDOException ? (int) ($e->errorInfo[1] ?? $e->getCode()) : 0;
    $hint = match (true) {
        !$e instanceof PDOException => 'Please try again in a few minutes.',
        !ENV_FOUND && DB_NAME === '' => 'The settings file .env is missing. It belongs next to the folder "public". Copy .env.example, name the copy .env and fill it in.',
        $missing !== [] => 'The .env file does not have ' . implode(' and ', $missing) . ' yet.',
        in_array($code, [1044, 1045, 1049, 1698], true) => 'The database did not accept the details in the .env file. Compare DB_NAME, DB_USER and DB_PASS with cPanel, MySQL Databases.',
        $code === 1146 => 'A table is missing in the database. New website: import database.sql. Website that is already online: import update.sql.',
        default => 'Please try again in a few minutes.',
    };
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width">'
       . '<title>Website unavailable</title><body style="font:18px/1.6 sans-serif;background:#050304;color:#fff;padding:15vh 24px;text-align:center">'
       . '<h1 style="font-size:28px">The website is not available right now</h1><p>' . $hint . '</p>' . $detail;
    exit;
});

if (FORCE_HTTPS && !is_https() && PHP_SAPI !== 'cli') {
    $host = parse_url(BASE_URL, PHP_URL_HOST) ?: preg_replace('/[^A-Za-z0-9.\-]/', '', strtok($_SERVER['HTTP_HOST'] ?? '', ':'));
    header('Location: https://' . $host . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
    exit;
}
