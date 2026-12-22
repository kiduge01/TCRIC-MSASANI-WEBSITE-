<?php /** The services of the coming seven days as cards, with today marked and special dates applied. Set $full = true to include descriptions. */
$today = (int) date('N'); ?>
<ul class="week<?= empty($full) ? '' : ' full' ?>">
<?php foreach (services_week() as $d => [$day, $list]): $held = array_filter($list, static fn($s) => !$s['off']); $isSpecial = (bool) array_filter(array_column($list, 'special')); ?>
  <li class="day<?= $d === $today ? ' today' : '' ?><?= count($held) > 1 ? ' wide' : '' ?><?= $isSpecial ? ' special' : '' ?>">
    <p class="dname"><span><?= e(day_name($d)) ?><?php if ($isSpecial): ?> <small><?= e(format_date($day, false)) ?></small><?php endif ?></span><?php if ($d === $today): ?> <span class="badge"><?= e(t('today')) ?></span><?php elseif ($isSpecial): ?> <span class="badge"><?= e(t('special_badge')) ?></span><?php endif ?></p>
    <?php foreach ($held as $s): ?><div class="svc"><h3><?= e(l($s, 'name')) ?></h3><p class="stime"><?= icon('clock') ?><?php if ($to = safe_link($s['link'] ?? '')): ?><a href="<?= e($to) ?>"><?= e(service_time($s)) ?></a><?php else: ?><?= e(service_time($s)) ?><?php endif ?></p><?php
        if ($s['special'] && $s['id']): ?><p class="snote"><?= e(t('special_changed', ['reason' => l($s['special'], 'name')])) ?></p><?php endif;
        if (!empty($full) && l($s, 'description') !== ''): ?><p><?= e(l($s, 'description')) ?></p><?php endif ?></div><?php endforeach ?>
    <?php foreach ($list as $s): if ($s['off']): ?><p class="soff"><?= e(t('special_off', ['service' => l($s, 'name')])) ?></p><?php endif; endforeach ?>
  </li>
<?php endforeach ?>
</ul>
