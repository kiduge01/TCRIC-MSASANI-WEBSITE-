<?php /** Special dates such as Christmas or a seminar, as cards above the timetable. $ahead = how many days ahead to look. $after = 7 leaves out the coming week, where the timetable below already shows them. */
$byId = array_column(rows('SELECT id, name_en, name_sw FROM services_timetable'), null, 'id');
$from = date('Y-m-d');
$start = date('Y-m-d', strtotime('+' . ($after ?? 0) . ' days'));
$until = date('Y-m-d', strtotime('+' . ($ahead ?? 400) . ' days'));
$soon = array_filter(special_dates(), static fn($x) => ($x['date_to'] ?: $x['date_from']) >= $from && $x['date_from'] <= $until && (empty($after) || $x['date_from'] >= $start));
if ($soon): ?>
<ul class="specials">
<?php foreach ($soon as $x): $normal = $byId[$x['service_id']] ?? null; ?>
  <li><?= icon('calendar') ?><div>
    <p class="sdate"><?= e(special_when($x)) ?></p>
    <h3><?= e(l($x, 'name')) ?></h3>
    <?php if ($x['kind'] === 'cancel'): ?><p class="stime off"><?= e($normal ? t('special_off', ['service' => l($normal, 'name')]) : t('special_all_off')) ?></p>
    <?php else: ?><p class="stime"><?= icon('clock') . e(($x['kind'] === 'change' && $normal ? l($normal, 'name') . ': ' : '') . service_time($x)) ?></p><?php endif ?>
    <?php if (l($x, 'note') !== ''): ?><p><?= nl2br(e(l($x, 'note'))) ?></p><?php endif ?>
  </div></li>
<?php endforeach ?>
</ul>
<?php endif ?>
