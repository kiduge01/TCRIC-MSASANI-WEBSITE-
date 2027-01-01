<?php
declare(strict_types=1);
require __DIR__ . '/includes/page.php';
$up = rows("SELECT * FROM events WHERE status = 'published' AND COALESCE(ends_at, starts_at) >= NOW() ORDER BY starts_at");
$per = 6;
$page = max(1, (int) get('page'));
$cnt = (int) val("SELECT COUNT(*) FROM events WHERE status = 'published' AND COALESCE(ends_at, starts_at) < NOW()");
$past = rows("SELECT * FROM events WHERE status = 'published' AND COALESCE(ends_at, starts_at) < NOW() ORDER BY starts_at DESC LIMIT ? OFFSET ?", [$per, ($page - 1) * $per]);
$meta = ['title' => t('nav_events'), 'description' => excerpt(t('events_intro'))];
require __DIR__ . '/includes/header.php';
echo page_banner(t('nav_events'));
?>
<section<?= part_tag('main') ?> class="sec light"><div class="wrap"><?= section_head(t('events_upcoming'), t('events_title'), t('events_intro')) ?><?php if ($up): ?><div class="grid3"><?php foreach ($up as $x) { echo event_card($x); } ?></div><?php else: ?><?php require __DIR__ . '/includes/special-dates.php'; if (!$soon) { echo empty_note(t('events_none')); } ?><p class="after"><?= btn(url('services'), t('timetable_full')) ?></p><?php endif ?></div></section>
<?php if ($past && part('past')): ?><section<?= part_tag('past') ?> class="sec dark"><div class="wrap"><?= section_head(t('events_label'), t('events_past')) ?><div class="grid3"><?php foreach ($past as $x) { echo event_card($x); } ?></div><?= pagination($cnt, $per, $page) ?></div></section><?php endif;
require __DIR__ . '/includes/footer.php';
