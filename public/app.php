<?php
/** How to install the website as an app. */
declare(strict_types=1);
require_once __DIR__ . '/includes/page.php';
$meta = ['title' => t('nav_app'), 'description' => excerpt(t('app_intro'))];
require __DIR__ . '/includes/header.php';
echo page_banner(t('nav_app'));
?>
<section<?= part_tag('main') ?> class="sec light"><div class="wrap">
  <p class="notice ok" data-installed hidden><?= e(t('app_installed')) ?></p>
  <div data-install><?php require __DIR__ . '/includes/app-invite.php' ?></div>
</div></section>
<?php if (part('steps')): ?><section<?= part_tag('steps') ?> class="sec dark" id="steps"><div class="wrap"><?= section_head(t('app_steps_title'), t('app_how')) ?>
  <div class="grid3 devices"><?php foreach (APP_DEVICES as $d): ?><article class="gcard glass" data-device="<?= $d ?>"><h3><?= e(t("app_$d")) ?></h3><?= app_steps($d) ?></article><?php endforeach ?></div>
  <p class="after"><?= e(t('app_inside')) ?></p>
</div></section><?php endif ?>
<?php if (part('share')): ?><section<?= part_tag('share') ?> class="sec light tight"><div class="wrap narrow"><?= app_share() ?>
</div></section><?php endif ?>
<?php require __DIR__ . '/includes/footer.php';
