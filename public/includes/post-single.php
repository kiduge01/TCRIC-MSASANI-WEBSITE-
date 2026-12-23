<?php
/** Shared single page for News and Articles. Needs $table and $type. */
declare(strict_types=1);
$p = row("SELECT p.*, c.name_en AS cat_en, c.name_sw AS cat_sw, c.slug AS cat_slug FROM $table p LEFT JOIN categories c ON c.id = p.category_id WHERE p.slug = ? AND p.status = 'published' AND p.published_at <= NOW()", [get('slug')]) ?? not_found();
$title = l($p, 'title');
$body = l($p, 'body');
$isArticle = $table === 'articles';
$byPastor = $isArticle && (int) $p['by_pastor'] === 1;
$author = $isArticle ? ($byPastor ? setting('pastor_name') : ($p['author_name'] ?: setting('church_short'))) : setting('church_short');
$desc = $p['seo_description'] ?: excerpt(l($p, 'excerpt') ?: $body);
$more = rows("SELECT * FROM $table WHERE status = 'published' AND published_at <= NOW() AND id <> ? ORDER BY (category_id <=> ?) DESC, published_at DESC LIMIT 3", [$p['id'], $p['category_id']]);
$meta = ['title' => $p['seo_title'] ?: $title, 'description' => $desc, 'image' => $p['cover_image'], 'type' => 'article',
    'jsonld' => ['@context' => 'https://schema.org', '@type' => $isArticle ? 'Article' : 'NewsArticle', 'headline' => $title, 'description' => $desc, 'image' => abs_url(media_url($p['cover_image'])),
        'datePublished' => (new DateTimeImmutable($p['published_at']))->format('c'), 'dateModified' => (new DateTimeImmutable($p['updated_at']))->format('c'), 'author' => ['@type' => $byPastor ? 'Person' : 'Organization', 'name' => $author], 'publisher' => ['@type' => 'Organization', 'name' => setting('church_name')]]];
require ROOT . '/includes/header.php';
echo page_banner($title, [t("nav_$table") => url($table)]);
?>
<article class="sec light"><div class="wrap narrow">
  <?php if ($p['cover_image']): ?><div class="cover"><?= img($p['cover_image'], $title, '(max-width:900px) 100vw, 860px', '', true) ?></div><?php endif ?>
  <p class="meta postmeta"><?= icon('calendar') . e(format_date($p['published_at'])) ?><?php if ($p['cat_slug']): ?><a href="<?= e(url($table) . '?category=' . rawurlencode($p['cat_slug'])) ?>"><?= e(l($p, 'cat')) ?></a><?php endif ?><?php if ($isArticle): ?><span><?= icon('clock') . e(t('minutes_read', ['n' => reading_minutes($body)])) ?></span><span><?= e(t('written_by') . ' ' . $author) ?></span><?php endif ?></p>
  <div class="prose"><?= rich($body) ?></div>
  <?= share_buttons($title, abs_url("$table/" . $p['slug'])) ?>
  <?php if ($byPastor): ?><aside class="author"><div class="portrait arch"><?= pastor_photo('(max-width:700px) 90vw, 400px') ?></div><div><span><?= e(t('written_by')) ?></span><b><?= e($author) ?></b><p><?= e(setting_l('pastor_title') . ', ' . setting('church_name')) ?></p><p><?= btn(url('pastor'), t('about_pastor_link')) ?></p></div></aside><?php endif ?>
</div></article>
<?php if ($more && part('more')): ?><section<?= part_tag('more') ?> class="sec dark"><div class="wrap"><?= section_head(t("{$table}_label"), t('related')) ?><div class="grid3"><?php foreach ($more as $x) { echo post_card($x, $table); } ?></div></div></section><?php endif;
require ROOT . '/includes/footer.php';
