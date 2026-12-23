<?php
/** What we believe, on a page of its own, so that a search for "Misingi 16 ya imani" can open it. The same text stands on the About page. */
declare(strict_types=1);
require __DIR__ . '/includes/page.php';
$beliefs = page_texts()['beliefs'] ?? null;
if (!$beliefs || l($beliefs, 'body') === '' || !part('beliefs', 'about')) { // hidden on the About page: hidden here too
    require __DIR__ . '/404.php';
    exit;
}
$meta = ['title' => l($beliefs, 'title'), 'seo_title' => t('beliefs_seo_title'), 'description' => t('beliefs_seo_text'), 'image' => $beliefs['image']];
require __DIR__ . '/includes/header.php';
echo page_banner(l($beliefs, 'title'), [t('nav_about_us') => url('about')]);
?>
<section<?= part_tag('main') ?> class="sec light"><div class="wrap narrow">
  <p class="pill"><?= e(t('about_beliefs_label')) ?></p>
  <div class="prose beliefs"><?= fold(l($beliefs, 'body')) ?></div>
</div></section>
<?php require __DIR__ . '/includes/footer.php';
