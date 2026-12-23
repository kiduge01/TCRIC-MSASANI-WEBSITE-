<?php
declare(strict_types=1);
require __DIR__ . '/includes/page.php';
$pages = page_texts();
$pg = static fn(string $s): array => $pages[$s] ?? ['title_en' => '', 'title_sw' => '', 'body_en' => '', 'body_sw' => '', 'image' => ''];
$meta = ['title' => t('about_title'), 'seo_title' => t('about_seo_title'), 'description' => t('about_seo_text'), 'image' => $pg('history')['image']];
require __DIR__ . '/includes/header.php';
echo page_banner(t('about_title'));
?>
<section<?= part_tag('main') ?> class="sec light"><div class="wrap split">
  <div><?= section_head(t('about_label'), l($pg('history'), 'title')) ?><div class="prose"><?= rich(l($pg('history'), 'body')) ?></div>
    <div class="sign"><?= btn(url('pastor'), t('about_pastor_link')) ?><div class="who"><div><b><?= e(setting('pastor_name')) ?></b><span><?= e(setting_l('pastor_title')) ?></span></div></div></div></div>
  <div class="portrait arch tilt"><?= $pg('history')['image'] ? img($pg('history')['image'], l($pg('history'), 'title'), '(max-width:900px) 90vw, 520px') : pastor_photo('(max-width:900px) 90vw, 520px') ?></div>
</div></section>
<?php if (part('values')): ?><section<?= part_tag('values') ?> class="sec dark"><div class="wrap">
  <?= section_head(t('about_values_label'), t('about_values_title'), '', '', true) ?>
  <div class="grid2"><?php foreach (['vision' => 'eye', 'mission' => 'send'] as $s => $ic): if (!part($s)) { continue; } ?><article<?= part_tag($s) ?> class="gcard glass tilt"><?= icon($ic) ?><h3><?= e(l($pg($s), 'title')) ?></h3><div class="prose"><?= rich(l($pg($s), 'body')) ?></div></article><?php endforeach ?></div>
</div></section><?php endif ?>
<?php if (part('beliefs')): ?><section<?= part_tag('beliefs') ?> class="sec light" id="beliefs" data-nosnippet><div class="wrap split top">
  <div class="sticky"><a href="<?= e(url('misingi-ya-imani')) ?>" class="whole"><?= section_head(t('about_beliefs_label'), l($pg('beliefs'), 'title')) ?></a><?php if ($pg('beliefs')['image']): ?><div class="arch beliefpic"><?= img($pg('beliefs')['image'], '', '(max-width:900px) 90vw, 420px') ?></div><?php endif ?></div>
  <div class="prose beliefs"><?= fold(l($pg('beliefs'), 'body')) ?></div>
</div></section><?php endif ?>
<?php if (part('tag')): ?><section<?= part_tag('tag') ?> class="sec dark" id="tag"><div class="wrap narrow<?= $pg('tag')['image'] ? ' withlogo' : '' ?>">
  <?php if ($pg('tag')['image']): ?><div class="taglogo"><?= img($pg('tag')['image'], 'Tanzania Assemblies of God', '220px') ?></div><?php endif ?>
  <div><?= section_head(setting_l('affiliation') ?: t('about_tag_label'), l($pg('tag'), 'title')) ?><div class="prose"><?= rich(l($pg('tag'), 'body')) ?></div></div>
</div></section><?php endif ?>
<?php require __DIR__ . '/includes/footer.php';
