<?php
declare(strict_types=1);
require __DIR__ . '/includes/page.php';
$team = with_draft('leaders', rows('SELECT * FROM leaders WHERE is_active = 1 ORDER BY sort_order, id'));
$meta = ['title' => t('leaders_title'), 'description' => excerpt(setting_l('pastor_bio')), 'image' => setting('pastor_photo'),
    'jsonld' => ['@context' => 'https://schema.org', '@type' => 'Person', 'name' => setting('pastor_name'), 'jobTitle' => setting('pastor_title_en'), 'worksFor' => ['@type' => 'Church', 'name' => setting('church_name')]]];
require __DIR__ . '/includes/header.php';
echo page_banner(t('leaders_title'));
?>
<section<?= part_tag('main') ?> class="sec light"><div class="wrap split">
  <div class="portrait arch tilt"><?= pastor_photo('(max-width:900px) 90vw, 480px') ?></div>
  <div><?= section_head(setting_l('pastor_title'), setting('pastor_name')) ?><div class="prose"><?= rich(setting_l('pastor_bio')) ?></div>
  <blockquote class="quote"><?php foreach (array_filter(array_map('trim', explode("\n", setting_l('pastor_welcome')))) as $p): ?><p><?= e($p) ?></p><?php endforeach ?></blockquote>
  <p class="btns"><?= btn(url('sermons'), t('nav_sermons')) . btn(url('appointment'), t('appt_ask'), 'ghost') ?></p></div>
</div></section>
<?php if ($team && part('leaders')): ?>
<section<?= part_tag('leaders') ?> class="sec dark"><div class="wrap"><?= section_head(t('leaders_label'), t('leaders_team'), '', '', true) ?>
  <div class="grid4"><?php foreach ($team as $m): ?><article class="lcard tilt"><?= img($m['photo'], $m['name'], '(max-width:700px) 90vw, 300px') ?><div class="over"><h3><?= e($m['name']) ?></h3><p><?= e(l($m, 'role')) ?></p></div><?php if (l($m, 'bio')): ?><p class="bio"><?= nl2br(e(l($m, 'bio'))) ?></p><?php endif ?></article><?php endforeach ?></div>
</div></section>
<?php endif;
require __DIR__ . '/includes/footer.php';
