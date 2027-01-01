<?php
/** General helpers used across the public site and the admin portal. */
declare(strict_types=1);

/** Escape text for HTML. Use this on everything that is printed. */
function e(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ------------------------------------------------------------- addresses

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

/** Folder the site is installed in: '' for the domain root, '/church' for a subfolder. "public" is left out, because .htaccess hides it. */
function base_path(): string
{
    static $base = null;
    if ($base === null) {
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $base = rtrim(preg_replace('~/tcadmin$~', '', $dir), '/');
        if (str_ends_with($base, '/public') && !str_starts_with($_SERVER['REQUEST_URI'] ?? '', $base . '/')) {
            $base = substr($base, 0, -7);
        }
    }
    return $base;
}

function url(string $path = ''): string { return base_path() . '/' . ltrim($path, '/'); }

/** The name people search for, shown by Google above our pages. Admin > Site settings > Google and sharing. */
function site_name(): string { return setting('seo_site_name') ?: setting('church_short', 'TCRIC') . ' Msasani'; }

/** Full address of a page in one language. The first language of the website has the plain address. */
function lang_address(string $path, string $lang, array $query = []): string
{
    $query += $lang === setting('default_lang', 'en') ? [] : ['lang' => $lang];
    return abs_url($path) . ($query ? '?' . http_build_query($query) : '');
}

/** Full address including https://domain. */
function abs_url(string $path = ''): string
{
    if (preg_match('~^https?://~i', $path)) {
        return $path;
    }
    if (BASE_URL !== '') {
        return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
    }
    $host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
    return (is_https() ? 'https://' : 'http://') . $host . url($path);
}

/** CSS/JS address with a version number. The .min file is used unless the original was edited later (copying to a server can shift the times a little). */
function asset(string $file): string
{
    $min = preg_replace('/\.(css|js)$/', '.min.$1', $file);
    $src = @filemtime(ROOT . '/' . $file) ?: 0;
    $mt = @filemtime(ROOT . '/' . $min) ?: 0;
    $use = $mt && $mt >= $src - 900 ? $min : $file;
    return url($use) . '?v=' . max($src, $mt);
}

/** Address of an image/file stored in the database (local path or full https link). */
function media_url(?string $path): string
{
    $path = trim((string) $path);
    if ($path === '') {
        return '';
    }
    return preg_match('~^https?://~i', $path) ? $path : url($path);
}

/** Links typed by an admin: allow site paths, web, phone, mail and WhatsApp links; block javascript: etc. */
function safe_link(?string $link): string
{
    $link = trim((string) $link);
    if ($link === '') {
        return '';
    }
    if (preg_match('~^(https?://|tel:|mailto:|#)~i', $link)) {
        return $link;
    }
    return preg_match('~^[a-z][a-z0-9+.\-]*:~i', $link) || str_starts_with($link, '//') ? '' : url($link);
}

function redirect(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

function not_found(): never
{
    http_response_code(404);
    require ROOT . '/404.php';
    exit;
}

// -------------------------------------------------------------- settings

/** One value from the settings table (all are loaded once per page). */
function setting(string $key, string $default = ''): string
{
    $all = settings_all();
    return isset($all[$key]) && $all[$key] !== '' ? mark("s-$key", (string) $all[$key]) : $default;
}

function settings_all(bool $reload = false): array
{
    static $all = null;
    if ($all === null || $reload) {
        $all = draft('settings') + q('SELECT skey, svalue FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    return $all;
}

/**
 * Unsaved changes shown in the page editor's preview, kept in memory for that one answer only.
 * Visitors never have any, so everything reads straight from the database for them.
 */
function draft(string $part, ?array $set = null): array
{
    static $d = [];
    if ($set !== null) {
        $d[$part] = $set;
    }
    return $d[$part] ?? [];
}

/** Rows of a table with the unsaved changes of the page editor laid over them. $key names the column that finds a row. */
function with_draft(string $table, array $rows, string $key = 'id'): array
{
    $box = draft('marks') ? BOX_TABLES[$table] . '-' : '';
    return array_map(static fn($r) => (draft($table)[$r[$key]] ?? []) + $r + ($table === 'pages' ? ['_part' => 'p-' . $r[$key]] : []) + ($box ? ['_box' => $box . $r[$key]] : []), $rows);
}

/** First letter of the page editor's box names for texts kept in a table. */
const BOX_TABLES = ['pages' => 'p', 'hero_slides' => 'h', 'ministries' => 'm', 'services_timetable' => 'v', 'leaders' => 'd'];

/**
 * In the page editor's preview, every text that can be changed there gets invisible signs around it, line by line:
 * which box it belongs to, which line of that box it is, and where it ends. assets/editor.js reads and removes them.
 */
function mark(string $box, string $text): string
{
    $m = draft('marks')[$box] ?? null;
    if ($m === null || $text === '') {
        return $text;
    }
    [$n, $rich] = $m;
    $sign = static fn(string $x, int $i): string => trim($x) === '' ? $x : mb_chr(0xE100 + $n) . mb_chr(0xE080 + min($i, 126)) . $x . mb_chr(0xE0FF);
    return $rich ? $sign($text, 0) : implode("\n", array_map($sign, explode("\n", $text), array_keys(explode("\n", $text))));
}

// ------------------------------------------------- parts of a page

/** The page being shown, by its name in the page editor: home, about, ministry-single... */
function page_name(?string $set = null): string
{
    static $name = null;
    if ($set !== null) {
        $name = $set;
    }
    return $name ??= str_replace('index', 'home', basename($_SERVER['SCRIPT_NAME'] ?? '', '.php'));
}

/** Parts and texts that were taken off a page in the page editor: name => hidden or deleted. Both can be brought back there. */
function parts_off(string $page): array
{
    static $all = null;
    $all ??= json_decode(settings_all()['page_parts'] ?? '', true) ?: [];
    return draft('parts')[$page] ?? (is_array($all[$page] ?? null) ? $all[$page] : []);
}

/** Is this part of the page shown? */
function part(string $name, ?string $page = null): bool { return !isset(parts_off($page ?? page_name())[$name]); }

/** Tells the page editor where a part begins. Prints nothing for visitors. */
function part_tag(string $name, ?string $page = null): string
{
    return draft('marks') && ($page ?? page_name()) === page_name() ? ' data-part="' . e($name) . '"' : '';
}

/** True between the page title and the footer: a text taken off a page stays in the menu, the title and at the bottom. */
function in_page(?bool $set = null): bool
{
    static $in = false;
    return $in = $set ?? $in;
}

/** The texts of the About and Give pages, by name. */
function page_texts(): array { return array_column(with_draft('pages', rows('SELECT * FROM pages'), 'slug'), null, 'slug'); }

/** Setting stored in two languages (key_en / key_sw). */
function setting_l(string $key): string
{
    return mark("s-$key", lang() === 'sw' && setting($key . '_sw') !== '' ? setting($key . '_sw') : setting($key . '_en'));
}

function save_setting(string $key, string $value): void
{
    q('INSERT INTO settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)', [$key, $value]);
}

/** Logo for a dark or light background. One upload of site_logo is enough: both fall back to it. */
function logo_url(string $background = 'dark'): string
{
    $own = setting($background === 'dark' ? 'site_logo_light' : 'site_logo_dark');
    $logo = $own ?: setting('site_logo', 'assets/img/logo.svg');
    $time = str_starts_with($logo, 'assets/') ? @filemtime(ROOT . '/' . $logo) : 0;
    return media_url($logo) . ($time ? '?v=' . $time : ''); // a new file shows at once, not after the browser cache ends
}

function phone_href(string $phone = ''): string { return 'tel:' . preg_replace('/[^\d+]/', '', $phone ?: setting('phone')); }

/** A phone number as WhatsApp wants it: digits only, with the country code. Local numbers become 255. */
function wa_number(string $phone): string
{
    return preg_replace(['/\D/', '/^00/', '/^0(?=\d{9}$)/', '/^(?=[67]\d{8}$)/'], ['', '', '255', '255'], $phone);
}

function whatsapp_url(string $text = '', string $phone = ''): string
{
    return 'https://wa.me/' . ($phone !== '' ? wa_number($phone) : preg_replace('/\D/', '', setting('whatsapp'))) . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}

/** Google Maps address taken from whatever was pasted (full <iframe> code or a plain link). */
function map_src(): string
{
    $raw = setting('map_embed');
    if (preg_match('/src=["\']([^"\']+)/i', $raw, $m)) {
        $raw = html_entity_decode($m[1]);
    }
    return preg_match('~^https://(www\.|maps\.)?google\.[a-z.]+/maps~i', $raw) || preg_match('~^https://maps\.google\.[a-z.]+/~i', $raw) ? $raw : '';
}

// ------------------------------------------------------------------ text

function slugify(string $text): string
{
    if (class_exists('Transliterator') && ($t = Transliterator::create('Any-Latin; Latin-ASCII'))) {
        $text = $t->transliterate($text) ?: $text;
    }
    $text = str_replace(["'", '’'], '', mb_strtolower($text));
    $text = trim(preg_replace('/[^a-z0-9]+/', '-', $text), '-');
    return rtrim(substr($text, 0, 120), '-') ?: 'item-' . date('YmdHis');
}

function unique_slug(string $table, string $slug, int $ignoreId = 0, array $scope = []): string
{
    $where = '';
    $extra = [];
    foreach ($scope as $col => $v) {
        $where .= ' AND ' . ident($col) . ' = ?';
        $extra[] = $v;
    }
    $try = $slug;
    for ($n = 2; val('SELECT COUNT(*) FROM ' . ident($table) . " WHERE slug = ? AND id <> ?$where", [$try, $ignoreId, ...$extra]) > 0; $n++) {
        $try = $slug . '-' . $n;
    }
    return $try;
}

function excerpt(string $html, int $len = 155): string
{
    $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES, 'UTF-8')));
    if (mb_strlen($text) <= $len) {
        return $text;
    }
    $cut = mb_substr($text, 0, $len);
    return rtrim(mb_substr($cut, 0, mb_strrpos($cut, ' ') ?: $len), ' ,.;:') . '…';
}

function reading_minutes(string $html): int
{
    return max(1, (int) ceil(count(preg_split('/\s+/u', trim(strip_tags($html)))) / 200));
}

function price_label(?int $tzs): string
{
    return match (true) {
        $tzs === null => t('book_ask_price'),
        $tzs === 0    => t('book_free'),
        default       => 'TZS ' . number_format($tzs),
    };
}

// ----------------------------------------------------------------- video

function youtube_id(?string $link): string
{
    return preg_match('~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:[^#]*&)?v=|embed/|live/|shorts/|v/))([A-Za-z0-9_-]{11})~', (string) $link, $m) ? $m[1] : '';
}

function youtube_thumb(?string $link): string
{
    $id = youtube_id($link);
    return $id ? "https://i.ytimg.com/vi/$id/hqdefault.jpg" : '';
}

// -------------------------------------------------------------- services

/** Active timetable rows, Monday to Sunday. */
function timetable(): array
{
    static $rows = null;
    return $rows ??= with_draft('services_timetable', rows('SELECT * FROM services_timetable WHERE is_active = 1 ORDER BY day_of_week, start_time IS NULL, start_time, sort_order'));
}

/** The weekly services for search engines, such as "Su 07:00-09:00". */
function opening_hours(): array
{
    $list = array_filter(timetable(), static fn($s) => $s['start_time'] && $s['end_time']);
    return array_values(array_map(static fn($s) => ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'][$s['day_of_week'] - 1] . ' ' . substr($s['start_time'], 0, 5) . '-' . substr($s['end_time'], 0, 5), $list));
}

/** The place on the map for search engines, read from the Google Maps code in the settings. */
function church_position(): array
{
    return preg_match('/!2d(-?[\d.]+)!3d(-?[\d.]+)/', setting('map_embed'), $m) ? ['@type' => 'GeoCoordinates', 'latitude' => (float) $m[2], 'longitude' => (float) $m[1]] : [];
}

/** The pastor's name, with the title in the language of the page: Pastor, Mchungaji. */
function pastor_name(): string
{
    $name = setting('pastor_name');
    return lang() === 'sw' && !draft('marks') ? preg_replace('/^Pastor\s+/i', 'Mchungaji ', $name) : $name;
}

/** The church zones, each with the ushers who may be shown to visitors. Empty until update.sql has added the tables. */
function zones(): array
{
    try {
        $zones = array_column(rows('SELECT * FROM zones WHERE is_active = 1 ORDER BY sort_order, name'), null, 'id');
        $ushers = $zones ? rows('SELECT * FROM zone_ushers WHERE is_active = 1 ORDER BY sort_order, id') : [];
    } catch (PDOException) {
        return [];
    }
    foreach ($ushers as $u) {
        if (isset($zones[$u['zone_id']])) {
            $zones[$u['zone_id']]['ushers'][] = $u;
        }
    }
    return $zones;
}

/** Special dates that are not over yet, soonest first. They change the timetable on their own days only. */
function special_dates(): array
{
    static $rows = null;
    if ($rows === null) {
        try { // yesterday is included for services that end after midnight
            $rows = rows('SELECT * FROM special_services WHERE is_active = 1 AND COALESCE(date_to, date_from) >= CURDATE() - INTERVAL 1 DAY ORDER BY date_from, start_time IS NULL, start_time, id');
        } catch (PDOException) {
            $rows = []; // the table is added by update.sql: until then the normal timetable shows
        }
    }
    return $rows;
}

/** What really happens on one day: the normal services with the special dates applied. "off" marks a service that is not held. */
function services_on(DateTimeInterface $day): array
{
    $date = $day->format('Y-m-d');
    $n = (int) $day->format('N');
    $special = array_filter(special_dates(), static fn($x) => $x['date_from'] <= $date && ($x['date_to'] ?: $x['date_from']) >= $date);
    $list = [];
    foreach (timetable() as $s) {
        if ((int) $s['day_of_week'] !== $n) {
            continue;
        }
        $s += ['special' => null, 'off' => false];
        foreach ($special as $x) {
            $mine = $x['service_id'] === null || (int) $x['service_id'] === (int) $s['id'];
            if ($x['kind'] === 'instead' || ($x['kind'] === 'cancel' && $mine)) {
                $s = ['off' => true, 'special' => $x] + $s;
            } elseif ($x['kind'] === 'change' && $mine && !$s['off']) {
                $s = ['start_time' => $x['start_time'], 'end_time' => $x['end_time'], 'special' => $x] + $s;
            }
        }
        $list[] = $s;
    }
    foreach ($special as $x) {
        if (in_array($x['kind'], ['extra', 'instead'], true)) {
            $list[] = ['id' => 0, 'day_of_week' => $n, 'description_en' => '', 'description_sw' => '', 'special' => $x, 'off' => false] + $x;
        }
    }
    usort($list, static fn($a, $b) => [$a['off'], $a['start_time'] === null, $a['start_time']] <=> [$b['off'], $b['start_time'] === null, $b['start_time']]);
    return $list;
}

/** The next seven days, starting today: [date, services] for each day that has any, Monday first. */
function services_week(): array
{
    $week = [];
    for ($d = 0; $d < 7; $d++) {
        $day = new DateTimeImmutable("today +$d day");
        if ($list = services_on($day)) {
            $week[(int) $day->format('N')] = [$day, $list];
        }
    }
    ksort($week);
    return $week;
}

/** Start and end of every service with a set time over the next eight days, earliest first. Looks further ahead if all of those are cancelled. */
function upcoming_services(?DateTimeImmutable $now = null): array
{
    $now ??= new DateTimeImmutable('now');
    $list = [];
    for ($d = -1; $d <= 7 || (!$list && $d <= 42); $d++) {
        $day = $now->modify("$d day");
        foreach (services_on($day) as $s) {
            if ($s['off'] || !$s['start_time']) {
                continue;
            }
            $start = new DateTimeImmutable($day->format('Y-m-d') . ' ' . $s['start_time']);
            $end = $s['end_time'] ? new DateTimeImmutable($day->format('Y-m-d') . ' ' . $s['end_time']) : $start->modify('+2 hours');
            if ($end <= $start) {
                $end = $end->modify('+1 day');
            }
            if ($end > $now) {
                $when = day_name((int) $day->format('N')) . ($s['special'] || $d > 6 ? ' ' . format_date($day, false) : '') . ', ' . service_time($s);
                $list[] = ['start' => $start, 'end' => $end, 'service' => $s, 'when' => $when];
            }
        }
    }
    usort($list, static fn($a, $b) => $a['start'] <=> $b['start']);
    return $list;
}

/** "25 December 2026" or "4 January 2027 – 8 January 2027". */
function special_when(array $x): string
{
    $last = $x['date_to'] ?: $x['date_from'];
    return $last === $x['date_from']
        ? day_name((int) date('N', strtotime($last))) . ', ' . format_date($last)
        : format_date($x['date_from'], substr($x['date_from'], 0, 4) !== substr($last, 0, 4)) . ' – ' . format_date($last);
}

function service_time(array $s): string
{
    if (!$s['start_time']) {
        return l($s, 'time_text') ?: t('time_tbc'); // words such as "After the Prayer Service"
    }
    return format_time($s['start_time']) . ($s['end_time'] ? ' – ' . format_time($s['end_time']) : '');
}

function scripture_today(): ?array
{
    $s = row('SELECT * FROM scriptures WHERE is_active = 1 AND show_date = CURDATE() LIMIT 1');
    if ($s) {
        return $s;
    }
    $list = rows('SELECT * FROM scriptures WHERE is_active = 1 AND show_date IS NULL ORDER BY id');
    return $list ? $list[intdiv(time() + 10800, 86400) % count($list)] : null;
}

// ---------------------------------------------------------- visitor input

function post(string $key, int $max = 255): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? mb_substr(trim(str_replace("\0", '', $v)), 0, $max) : '';
}

function get(string $key, int $max = 190): string
{
    $v = $_GET[$key] ?? '';
    return is_string($v) ? mb_substr(trim($v), 0, $max) : '';
}

function like(string $term): string { return '%' . addcslashes($term, '%_\\') . '%'; }

/** One-way fingerprint of the visitor's address, so the address itself is never stored. */
function ip_hash(): string { return hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . DB_NAME . DB_PASS); }

/** True when this visitor has used a form too often. Otherwise records the use. */
function too_many(string $action, int $limit, int $minutes): bool
{
    q('DELETE FROM rate_limits WHERE created_at < NOW() - INTERVAL 1 DAY');
    $n = val('SELECT COUNT(*) FROM rate_limits WHERE action = ? AND ip_hash = ? AND created_at > NOW() - INTERVAL ? MINUTE', [$action, ip_hash(), $minutes]);
    if ($n >= $limit) {
        return true;
    }
    q('INSERT INTO rate_limits (action, ip_hash, created_at) VALUES (?, ?, NOW())', [$action, ip_hash()]);
    return false;
}

/** Hidden trap field that people never see and spam robots fill in. */
function honeypot(): string
{
    return '<div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>';
}

function valid_phone(string $p): bool { return (bool) preg_match('/^\+?[\d\s\-()]{7,20}$/', $p); }

function flash(?string $msg = null, string $type = 'ok'): ?array
{
    if ($msg !== null) {
        $_SESSION['flash'] = [$type, $msg];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/** Send a plain-text email through the host's mail service. */
function send_mail(string $to, string $subject, string $body, string $replyTo = ''): bool
{
    $from = MAIL_FROM ?: setting('email');
    if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $headers = ['From' => mb_encode_mimeheader(setting('church_short', 'TCRIC')) . " <$from>", 'MIME-Version' => '1.0', 'Content-Type' => 'text/plain; charset=UTF-8', 'Content-Transfer-Encoding' => '8bit'];
    if (filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
        $headers['Reply-To'] = $replyTo;
    }
    return @mail($to, mb_encode_mimeheader(str_replace(["\r", "\n"], ' ', $subject), 'UTF-8'), $body, $headers);
}

/** Tell the church office that something new arrived (never includes the private text itself). */
function notify_office(string $what, string $name): void
{
    if (setting('notify_email') !== '') {
        send_mail(setting('notify_email'), "New $what on the website", "$name sent a $what on the church website.\n\nSign in to read it:\n" . abs_url('tcadmin/') . "\n");
    }
}

/** Every place an image can be used: table => columns. Used by the Media Library. */
function image_columns(): array
{
    return ['hero_slides' => ['image'], 'pages' => ['image'], 'leaders' => ['photo'], 'ministries' => ['image'], 'news' => ['cover_image'], 'articles' => ['cover_image'],
            'books' => ['cover_image'], 'events' => ['image'], 'gallery_albums' => ['cover_image'], 'gallery_images' => ['image'], 'settings' => ['svalue']];
}
