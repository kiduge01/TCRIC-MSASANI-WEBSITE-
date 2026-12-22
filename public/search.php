<?php
declare(strict_types=1);
require __DIR__ . '/includes/page.php';
$term = get('q', 80);
$found = [];
if (mb_strlen($term) >= 2) {
    $sources = [ // label => [table, columns to search, condition, order, address]
        'nav_sermons'  => ['sermons', 'title_en title_sw preacher series description_en description_sw', "status = 'published'", 'sermon_date DESC', static fn($r) => 'sermons/' . $r['slug']],
        'nav_news'     => ['news', 'title_en title_sw excerpt_en excerpt_sw body_en body_sw', "status = 'published' AND published_at <= NOW()", 'published_at DESC', static fn($r) => 'news/' . $r['slug']],
        'nav_articles' => ['articles', 'title_en title_sw excerpt_en excerpt_sw body_en body_sw', "status = 'published' AND published_at <= NOW()", 'published_at DESC', static fn($r) => 'articles/' . $r['slug']],
        'nav_books'    => ['books', 'title_en title_sw author description_en description_sw', 'is_active = 1', 'sort_order', static fn($r) => 'books#book-' . $r['id']],
        'nav_events'   => ['events', 'title_en title_sw venue description_en description_sw', "status = 'published'", 'starts_at DESC', static fn($r) => 'events/' . $r['slug']],
    ];
    foreach ($sources as $label => [$table, $cols, $cond, $order, $link]) {
        $cols = explode(' ', $cols);
        $hits = rows("SELECT * FROM $table WHERE $cond AND (" . implode(' OR ', array_map(static fn($c) => "$c LIKE ?", $cols)) . ") ORDER BY $order LIMIT 12", array_fill(0, count($cols), like($term)));
        if ($hits) {
            $found[$label] = array_map(static fn($r) => [l($r, 'title'), $link($r), excerpt(l($r, 'excerpt') ?: l($r, 'body') ?: l($r, 'description'), 160)], $hits);
        }
    }
}
$meta = ['title' => t('search_title'), 'noindex' => true];
require __DIR__ . '/includes/header.php';
echo page_banner(t('search_title'));
?>
<section class="sec light"><div class="wrap narrow">
  <form class="pillform big" method="get" role="search"><label class="sr" for="sq"><?= e(t('search')) ?></label><input id="sq" type="search" name="q" value="<?= e($term) ?>" minlength="2" required placeholder="<?= e(t('search_hint')) ?>"><button type="submit" aria-label="<?= e(t('search')) ?>"><?= icon('search') ?></button></form>
  <?php if ($found): ?><h2 class="sr"><?= e(t('search_results', ['q' => $term])) ?></h2><?php foreach ($found as $label => $hits): ?><h3 class="shead3"><?= e(t($label)) ?></h3><ul class="results"><?php foreach ($hits as [$ti, $to, $ex]): ?><li><a href="<?= e(url($to)) ?>"><b><?= e($ti) ?></b><span><?= e($ex) ?></span></a></li><?php endforeach ?></ul><?php endforeach ?>
  <?php else: ?><?= empty_note($term === '' ? t('search_start') : t('search_none', ['q' => $term])) ?><?php endif ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php';
