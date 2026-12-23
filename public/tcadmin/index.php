<?php
/** Dashboard. */
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';
require_login();
$pageTitle = 'Dashboard';
$active = 'dashboard';
require_once ROOT . '/includes/appointments.php';
$cards = [ // module => [label, query]
    'appointments' => ['Appointments to answer', ''],
    'prayer' => ['Unread prayer requests', "SELECT COUNT(*) FROM prayer_requests WHERE status = 'new'"],
    'testimonies' => ['Testimonies to approve', "SELECT COUNT(*) FROM testimonies WHERE status = 'pending'"],
    'messages' => ['Unread messages', "SELECT COUNT(*) FROM contact_messages WHERE status = 'new'"],
    'subscribers' => ['Newsletter subscribers', 'SELECT COUNT(*) FROM subscribers WHERE is_active = 1'],
    'news' => ['News', 'SELECT COUNT(*) FROM news'], 'articles' => ['Articles', 'SELECT COUNT(*) FROM articles'], 'sermons' => ['Sermons', 'SELECT COUNT(*) FROM sermons'],
    'books' => ['Books', 'SELECT COUNT(*) FROM books'], 'events' => ['Events', 'SELECT COUNT(*) FROM events'],
];
$recent = ['prayer' => ['Recent prayer requests', 'prayer_requests', 'request'], 'messages' => ['Recent messages', 'contact_messages', 'message']];
$tasks = launch_tasks();
require_once __DIR__ . '/includes/visitor-numbers.php';
require __DIR__ . '/includes/admin-header.php';
?>
<?php if (can('visitors')): ?>
<section class="card visitors"><header><h2>Website visitors</h2><a href="<?= e(admin_url('visitors')) ?>">See all visitor numbers</a></header>
<?php if (!visits_ready()): echo visitors_not_ready(); else:
    $end = date('Y-m-d H:i:s', time() + 1);
    $since = static fn(int $d): int => visit_totals(date('Y-m-d', strtotime('-' . ($d - 1) . ' days')), $end)['people']; ?>
<?php if (!visits_on()): ?><p class="notice bad">Counting is switched off.</p><?php endif ?>
<div class="vnow"><dl><div><dt>Today</dt><dd><?= number_format($since(1)) ?></dd></div><div><dt>Last 7 days</dt><dd><?= number_format($since(7)) ?></dd></div><div><dt>Last 30 days</dt><dd><?= number_format($since(30)) ?></dd></div><div><dt>On the website now</dt><dd><?= visits_now() ?></dd></div></dl>
<div><h3>Visitors for each day</h3><?= visitor_chart(visit_steps(7), 'Visitors for each day', false) ?></div></div>
<?php endif ?></section>
<?php endif ?>
<?php if ($tasks): ?>
<section class="card todo"><h2>Before you go live</h2><p>These parts still show starter content. Each one leaves this list when it is done.</p>
<ul><?php foreach ($tasks as [, , $text, $href]): ?><li><?= $href ? '<a href="' . e($href) . '">' . e($text) . '</a>' : e($text) ?></li><?php endforeach ?></ul></section>
<?php endif ?>
<div class="stats"><?php foreach ($cards as $m => [$label, $sql]): if (can($m)): ?><a class="card" href="<?= e(admin_url($m)) ?>"><b><?= $sql === '' ? appointments_waiting() : (int) val($sql) ?></b><?= e($label) ?></a><?php endif; endforeach ?></div>
<div class="cols">
<?php foreach ($recent as $m => [$title, $table, $col]):
    if (!can($m)) { continue; }
    $list = rows("SELECT * FROM $table ORDER BY created_at DESC, id DESC LIMIT 5"); ?>
<section class="card"><h2><?= $title ?></h2>
<?php if ($list): ?><ul class="recent"><?php foreach ($list as $r): ?><li><a href="<?= e(admin_url($m, ['a' => 'view', 'id' => $r['id']])) ?>"><b><?= e($r['name']) ?></b><?= $r['status'] === 'new' ? ' <i class="tag new">New</i>' : '' ?><span><?= !empty($r['is_confidential']) ? 'Confidential request' : e(mb_strimwidth($r[$col], 0, 90, '…')) ?></span><small><?= e(date('j M, H:i', strtotime($r['created_at']))) ?></small></a></li><?php endforeach ?></ul>
<?php else: ?><p>Nothing yet. New ones will show here.</p><?php endif ?></section>
<?php endforeach ?>
</div>
<?php require __DIR__ . '/includes/admin-footer.php';
