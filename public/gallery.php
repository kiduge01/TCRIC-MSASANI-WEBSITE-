<?php
declare(strict_types=1);
require __DIR__ . '/includes/page.php';
$list = rows('SELECT a.*, COUNT(g.id) AS n, MIN(g.image) AS first_image FROM gallery_albums a LEFT JOIN gallery_images g ON g.album_id = a.id WHERE a.is_active = 1 GROUP BY a.id ORDER BY a.album_date IS NULL, a.album_date DESC, a.id');
$meta = ['title' => t('gallery_title'), 'description' => t('gallery_heading'), 'noindex' => !$list];
require __DIR__ . '/includes/header.php';
echo page_banner(t('gallery_title'));
?>
<section<?= part_tag('main') ?> class="sec light"><div class="wrap"><?= section_head(t('gallery_label'), t('gallery_heading')) ?><?php if ($list): ?><div class="grid3"><?php foreach ($list as $a): ?><article class="pcard tilt"><a href="<?= e(url('gallery/' . $a['slug'])) ?>"><?= img($a['cover_image'] ?: $a['first_image'], l($a, 'title'), '(max-width:700px) 100vw, 400px') ?><div class="over"><p class="meta"><?= e(t('photos_n', ['n' => $a['n']])) ?></p><h3><?= e(l($a, 'title')) ?></h3></div></a></article><?php endforeach ?></div><?php else: ?><?= empty_note(t('gallery_none')) ?><?php endif ?></div></section>
<?php require __DIR__ . '/includes/footer.php';
