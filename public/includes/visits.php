<?php
/** Counting visitors: what is written down (visit.php) and the numbers shown in the admin. No name, address or IP number is ever stored. */
declare(strict_types=1);

const VISIT_COOKIE = 'tcric_visits';  // a random code after "yes", or the word "no"
const STAFF_COOKIE = 'tcric_staff';   // devices that opened the admin are not counted
const VISIT_KEEP_DAYS = 760;          // two years and a month, so that a year can be compared with the one before

/** Pages with a list behind them: address => [table, column with the title]. */
const VISIT_LISTS = ['news' => ['news', 'title_en'], 'articles' => ['articles', 'title_en'], 'sermons' => ['sermons', 'title_en'], 'ministries' => ['ministries', 'name_en'], 'events' => ['events', 'title_en'], 'gallery' => ['gallery_albums', 'title_en']];
const VISIT_PAGES = ['' => 'nav_home', 'about' => 'nav_about_us', 'pastor' => 'nav_pastor', 'services' => 'nav_services', 'ministries' => 'nav_ministries', 'sermons' => 'nav_sermons', 'news' => 'nav_news', 'articles' => 'nav_articles', 'books' => 'nav_books', 'events' => 'nav_events',
    'gallery' => 'nav_gallery', 'prayer' => 'nav_prayer', 'testimonies' => 'nav_testimonies', 'give' => 'nav_give', 'contact' => 'nav_contact', 'appointment' => 'nav_appointment', 'app' => 'nav_app', 'neno-la-leo' => 'scripture_label', 'misingi-ya-imani' => 'about_beliefs_label', 'search' => 'search'];

function visits_on(): bool { return setting('visits_on') === '1'; }

/** What this visitor answered: a code, 'no', or '' when there is no answer yet. A browser that asks not to be followed counts as "no". */
function visit_choice(): string
{
    if (($_SERVER['HTTP_SEC_GPC'] ?? '') === '1') {
        return 'no';
    }
    $c = $_COOKIE[VISIT_COOKIE] ?? '';
    return is_string($c) && preg_match('/^(no|[0-9a-f]{32})$/', $c) ? $c : '';
}

/** Is this one of our own pages? */
function visit_page_ok(string $path): bool
{
    [$first, $slug] = explode('/', $path, 2) + [1 => ''];
    if ($slug === '') {
        return isset(VISIT_PAGES[$first]);
    }
    return isset(VISIT_LISTS[$first]) && strlen($slug) <= 180 && (bool) val('SELECT 1 FROM ' . VISIT_LISTS[$first][0] . ' WHERE slug = ?', [$slug]);
}

/**
 * A code for somebody who has not answered about the cookie. It is made with a secret that is replaced every day,
 * so tomorrow the same person gets another code, and nobody can work out from it who it was.
 */
function visit_day_code(): string
{
    [$day, $secret] = explode(':', setting('visits_secret')) + ['', ''];
    if ($day !== date('Y-m-d')) {
        $secret = bin2hex(random_bytes(16));
        save_setting('visits_secret', date('Y-m-d') . ':' . $secret);
        q('DELETE FROM visits WHERE created_at < ?', [date('Y-m-d', strtotime('-' . VISIT_KEEP_DAYS . ' days'))]);
    }
    return substr(hash_hmac('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . ($_SERVER['HTTP_USER_AGENT'] ?? ''), $secret), 0, 32);
}

function visit_device(bool $touch): string
{
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    return match (true) {
        (bool) preg_match('/iPad|Tablet|Android(?!.*Mobi)/i', $ua), $touch && str_contains($ua, 'Macintosh') => 'tablet', // an iPad calls itself a Macintosh
        (bool) preg_match('/Mobi|Android|iPhone|iPod/i', $ua) => 'phone',
        default => 'computer',
    };
}

/** Where the visit came from, as one short word or the name of the other website. */
function visit_source(string $from, string $tag, bool $app): string
{
    if ($app) {
        return 'app';
    }
    $host = strtolower((string) parse_url($from, PHP_URL_HOST));
    $own = strtolower(strtok($_SERVER['HTTP_HOST'] ?? '', ':'));
    $host = $host === $own ? '' : preg_replace('/^(www|m|l|lm)\./', '', $host);
    foreach ([strtolower($tag), $host] as $x) {
        foreach (['whatsapp' => 'whatsapp|^wa\.me', 'facebook' => 'facebook|^fb\b|messenger', 'instagram' => 'instagram', 'youtube' => 'youtu\.?be', 'tiktok' => 'tiktok', 'google' => '(^|\.)google\.|^google|googlequicksearchbox', 'search' => 'bing\.|duckduckgo|yahoo\.|yandex|ecosia'] as $name => $like) {
            if ($x !== '' && preg_match("/$like/", $x)) {
                return $name;
            }
        }
    }
    return preg_match('/^[a-z0-9.-]{3,60}$/', $host) ? $host : 'direct';
}

/** Is the table there? A website that was updated through GitHub gets it from update.sql. */
function visits_ready(): bool
{
    static $yes = null;
    return $yes ??= (bool) val("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'visits'");
}

/** @return array{people:int, visits:int, pages:int} */
function visit_totals(string $from, string $to): array
{
    return array_map('intval', row('SELECT COUNT(DISTINCT visitor) AS people, COALESCE(SUM(is_start), 0) AS visits, COUNT(*) AS pages FROM visits WHERE created_at >= ? AND created_at < ?', [$from, $to]));
}

/** People on the website in the last five minutes. */
function visits_now(): int { return (int) val('SELECT COUNT(DISTINCT visitor) FROM visits WHERE created_at >= ?', [date('Y-m-d H:i:s', time() - 300)]); }

/**
 * Visitors for each hour, day, week or month of a period, including the empty ones.
 * @return list<array{0:string, 1:string, 2:int}> short name, full name, number of people
 */
function visit_steps(int $days): array
{
    $today = new DateTimeImmutable('today');
    [$at, $step, $short, $long] = match (true) {
        $days === 1 => [$today, '+1 hour', 'H:00', 'H:00'],
        $days <= 31 => [$today->modify('-' . ($days - 1) . ' days'), '+1 day', $days <= 7 ? 'D' : 'j M', 'l j F'],
        $days <= 100 => [$today->modify('-' . ($days - 1) . ' days'), '+7 days', 'j M', 'j M'],
        default => [$today->modify('first day of this month')->modify('-11 months'), '+1 month', 'M', 'F Y'],
    };
    $end = $today->modify('+1 day');
    $o = [];
    for (; $at < $end; $at = $next) {
        $next = $at->modify($step);
        $name = $at->format($long) . ($step === '+7 days' ? ' to ' . min($next, $end)->modify('-1 day')->format($long) : '');
        $o[] = [$at->format($short), $name, $at > new DateTimeImmutable() ? 0 : visit_totals($at->format('Y-m-d H:i:s'), $next->format('Y-m-d H:i:s'))['people']];
    }
    return $o;
}
