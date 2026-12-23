<?php /** Phone, WhatsApp and address cards with the map underneath. */ ?>
<?php if (part('cards')): ?><div class="ccards"<?= part_tag('cards') ?>>
  <a class="ccard" href="<?= e(phone_href()) ?>"><?= icon('phone') ?><h3><?= e(t('call_us')) ?></h3><b><?= e(setting('phone')) ?></b></a>
  <a class="ccard" href="<?= e(whatsapp_url(t('contact_wa_msg'))) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?><h3><?= e(t('whatsapp_us')) ?></h3><b><?= e(setting('phone')) ?></b></a>
  <?php if (setting('email')): ?><a class="ccard" href="mailto:<?= e(setting('email')) ?>"><?= icon('mail') ?><h3><?= e(t('email_us')) ?></h3><b><?= e(setting('email')) ?></b></a><?php endif ?>
  <a class="ccard" href="<?= e(safe_link(setting('map_link'))) ?>" target="_blank" rel="noopener"><?= icon('pin') ?><h3><?= e(t('visit_us')) ?></h3><b><?= e(setting_l('address')) ?></b></a>
</div><?php endif ?>
<?php if (part('map') && ($src = map_src())): ?><div class="map"<?= part_tag('map') ?>><iframe src="<?= e($src) ?>" title="<?= e(t('map_title')) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div><?php endif ?>
