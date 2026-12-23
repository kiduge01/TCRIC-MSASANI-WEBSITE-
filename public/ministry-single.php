<?php
declare(strict_types=1);
require __DIR__ . '/includes/page.php';
$m = with_draft('ministries', rows('SELECT * FROM ministries WHERE slug = ? AND is_active = 1', [get('slug')]))[0] ?? not_found();
$others = rows('SELECT * FROM ministries WHERE is_active = 1 AND id <> ? ORDER BY sort_order LIMIT 3', [$m['id']]);
$zones = $m['slug'] === 'zones' ? zones() : [];
$name = l($m, 'name');
[$lead, $verse, $source, $more] = split_quote(l(['_box' => null] + $m, 'body')); // the quotation gets its own band, the rest follows below it
if ($box = $m['_box'] ?? '') { // one text shown in three places
    [$lead, $verse, $more] = array_map(static fn($x) => mark("$box-body", $x), [$lead, $verse, $more]);
}
$join = btn(whatsapp_url(t('ministry_join_msg', ['name' => $name])), t('ministry_join'));
$meta = ['title' => $name, 'description' => l($m, 'summary'), 'image' => $m['image']];
require __DIR__ . '/includes/header.php';
echo page_banner($name, [t('nav_ministries') => url('ministries')]);
?>
<section<?= part_tag('main') ?> class="sec light"><div class="wrap split">
  <div class="portrait arch tilt"><?= img($m['image'], $name, '(max-width:900px) 90vw, 480px') ?></div>
  <div><?= section_head(t('ministries_label'), l($m, 'summary')) ?><div class="prose"><?= rich($lead) ?></div>
  <?php if ($m['leader_name']): ?><p class="leader"><?= icon('users') ?><span><?= e(t('ministry_leader')) ?><b><?= e($m['leader_name']) ?></b></span></p><?php endif ?>
  <p class="btns"><?= $join ?></p></div>
</div></section>
<?php if ($verse !== '' && part('verse')): ?><section<?= part_tag('verse') ?> class="verse dark mverse"><div class="wrap"><blockquote><p><?= e($verse) ?></p><?php if ($source !== ''): ?><cite><?= e($source) ?></cite><?php endif ?></blockquote></div></section><?php endif ?>
<?php if (trim($more) !== '' && part('more')): ?><section<?= part_tag('more') ?> class="sec light"><div class="wrap narrow"><div class="prose mmore"><?= rich($more) ?></div><p class="btns"><?= $join ?></p></div></section><?php endif ?>
<?php if ($zones): ?><section<?= part_tag('zones') ?> class="sec dark" id="zones"><div class="wrap"><?= section_head(t('zones_label'), t('zones_title'), t('zones_intro')) ?><?php require __DIR__ . '/includes/zones.php' ?></div></section><?php endif ?>
<?php if ($others && part('others')): ?><section<?= part_tag('others') ?> class="sec <?= $zones ? 'light' : 'dark' ?>"><div class="wrap"><?= section_head(t('ministries_label'), t('ministry_other')) ?><div class="grid3"><?php foreach ($others as $o): ?><article class="pcard tilt"><a href="<?= e(url('ministries/' . $o['slug'])) ?>"><?= img($o['image'], l($o, 'name'), '(max-width:700px) 100vw, 400px') ?><div class="over"><h3><?= e(l($o, 'name')) ?></h3><p><?= e(l($o, 'summary')) ?></p></div></a></article><?php endforeach ?></div></div></section><?php endif ?>
<?php require __DIR__ . '/includes/footer.php';
