<?php
/** Admin sign-in, roles, activity log. Every admin page starts with this file. */
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require __DIR__ . '/fields.php';

start_session('tcric_admin', url('tcadmin/'));
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

/** What each role may open. Super Admin opens everything. */
const ROLE_MODULES = [
    'editor' => ['homepage', 'slides', 'scriptures', 'pages', 'pastor', 'leaders', 'timetable', 'special', 'ministries', 'zones', 'sermons', 'news', 'articles', 'categories', 'books', 'events', 'gallery', 'media', 'testimonies', 'labels', 'apptypes'],
    'media'  => ['sermons', 'gallery', 'media'],
];

function user(): ?array
{
    static $u = false;
    if ($u !== false) {
        return $u;
    }
    $u = null;
    if (!empty($_SESSION['uid'])) {
        $r = row('SELECT u.*, r.slug AS role, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ? AND u.is_active = 1', [(int) $_SESSION['uid']]);
        $fresh = time() - ($_SESSION['seen'] ?? 0) < ADMIN_IDLE_MINUTES * 60;
        // Changing a password signs out every other device.
        if ($r && $fresh && hash_equals($_SESSION['pw'] ?? '', pw_mark($r))) {
            $_SESSION['seen'] = time();
            $u = $r;
        } else {
            $_SESSION = [];
            if ($r && !$fresh) {
                flash('You were signed out because the page was not used for a while.', 'bad');
            }
        }
    }
    return $u;
}

/** A short mark of the current password, kept in the session. */
function pw_mark(array $u): string { return substr(hash('sha256', $u['password_hash']), 0, 24); }

function sign_in(array $u): void
{
    session_regenerate_id(true);
    $_SESSION = ['uid' => (int) $u['id'], 'seen' => time(), 'pw' => pw_mark($u)];
}

