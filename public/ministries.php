<?php
declare(strict_types=1);
require __DIR__ . '/includes/page.php';
$list = with_draft('ministries', rows('SELECT * FROM ministries WHERE is_active = 1 ORDER BY sort_order, id'));
$meta = ['title' => t('nav_ministries'), 'description' => excerpt(t('ministries_intro'))];
require __DIR__ . '/includes/header.php';
echo page_banner(t('nav_ministries'));
?>
<section<?= part_tag('main') ?> class="sec light"><div class="wrap"><?= section_head(t('ministries_label'), t('ministries_title'), t('ministries_intro')) ?>
  <div class="grid3"><?php foreach ($list as $m): ?><article class="pcard tilt"><a href="<?= e(url('ministries/' . $m['slug'])) ?>"><?= img($m['image'], l($m, 'name'), '(max-width:700px) 100vw, 400px') ?><div class="over"><h3><?= e(l($m, 'name')) ?></h3><p><?= e(l($m, 'summary')) ?></p></div></a></article><?php endforeach ?></div>
</div></section>
<?php require __DIR__ . '/includes/footer.php';
