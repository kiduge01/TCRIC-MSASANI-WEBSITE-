<?php
/**
 * Settings of this server. Do not write them here: they come from the file ".env",
 * which sits one level above the "public" folder and never goes to GitHub. See .env.example.
 */
declare(strict_types=1);

$env = [];
foreach (@file(ROOT_ABOVE . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
    if (preg_match('/^\s*([A-Z_]+)\s*=\s*(.*?)\s*$/', $line, $m)) { // lines that start with # are notes
        $env[$m[1]] = preg_match('/^(["\'])(.*)\1$/', $m[2], $q) ? $q[2] : $m[2];
    }
}
// An .env file from another website often uses these names for the same settings.
foreach (['DB_HOST' => ['DB_SERVER'], 'DB_NAME' => ['DB_DATABASE'], 'DB_USER' => ['DB_USERNAME'], 'DB_PASS' => ['DB_PASSWORD'], 'BASE_URL' => ['SITE_URL', 'APP_URL'], 'MAIL_FROM' => ['MAIL_FROM_ADDRESS']] as $k => $others) {
    foreach ($others as $o) {
        if (($env[$k] ?? '') === '' && ($env[$o] ?? '') !== '' && !($k === 'BASE_URL' && preg_match('~//(localhost|127\.)~', $env[$o]))) {
            $env[$k] = $env[$o];
        }
    }
}
// Database details that were once typed into this file on the server. The deployment keeps that old file as
// config.server.php, and it is used until .env has the database details.
if (($env['DB_NAME'] ?? '') === '' && is_file(__DIR__ . '/config.server.php')) {
    $keep = $env;
    require __DIR__ . '/config.server.php';
    $env = $keep;
}
$yes = static fn(string $k): bool => in_array(strtolower($env[$k] ?? ''), ['yes', 'true', '1', 'on'], true);

defined('ENV_FOUND') || define('ENV_FOUND', $env !== []);
defined('DB_HOST') || define('DB_HOST', ($env['DB_HOST'] ?? '') ?: 'localhost');
defined('DB_NAME') || define('DB_NAME', $env['DB_NAME'] ?? '');
defined('DB_USER') || define('DB_USER', $env['DB_USER'] ?? '');
defined('DB_PASS') || define('DB_PASS', $env['DB_PASS'] ?? '');
defined('BASE_URL') || define('BASE_URL', rtrim($env['BASE_URL'] ?? '', '/'));
defined('FORCE_HTTPS') || define('FORCE_HTTPS', $yes('FORCE_HTTPS'));
defined('MAIL_FROM') || define('MAIL_FROM', $env['MAIL_FROM'] ?? '');
defined('FIRST_EMAIL') || define('FIRST_EMAIL', mb_strtolower($env['ADMIN_EMAIL'] ?? ''));   // used once, by the first sign-in
defined('FIRST_PASSWORD') || define('FIRST_PASSWORD', $env['ADMIN_PASSWORD'] ?? '');
defined('APP_TIMEZONE') || define('APP_TIMEZONE', 'Africa/Dar_es_Salaam');
defined('APP_DEBUG') || define('APP_DEBUG', $yes('TCRIC_DEBUG'));  // shows errors on screen: never on the live site
defined('ADMIN_IDLE_MINUTES') || define('ADMIN_IDLE_MINUTES', 30);        // sign out after this long without activity
unset($env, $keep, $line, $m, $q, $yes, $k, $o, $others);
