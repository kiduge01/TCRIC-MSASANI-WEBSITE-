<?php
/** The scripture of the day on a page of its own, so that a search for "Neno la Mungu la Leo" can open it. */
declare(strict_types=1);
require __DIR__ . '/includes/page.php';
$verse = scripture_today();
if (!$verse) {
    require __DIR__ . '/404.php';
    exit;
}
$other = lang() === 'sw' ? 'en' : 'sw'; // the verse stands on the page in both languages
$meta = ['title' => t('scripture_label'), 'seo_title' => t('word_seo_title'), 'image' => setting('home_scripture_image'),
    'description' => excerpt(t('word_seo_text') . ' ' . l($verse, 'reference') . ': ' . l($verse, 'text'))];
require __DIR__ . '/includes/header.php';
echo page_banner(t('scripture_label'));
?>
<section<?= part_tag('main') ?> class="verse dark"><div class="vbg"><?= img(setting('home_scripture_image'), '', '100vw') ?></div><div class="wrap">
  <blockquote><p><?= e(l($verse, 'text')) ?></p><cite><?= e(l($verse, 'reference')) ?></cite></blockquote>
  <?php if ($verse["text_$other"] !== ''): ?><blockquote class="second" lang="<?= $other ?>"><p><?= e($verse["text_$other"]) ?></p><cite><?= e($verse["reference_$other"]) ?></cite></blockquote><?php endif ?>
  <p class="btns"><?= btn(url('prayer'), t('prayer_share')) . btn(url('articles'), t('nav_articles'), 'ghost') ?></p>
</div></section>
<?php require __DIR__ . '/includes/footer.php';
