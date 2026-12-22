<?php
declare(strict_types=1);
require __DIR__ . '/includes/page.php';
$a = row('SELECT * FROM gallery_albums WHERE slug = ? AND is_active = 1', [get('slug')]) ?? not_found();
$pics = rows('SELECT * FROM gallery_images WHERE album_id = ? ORDER BY sort_order, id', [$a['id']]);
$title = l($a, 'title');
$meta = ['title' => $title, 'description' => excerpt(l($a, 'description') ?: $title), 'image' => $a['cover_image'] ?: ($pics[0]['image'] ?? '')];
require __DIR__ . '/includes/header.php';
echo page_banner($title, [t('gallery_title') => url('gallery')]);
?>
<section class="sec light"><div class="wrap"><?php if (l($a, 'description')): ?><p class="lead"><?= e(l($a, 'description')) ?></p><?php endif ?>
  <div class="masonry" data-lightbox data-close="<?= e(t('close')) ?>" data-prev="<?= e(t('previous')) ?>" data-next="<?= e(t('next')) ?>"><?php foreach ($pics as $i => $g): $cap = l($g, 'caption') ?: $title . ' ' . ($i + 1); ?><a href="<?= e(media_url($g['image'])) ?>" data-caption="<?= e(l($g, 'caption')) ?>"><?= img($g['image'], $cap, '(max-width:700px) 50vw, 400px') ?></a><?php endforeach ?></div>
</div></section>
<?php require __DIR__ . '/includes/footer.php';
