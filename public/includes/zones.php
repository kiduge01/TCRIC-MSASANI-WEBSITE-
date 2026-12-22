<?php /** The zones as cards: place, time, and the ushers to call. A zone without ushers sends the visitor to the church office. Needs $zones. */ ?>
<ul class="zones">
<?php foreach ($zones as $z): $ask = t('zone_ask_msg', ['zone' => $z['name'], 'place' => $z['place']]); ?>
  <li class="zone">
    <h3><?= e($z['name']) ?></h3>
    <?php if ($z['place'] !== ''): ?><p class="zline"><?= icon('pin') . e($z['place']) ?></p><?php endif ?>
    <?php if ($z['start_time']): ?><p class="zline"><?= icon('clock') . e(day_name(4) . ', ' . service_time($z)) ?></p><?php endif ?>
    <?php foreach ($z['ushers'] ?? [] as $u): ?><div class="usher"><p><small><?= e(t('zone_usher')) ?></small><b><?= e($u['name']) ?></b></p>
      <?php if ($u['phone'] !== ''): ?><p class="ucall"><a href="<?= e(phone_href($u['phone'])) ?>"><?= icon('phone') . e($u['phone']) ?></a><a href="<?= e(whatsapp_url($ask, $u['phone'])) ?>" target="_blank" rel="noopener" aria-label="WhatsApp, <?= e($u['name']) ?>"><?= icon('whatsapp') ?></a></p><?php endif ?></div>
    <?php endforeach ?>
    <?php if (!array_filter(array_column($z['ushers'] ?? [], 'phone'))): ?><p class="ucall office"><a href="<?= e(whatsapp_url($ask)) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') . e(t('zone_office')) ?></a></p><?php endif ?>
  </li>
<?php endforeach ?>
</ul>
