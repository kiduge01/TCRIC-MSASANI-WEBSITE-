<?php
/** How to install the website as an app. */
declare(strict_types=1);
require_once __DIR__ . '/includes/page.php';
$meta = ['title' => t('nav_app'), 'description' => t('app_intro')];
require __DIR__ . '/includes/header.php';
echo page_banner(t('nav_app'));
?>
<section class="sec light"><div class="wrap">
  <p class="notice ok" data-installed hidden><?= e(t('app_installed')) ?></p>
  <div data-install><?php require __DIR__ . '/includes/app-invite.php' ?></div>
</div></section>
<section class="sec dark" id="steps"><div class="wrap"><?= section_head(t('app_steps_title'), t('app_how')) ?>
  <div class="grid3 devices"><?php foreach (['android', 'iphone', 'computer'] as $d): ?><article class="gcard glass" data-device="<?= $d ?>"><h3><?= e(t("app_$d")) ?></h3><ol><?php foreach (array_filter(array_map('trim', explode("\n", t("app_{$d}_steps")))) as $s): ?><li><?= e($s) ?></li><?php endforeach ?></ol></article><?php endforeach ?></div>
  <p class="after"><?= e(t('app_inside')) ?></p>
</div></section>
<?php require __DIR__ . '/includes/footer.php';
