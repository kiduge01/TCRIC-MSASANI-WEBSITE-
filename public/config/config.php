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
$yes = static fn(string $k): bool => in_array(strtolower($env[$k] ?? ''), ['yes', 'true', '1', 'on'], true);

define('ENV_FOUND', $env !== []);
define('DB_HOST', ($env['DB_HOST'] ?? '') ?: 'localhost');
define('DB_NAME', $env['DB_NAME'] ?? '');
define('DB_USER', $env['DB_USER'] ?? '');
define('DB_PASS', $env['DB_PASS'] ?? '');
define('BASE_URL', rtrim($env['BASE_URL'] ?? '', '/'));
define('FORCE_HTTPS', $yes('FORCE_HTTPS'));
define('MAIL_FROM', $env['MAIL_FROM'] ?? '');
define('FIRST_EMAIL', mb_strtolower($env['ADMIN_EMAIL'] ?? ''));   // used once, by the first sign-in
define('FIRST_PASSWORD', $env['ADMIN_PASSWORD'] ?? '');
define('APP_TIMEZONE', 'Africa/Dar_es_Salaam');
define('APP_DEBUG', $yes('APP_DEBUG'));  // shows errors on screen: never on the live site
define('ADMIN_IDLE_MINUTES', 30);        // sign out after this long without activity
unset($env, $line, $m, $q, $yes);
