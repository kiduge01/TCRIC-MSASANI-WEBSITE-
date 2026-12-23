<?php
declare(strict_types=1);
require __DIR__ . '/includes/page.php';
$s = row("SELECT * FROM sermons WHERE slug = ? AND status = 'published'", [get('slug')]) ?? not_found();
$more = rows("SELECT * FROM sermons WHERE status = 'published' AND id <> ? ORDER BY (series = ? AND series <> '') DESC, sermon_date DESC LIMIT 3", [$s['id'], $s['series']]);
$title = l($s, 'title');
$desc = excerpt(l($s, 'description') ?: $title);
$meta = ['title' => $title, 'description' => $desc, 'image' => youtube_thumb($s['youtube_url']), 'type' => 'video.other',
    'jsonld' => ['@context' => 'https://schema.org', '@type' => 'VideoObject', 'name' => $title, 'description' => $desc, 'thumbnailUrl' => youtube_thumb($s['youtube_url']), 'uploadDate' => $s['sermon_date'] . 'T00:00:00+03:00', 'embedUrl' => 'https://www.youtube.com/embed/' . youtube_id($s['youtube_url'])]];
require __DIR__ . '/includes/header.php';
echo page_banner($title, [t('nav_sermons') => url('sermons')]);
?>
<section class="sec light"><div class="wrap narrow"><?= video($s) ?>
  <dl class="facts"><div><dt><?= icon('calendar') ?></dt><dd><?= e(format_date($s['sermon_date'])) ?></dd></div><?php if ($s['preacher']): ?><div><dt><?= e(t('sermon_preacher')) ?></dt><dd><?= e($s['preacher']) ?></dd></div><?php endif ?><?php if ($s['series']): ?><div><dt><?= e(t('sermon_series')) ?></dt><dd><a href="<?= e(url('sermons') . '?series=' . rawurlencode($s['series'])) ?>"><?= e($s['series']) ?></a></dd></div><?php endif ?></dl>
  <div class="prose"><p><?= nl2br(e(l($s, 'description'))) ?></p></div><?= share_buttons($title, abs_url('sermons/' . $s['slug'])) ?>
</div></section>
<?php if ($more && part('more')): ?><section<?= part_tag('more') ?> class="sec dark"><div class="wrap"><?= section_head(t('nav_sermons'), t('sermon_more')) ?><div class="grid3"><?php foreach ($more as $x) { echo sermon_card($x); } ?></div></div></section><?php endif;
require __DIR__ . '/includes/footer.php';
