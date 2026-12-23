<?php
/** How many people visit the website, what they open and where they come from. */
require_once ROOT . '/tcadmin/includes/visitor-numbers.php';

return ['kind' => 'custom', 'title' => 'Website visitors',
'save' => static function (): void {
    if (!visits_ready()) {
        return;
    }
    if (post('do') === 'switch') {
        $on = !visits_on();
        save_setting('visits_on', $on ? '1' : '0');
        log_activity($on ? 'started counting' : 'stopped counting', 'visitors');
        flash($on ? 'Visitors are counted again.' : 'Counting has stopped. The cookie question is gone from the website too.');
    } elseif (post('do') === 'clear') {
        q('DELETE FROM visits');
        log_activity('deleted all numbers', 'visitors');
        flash('All visitor numbers are deleted. Counting starts again from zero.');
    }
},
'show' => static function (): void {
    if (!visits_ready()) {
        echo visitors_not_ready();
        return;
    }
    $periods = [1 => 'Today', 7 => '7 days', 30 => '30 days', 90 => '90 days', 365 => '12 months'];
    $days = isset($periods[(int) get('d')]) ? (int) get('d') : 7;
    $steps = visit_steps($days);
    $start = $days === 365 ? new DateTimeImmutable('first day of this month midnight -11 months') : new DateTimeImmutable('today -' . ($days - 1) . ' days');
    $end = new DateTimeImmutable('+1 second');
    $f = static fn(DateTimeImmutable $d): string => $d->format('Y-m-d H:i:s');
    $from = $f($start);
    $now = visit_totals($from, $f($end));
    // The same length of time just before, up to the same hour, so that half a day is not compared with a whole one.
    $back = $days === 365 ? '-1 year' : "-$days days";
    $first = (string) val('SELECT MIN(created_at) FROM visits');
    $before = $first !== '' && $first <= $f($start->modify($back)) ? visit_totals($f($start->modify($back)), $f($end->modify($back))) : null;
    $again = (int) val('SELECT COUNT(*) FROM (SELECT visitor FROM visits WHERE is_known = 1 GROUP BY visitor HAVING MAX(created_at) >= ? AND COUNT(DISTINCT DATE(created_at)) > 1) x', [$from]);
    $online = visits_now();

    echo '<p class="intro">Counted by the website itself, without another company. It keeps no names and no phone numbers. This device is not counted, because you use the admin on it: to try the counting, open the website on a phone that has never been signed in here.</p>';
    if (!visits_on()) {
        echo '<p class="notice bad">Counting is switched off. Nothing new is added to these numbers.</p>';
    }
    echo '<div class="bar"><nav class="tabs" aria-label="Period">';
    foreach ($periods as $d => $label) {
        echo '<a href="' . e(admin_url('visitors', ['d' => $d])) . '"' . ($d === $days ? ' aria-current="page"' : '') . '>' . $label . '</a>';
    }
    echo '</nav><p class="now' . ($online ? ' on' : '') . '">' . ($online === 1 ? '1 person is' : "$online people are") . ' on the website now</p></div>';

    $change = static function (string $k) use ($now, $before, $days): string {
        if (!$before || !$before[$k]) {
            return '';
        }
        $p = (int) round(($now[$k] - $before[$k]) / $before[$k] * 100);
        $than = $days === 1 ? 'yesterday at this time' : ($days === 365 ? 'the year before' : "the $days days before");
        return '<small>' . ($p === 0 ? "Same as $than" : abs($p) . '% ' . ($p > 0 ? 'more' : 'less') . " than $than") . '</small>';
    };
    echo '<div class="stats four">';
    foreach (['people' => 'Visitors', 'visits' => 'Visits', 'pages' => 'Pages opened'] as $k => $label) {
        echo '<div class="card">' . $label . '<b>' . number_format($now[$k]) . '</b>' . $change($k) . '</div>';
    }
    echo '<div class="card">Came back on another day<b>' . number_format($again) . '</b><small>Only people who said yes to the cookie</small></div></div>';

    if (!$first) {
        echo '<section class="card"><h2>No visits yet</h2><p>The first visit shows here as soon as somebody opens the website.</p></section>';
    } else {
        $per = $days === 1 ? 'hour' : ($days <= 31 ? 'day' : ($days <= 100 ? 'week' : 'month'));
        echo '<section class="card"><h2>Visitors for each ' . $per . '</h2>' . visitor_chart($steps, "Visitors for each $per") . '</section><div class="cols">';
        $group = static fn(string $col, string $where, int $max = 10): array => rows("SELECT $col AS k, COUNT(*) AS n FROM visits WHERE created_at >= ?$where GROUP BY $col ORDER BY n DESC, $col LIMIT $max", [$from]);
        $named = static fn(array $list, callable $name): array => array_map(static fn($r) => [$name($r['k']), (int) $r['n'], ''], $list);
        echo visitor_list('Pages people open', 'Times opened', array_map(static fn($r) => [visitor_page_name($r['k']), (int) $r['n'], url($r['k'])], $group('page', '')), 'How many times each page was opened.');
        $s = ' AND is_start = 1';
        echo visitor_list('Where they come from', 'Visits', $named($group('source', $s), 'visitor_source_name'), 'Number of visits. WhatsApp often does not say that it sent somebody, so part of "Direct" is WhatsApp.');
        echo visitor_list('Phone or computer', 'Visits', $named($group('device', $s), 'ucfirst'), 'Number of visits.');
        echo visitor_list('Language', 'Pages', $named($group('lang', ''), static fn($l) => $l === 'sw' ? 'Kiswahili' : 'English'), 'Pages opened in each language.');
        echo visitor_list('Part of the world', 'Visits', $named($group('zone', $s), 'visitor_zone_name'), 'Number of visits, from the clock setting of the phone or computer. It does not show the exact place.');
        echo '</div>';

        $latest = rows('SELECT visit, MIN(created_at) AS began, MAX(created_at) AS latest, COUNT(*) AS n, MIN(source) AS source, MIN(device) AS device FROM visits WHERE created_at >= ? GROUP BY visit ORDER BY latest DESC, visit LIMIT 12', [$from]);
        if ($latest) {
            echo '<section class="card table"><h2>Latest visits</h2><table><thead><tr><th>When</th><th>From</th><th>With</th><th>Pages, in order</th></tr></thead><tbody>';
            foreach ($latest as $r) {
                $pages = array_map(static fn($x) => visitor_page_name($x['page']), rows('SELECT page FROM visits WHERE visit = ? ORDER BY id LIMIT 6', [$r['visit']]));
                echo '<tr><td data-l="When">' . date('j M, H:i', strtotime($r['began'])) . '</td><td data-l="From">' . e(strtok(visitor_source_name($r['source']), ':')) . '</td><td data-l="With">' . e(ucfirst($r['device'])) . '</td><td data-l="Pages">' . e(implode(', ', $pages)) . ($r['n'] > 6 ? ' and ' . ($r['n'] - 6) . ' more' : '') . '</td></tr>';
            }
            echo '</tbody></table></section>';
        }
    }
    echo '<section class="card"><h2>How the counting works</h2><p class="help">Every visitor is asked once whether the website may use a cookie. "Yes" means they are recognised when they come back. Without an answer they are counted again as a new visitor each day. "No" means they are not counted at all. You can change the words of the question in Page editor, "Menu and bottom of every page". Visits older than two years are deleted by themselves.</p>'
        . '<div class="row pick"><form method="post">' . csrf_field() . '<input type="hidden" name="do" value="switch"><button class="b ghost">' . (visits_on() ? 'Stop counting' : 'Start counting') . '</button></form>'
        . ($first ? '<form method="post" data-confirm="Delete all visitor numbers? They cannot be brought back.">' . csrf_field() . '<input type="hidden" name="do" value="clear"><button class="b link">Delete all numbers</button></form>' : '') . '</div></section>';
}];
