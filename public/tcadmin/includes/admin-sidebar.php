<?php
/** The admin menu. Only the modules a person may use are listed. */
declare(strict_types=1);
$menu = [ // group => [module => [label, icon]]
    'Website' => ['pages' => ['Page editor', 'picture'], 'homepage' => ['Homepage', 'home'], 'slides' => ['Hero slides', 'picture'], 'pastor' => ['Pastor', 'users'], 'leaders' => ['Leaders', 'users'], 'timetable' => ['Service times', 'clock'], 'special' => ['Special dates', 'calendar'], 'ministries' => ['Ministries', 'heart'], 'zones' => ['Zones and ushers', 'pin'], 'scriptures' => ['Scripture of the day', 'book']],
    'Publish' => ['news' => ['News', 'send'], 'articles' => ['Articles', 'book'], 'categories' => ['Categories', 'link'], 'sermons' => ['Sermons', 'music'], 'events' => ['Events', 'calendar'], 'books' => ['Books', 'book'], 'gallery' => ['Gallery', 'heart'], 'media' => ['Media library', 'download']],
    'People' => ['visitors' => ['Website visitors', 'eye'], 'appointments' => ['Appointments', 'calendar'], 'apptypes' => ['Appointment types', 'link'], 'prayer' => ['Prayer requests', 'pray'], 'testimonies' => ['Testimonies', 'heart'], 'messages' => ['Messages', 'mail'], 'subscribers' => ['Subscribers', 'send']],
    'System' => ['settings' => ['Site settings', 'shield'], 'labels' => ['Text and labels', 'link'], 'users' => ['Users and roles', 'users'], 'activity' => ['Activity log', 'clock']],
];
require_once ROOT . '/includes/appointments.php';
$waiting = [
    'appointments' => can('appointments') ? appointments_waiting() : 0,
    'prayer' => can('prayer') ? (int) val("SELECT COUNT(*) FROM prayer_requests WHERE status = 'new'") : 0,
    'messages' => can('messages') ? (int) val("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'") : 0,
    'testimonies' => can('testimonies') ? (int) val("SELECT COUNT(*) FROM testimonies WHERE status = 'pending'") : 0,
];
?>
<aside class="side" id="side">
  <a class="slogo" href="<?= e(url('tcadmin/')) ?>"><img src="<?= e(logo_url()) ?>" alt="<?= e(setting('church_short')) ?>"><span>Admin</span></a>
  <nav aria-label="Admin">
    <a href="<?= e(url('tcadmin/')) ?>"<?= $active === 'dashboard' ? ' aria-current="page"' : '' ?>><?= icon('home') ?>Dashboard</a>
<?php foreach ($menu as $group => $items):
    $items = array_filter($items, 'can', ARRAY_FILTER_USE_KEY);
    if (!$items) { continue; } ?>
    <h2><?= e($group) ?></h2>
<?php foreach ($items as $k => [$label, $ic]): ?>
    <a href="<?= e(admin_url($k)) ?>"<?= $active === $k ? ' aria-current="page"' : '' ?>><?= icon($ic) . e($label) ?><?php if (!empty($waiting[$k])): ?><b class="n"><?= $waiting[$k] ?></b><?php endif ?></a>
<?php endforeach; endforeach ?>
  </nav>
</aside>
