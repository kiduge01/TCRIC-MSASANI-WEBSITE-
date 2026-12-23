<?php
/** Called by main.js on every page view, and by the two buttons of the cookie notice. Answers with nothing. */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require ROOT . '/includes/visits.php';

header('Cache-Control: no-store');
http_response_code(204);
$site = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $site !== 'same-origin' || !visits_on() || !visits_ready()) {
    exit;
}
$choice = visit_choice();
$cookie = static fn(string $v): bool => setcookie(VISIT_COOKIE, $v, ['expires' => time() + 365 * 86400, 'path' => url(''), 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax']);
$recent = date('Y-m-d H:i:s', time() - 1800);

switch (post('do', 10)) {
    case 'yes':
        if (strlen($choice) !== 32) {
            $code = bin2hex(random_bytes(16));
            $cookie($code);
            // The pages of this visit so far belong to the same person.
            q('UPDATE visits SET visitor = ?, is_known = 1 WHERE visitor = ? AND created_at >= ?', [$code, visit_day_code(), $recent]);
        }
        break;

    case 'no':
        $cookie('no');
        if ($choice === '') {
            q('DELETE FROM visits WHERE visitor = ? AND created_at >= ?', [visit_day_code(), $recent]);
        } elseif ($choice !== 'no') {
            q('DELETE FROM visits WHERE visitor = ?', [$choice]);
        }
        break;

    case 'view':
        $page = trim(post('page', 200), '/');
        if ($choice === 'no' || isset($_COOKIE[STAFF_COOKIE]) || !visit_page_ok($page) || preg_match('/bot|crawl|spider|slurp|preview|headless|lighthouse|facebookexternalhit|^$/i', $_SERVER['HTTP_USER_AGENT'] ?? '')) {
            break;
        }
        $who = $choice ?: visit_day_code();
        if (val('SELECT COUNT(*) FROM visits WHERE visitor = ? AND created_at >= ?', [$who, date('Y-m-d H:i:s', time() - 60)]) >= 30) {
            break; // nobody reads that fast
        }
        // After half an hour without a page it is a new visit.
        $last = row('SELECT visit, source, device, zone FROM visits WHERE visitor = ? AND created_at >= ? ORDER BY id DESC LIMIT 1', [$who, $recent]);
        $zone = post('zone', 40);
        insert('visits', [
            'visitor' => $who, 'is_known' => $choice !== '' ? 1 : 0,
            'visit' => $last['visit'] ?? bin2hex(random_bytes(8)), 'is_start' => $last ? 0 : 1,
            'page' => $page, 'lang' => post('lang', 2) === 'sw' ? 'sw' : 'en',
            'source' => $last['source'] ?? visit_source(post('from', 500), post('tag', 60), post('app', 1) === '1'),
            'device' => $last['device'] ?? visit_device(post('touch', 1) === '1'),
            'zone' => $last['zone'] ?? (preg_match('~^[A-Za-z]+(/[A-Za-z0-9_+-]+)*$~', $zone) ? $zone : ''),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
}