function require_login(): array
{
    $u = user();
    if (!$u) {
        redirect(url('tcadmin/login.php'));
    }
    if (!isset($_COOKIE['tcric_staff'])) { // people who look after the website are not counted as visitors
        setcookie('tcric_staff', '1', ['expires' => time() + 365 * 86400, 'path' => url(''), 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax']);
    }
    if ($u['must_change_password'] && basename($_SERVER['SCRIPT_NAME']) !== 'password.php') {
        redirect(url('tcadmin/password.php'));
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_ok()) {
        // An upload bigger than the server allows arrives with nothing in it at all.
        $big = !$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
        flash($big ? 'Those files are bigger than your hosting allows in one go. Try fewer or smaller files.' : 'The page was open for too long. Please try again.', 'bad');
        redirect($_SERVER['REQUEST_URI']);
    }
    return $u;
}

function can(string $module): bool
{
    $u = user();
    return $u && ($u['role'] === 'super' || in_array($module, ROLE_MODULES[$u['role']] ?? [], true));
}

function log_activity(string $action, string $module = '', ?int $id = null, string $details = ''): void
{
    $u = user();
    insert('activity_log', ['user_id' => $u['id'] ?? null, 'user_name' => $u['name'] ?? '', 'action' => $action, 'module' => $module, 'record_id' => $id, 'details' => mb_substr($details, 0, 255)]);
}

/** Five wrong passwords for one email, or twenty from one address, mean a 15-minute wait. */
function login_blocked(string $email): bool
{
    return val('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND created_at > NOW() - INTERVAL 15 MINUTE', [$email]) >= 5
        || val('SELECT COUNT(*) FROM login_attempts WHERE ip_hash = ? AND created_at > NOW() - INTERVAL 15 MINUTE', [ip_hash()]) >= 20;
}

/** The database comes without a password. The first one is taken from .env, once, and has to be changed at the first sign-in. */
function first_admin(): string
{
    if (val("SELECT COUNT(*) FROM users WHERE password_hash <> ''")) {
        return '';
    }
    if (!filter_var(FIRST_EMAIL, FILTER_VALIDATE_EMAIL) || mb_strlen(FIRST_PASSWORD) < 10) {
        return 'The first sign-in is not ready. Write ADMIN_EMAIL and ADMIN_PASSWORD (at least 10 characters) in the .env file, then open this page again.';
    }
    q("UPDATE users SET email = ?, password_hash = ?, must_change_password = 1 WHERE password_hash = '' ORDER BY id LIMIT 1", [FIRST_EMAIL, password_hash(FIRST_PASSWORD, PASSWORD_DEFAULT)]);
    return '';
}

function password_problem(string $pw, string $again): string
{
    return match (true) {
        mb_strlen($pw) < 10 => 'Use at least 10 characters.',
        strlen($pw) > 72 => 'Use at most 72 characters.',
        !preg_match('/\p{L}/u', $pw) || !preg_match('/\d/', $pw) => 'Use both letters and numbers.',
        FIRST_PASSWORD !== '' && strcasecmp($pw, FIRST_PASSWORD) === 0 => 'Choose a password that is not the one in the .env file.',
        $pw !== $again => 'The two passwords are not the same.',
        default => '',
    };
}

function admin_url(string $module, array $qs = []): string
{
    return url('tcadmin/module.php') . '?' . http_build_query(['m' => $module] + $qs);
}

/** Things that still hold starter content, shown on the dashboard until they are done. */
function launch_tasks(): array
{
    $page = static fn(string $s): string => (string) val('SELECT body_en FROM pages WHERE slug = ?', [$s]);
    $off = array_keys(array_filter(['gd' => !function_exists('imagecreatetruecolor'), 'dom' => !class_exists('DOMDocument')]));
    $all = [
        ['settings', $off !== [], 'Turn on these PHP extensions: ' . implode(', ', $off) . '. In cPanel open Select PHP Version, then Extensions. Without gd, pictures are not made smaller. Without dom, long texts cannot be saved', ''],
        ['settings', BASE_URL === '', 'Put the website address in the .env file (BASE_URL), so that password-reset emails work', ''],
        ['settings', !is_https() && !in_array(strtok($_SERVER['HTTP_HOST'] ?? '', ':'), ['localhost', '127.0.0.1'], true), 'Turn on the secure address, https: when your SSL certificate works, write FORCE_HTTPS=yes in the .env file. Visitors cannot install the app without it', ''],
        ['timetable', (bool) array_filter(timetable(), static fn($s) => !$s['start_time'] && ($s['time_text_en'] ?? '') === ''), 'Add the start and end times of the weekday services', admin_url('timetable')],
        ['pastor', str_contains(setting('pastor_photo'), 'unsplash.com'), 'Upload the real photo of the senior pastor (a stock photo is showing now)', admin_url('pastor')],
        ['pastor', mb_strlen(setting('pastor_bio_en')) < 250, "Write the pastor's profile, and ask for approval of the welcome message", admin_url('pastor')],
        ['settings', setting('email') === '', 'Add the church email address', admin_url('settings') . '#contact'],
        ['settings', str_contains(setting('map_embed'), 'CCBRT'), 'Paste the Google Maps code for the church itself (the map shows CCBRT Hospital now)', admin_url('settings') . '#contact'],
        ['settings', setting('bank_account') === '', 'Add the bank account for the Give page', admin_url('settings') . '#giving'],
        ['pages', mb_strlen($page('history')) < 450, 'Write the church history, and check the vision and mission', admin_url('pages', ['p' => 'about'])],
        ['leaders', !val('SELECT COUNT(*) FROM leaders WHERE is_active = 1'), 'Add the leadership team', admin_url('leaders')],
        ['events', (bool) val("SELECT COUNT(*) FROM events WHERE title_en LIKE 'Sample%'"), 'Replace the sample events', admin_url('events')],
        ['gallery', (bool) val("SELECT COUNT(*) FROM gallery_albums WHERE title_en LIKE 'Sample%'"), 'Replace the sample photo albums', admin_url('gallery')],
    ];
    return array_filter($all, static fn($t) => $t[1] && can($t[0]));
}
