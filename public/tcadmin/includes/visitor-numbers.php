<?php
/** Charts and lists of the visitor numbers, for the dashboard and the Visitors page. */
declare(strict_types=1);
require_once ROOT . '/includes/visits.php';

/** Columns with the number of visitors. The same numbers stand in a table below, for people who cannot see the chart. */
function visitor_chart(array $steps, string $what, bool $table = true): string
{
    $max = max(array_column($steps, 2) ?: [0]);
    $unit = 10 ** max(0, strlen((string) $max) - 1);
    $top = 4;
    foreach ([4, 8, 10, 20, 40, 60, 80, 100] as $n) { // a round number at the top, with whole numbers on the lines below it
        $top = $unit === 1 ? $n : $n * intdiv($unit, 10);
        if ($top >= $max) {
            break;
        }
    }
    $n = count($steps);
    $every = $n <= 7 ? 1 : (int) ceil($n / 6);
    $o = '<div class="chart" role="img" aria-label="' . e("$what. Highest: $max.") . '"><div class="lines" aria-hidden="true">';
    foreach ([$top, intdiv($top, 2), 0] as $y) {
        $o .= '<i><b>' . number_format($y) . '</b></i>';
    }
    $o .= '</div><div class="cols2" aria-hidden="true">';
    $peak = false;
    foreach ($steps as $i => [$short, $long, $v]) {
        $label = $v > 0 && $v === $max && !$peak;
        $peak = $peak || $label;
        $o .= '<div data-tip="' . e($long) . '" data-n="' . number_format($v) . ($v === 1 ? ' visitor' : ' visitors') . '" class="' . ($i < $n / 3 ? 'l' : ($i >= $n * 2 / 3 ? 'r' : '')) . '"><u style="height:' . round($v / $top * 100, 2) . '%">' . ($label ? '<b>' . number_format($v) . '</b>' : '') . '</u>'
            . ($i % $every === 0 ? '<small>' . e($short) . '</small>' : '') . '</div>';
    }
    $o .= '</div></div>';
    if ($table) {
        $o .= '<details class="nums"><summary>Show the numbers as a list</summary><table><thead><tr><th>When</th><th>Visitors</th></tr></thead><tbody>';
        foreach (array_reverse($steps) as [, $long, $v]) {
            $o .= '<tr><td>' . e($long) . '</td><td>' . number_format($v) . '</td></tr>';
        }
        $o .= '</tbody></table></details>';
    }
    return $o;
}

/** A list with a bar under every line. $rows: [name, number, link]. */
function visitor_list(string $title, string $what, array $rows, string $help = ''): string
{
    $o = '<section class="card"><h2>' . e($title) . '</h2>' . ($help === '' ? '' : '<p class="help">' . e($help) . '</p>');
    if (!$rows) {
        return $o . '<p>Nothing in this period.</p></section>';
    }
    $max = max(array_column($rows, 1));
    $o .= '<ul class="bars">';
    foreach ($rows as [$name, $n, $link]) {
        $o .= '<li><span>' . ($link === '' ? e($name) : '<a href="' . e($link) . '" target="_blank" rel="noopener">' . e($name) . '</a>') . '</span><b>' . number_format($n) . '<span class="sr"> ' . e($what) . '</span></b><i style="width:' . round($n / $max * 100, 1) . '%"></i></li>';
    }
    return $o . '</ul></section>';
}

/** The English name of one of our pages. */
function visitor_page_name(string $path): string
{
    static $titles = [];
    if (!isset($titles[$path])) {
        [$first, $slug] = explode('/', $path, 2) + [1 => ''];
        $name = in_lang('en', static fn() => t(VISIT_PAGES[$first] ?? $first));
        if ($slug !== '' && isset(VISIT_LISTS[$first])) {
            [$table, $col] = VISIT_LISTS[$first];
            $name .= ': ' . (val("SELECT $col FROM $table WHERE slug = ?", [$slug]) ?: $slug);
        }
        $titles[$path] = $name;
    }
    return $titles[$path];
}

function visitor_source_name(string $s): string
{
    return ['direct' => 'Direct: typed the address, or opened a link in a message', 'app' => 'The installed app', 'whatsapp' => 'WhatsApp', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'tiktok' => 'TikTok', 'google' => 'Google', 'search' => 'Other search engines'][$s] ?? $s;
}

function visitor_zone_name(string $z): string
{
    $city = str_replace('_', ' ', substr((string) strrchr('/' . $z, '/'), 1));
    return ['' => 'Not known', 'Africa/Dar_es_Salaam' => 'Tanzania', 'Africa/Nairobi' => 'Kenya and other East Africa'][$z] ?? $city . (str_contains($z, '/') ? ' (' . strtok($z, '/') . ')' : '');
}

/** What the admin sees while the table is not there yet. */
function visitors_not_ready(): string
{
    return '<p class="notice bad">Visitor counting needs one more step. In phpMyAdmin, open the database of the website, choose Import and select update.sql.</p>';
}
