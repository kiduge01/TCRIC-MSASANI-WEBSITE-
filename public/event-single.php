<?php
declare(strict_types=1);
require __DIR__ . '/includes/page.php';
$ev = row("SELECT * FROM events WHERE slug = ? AND status = 'published'", [get('slug')]) ?? not_found();
$title = l($ev, 'title');
$start = new DateTimeImmutable($ev['starts_at']);
$end = $ev['ends_at'] ? new DateTimeImmutable($ev['ends_at']) : null;
$over = ($end ?? $start) < new DateTimeImmutable();

if (isset($_GET['ics'])) {
    // Calendar file: times in UTC, long lines folded as the format requires.
    $esc = static fn(string $s): string => str_replace(["\\", "\r", "\n", ',', ';'], ["\\\\", '', '\n', '\,', '\;'], $s);
    $utc = static fn(DateTimeImmutable $d): string => $d->setTimezone(new DateTimeZone('UTC'))->format('Ymd\THis\Z');
    $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//TCRIC//Website//EN', 'CALSCALE:GREGORIAN', 'BEGIN:VEVENT', 'UID:event-' . $ev['id'] . '@' . (parse_url(abs_url(''), PHP_URL_HOST) ?: 'tcric'),
        'DTSTAMP:' . $utc(new DateTimeImmutable()), 'DTSTART:' . $utc($start), 'DTEND:' . $utc($end ?? $start->modify('+2 hours')), 'SUMMARY:' . $esc($title),
        'LOCATION:' . $esc($ev['venue'] ?: setting_l('address')), 'DESCRIPTION:' . $esc(excerpt(l($ev, 'description'), 400)), 'URL:' . abs_url('events/' . $ev['slug']), 'END:VEVENT', 'END:VCALENDAR'];
    header('Content-Type: text/calendar; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $ev['slug'] . '.ics"');
    foreach ($lines as $line) {
        $out = '';
        while (strlen($line) > 73) {
            $cut = mb_strcut($line, 0, 73, 'UTF-8');
            $out .= $cut . "\r\n ";
            $line = substr($line, strlen($cut));
        }
        echo $out . $line . "\r\n";
    }
    exit;
}
$meta = ['title' => $title, 'description' => excerpt(l($ev, 'description')), 'image' => $ev['image'], 'type' => 'article',
    'jsonld' => array_filter(['@context' => 'https://schema.org', '@type' => 'Event', 'name' => $title, 'startDate' => $start->format('c'), 'endDate' => $end?->format('c'), 'image' => $ev['image'] ? abs_url(media_url($ev['image'])) : null, 'description' => excerpt(l($ev, 'description')),
        'location' => ['@type' => 'Place', 'name' => $ev['venue'] ?: setting('church_name'), 'address' => setting('address_en')], 'organizer' => ['@type' => 'Organization', 'name' => setting('church_name'), 'url' => abs_url('')]])];
require __DIR__ . '/includes/header.php';
echo page_banner($title, [t('nav_events') => url('events')]);
$when = format_date($start) . ', ' . format_time($start) . ($end ? ' – ' . ($end->format('Ymd') === $start->format('Ymd') ? '' : format_date($end) . ', ') . format_time($end) : '');
?>
<article class="sec light"><div class="wrap split top">
  <div><div class="cover"><?= img($ev['image'], $title, '(max-width:900px) 100vw, 600px', '', true) ?></div><div class="prose"><?= rich(l($ev, 'description')) ?></div><?= share_buttons($title, abs_url('events/' . $ev['slug'])) ?></div>
  <aside class="panel"><?php if ($over): ?><p class="notice"><?= e(t('event_over')) ?></p><?php endif ?>
    <h2><?= e(t('event_when')) ?></h2><p><?= e(day_name((int) $start->format('N')) . ', ' . $when) ?></p>
    <h2><?= e(t('event_where')) ?></h2><p><?= e($ev['venue'] ?: setting('church_short')) ?><br><?= e(setting_l('address')) ?></p>
    <?php if (!$over): ?><p><?= btn(url('events/' . $ev['slug'] . '.ics'), t('event_calendar')) ?></p><?php endif ?><p><a class="tlink" href="<?= e(safe_link(setting('map_link'))) ?>" target="_blank" rel="noopener"><?= icon('pin') . e(t('directions')) ?></a></p></aside>
</div></article>
<?php require __DIR__ . '/includes/footer.php';
