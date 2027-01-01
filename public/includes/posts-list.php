<?php
/** Shared list page for News and Articles. Needs $table ('news'|'articles') and $type ('news'|'article'). */
declare(strict_types=1);
$where = "p.status = 'published' AND p.published_at <= NOW()";
$args = [];
$cat = get('category') !== '' ? row('SELECT * FROM categories WHERE type = ? AND slug = ?', [$type, get('category')]) : null;
if ($cat) { $where .= ' AND p.category_id = ?'; $args[] = (int) $cat['id']; }
$term = get('q', 80);
if ($term !== '') { $where .= ' AND (p.title_en LIKE ? OR p.title_sw LIKE ? OR p.body_en LIKE ? OR p.body_sw LIKE ?)'; array_push($args, ...array_fill(0, 4, like($term))); }
$per = 9;
$page = max(1, (int) get('page'));
$total = (int) val("SELECT COUNT(*) FROM $table p WHERE $where", $args);
$list = rows("SELECT p.* FROM $table p WHERE $where ORDER BY p.published_at DESC, p.id DESC LIMIT ? OFFSET ?", [...$args, $per, ($page - 1) * $per]);
$cats = rows("SELECT c.* FROM categories c WHERE c.type = ? AND EXISTS (SELECT 1 FROM $table p WHERE p.category_id = c.id AND p.status = 'published' AND p.published_at <= NOW()) ORDER BY c.name_en", [$type]);
$meta = ['title' => $cat ? l($cat, 'name') : t("nav_$table"), 'description' => excerpt(t("{$table}_intro"))];
require ROOT . '/includes/header.php';
echo page_banner(t("nav_$table"));
?>
<section<?= part_tag('main') ?> class="sec light"><div class="wrap"><?= section_head(t("{$table}_label"), t("{$table}_title"), t("{$table}_intro")) ?>
  <div class="listbar"><nav class="chips" aria-label="<?= e(t('category')) ?>"><a href="<?= e(url($table)) ?>"<?= $cat ? '' : ' aria-current="true"' ?>><?= e(t("{$table}_all")) ?></a><?php foreach ($cats as $c): ?><a href="<?= e(url($table) . '?category=' . rawurlencode($c['slug'])) ?>"<?= $cat && $cat['id'] === $c['id'] ? ' aria-current="true"' : '' ?>><?= e(l($c, 'name')) ?></a><?php endforeach ?></nav>
  <form class="pillform" method="get" role="search"><label class="sr" for="pq"><?= e(t('search')) ?></label><input id="pq" type="search" name="q" value="<?= e($term) ?>" placeholder="<?= e(t('search')) ?>"><button type="submit" aria-label="<?= e(t('search')) ?>"><?= icon('search') ?></button></form></div>
  <?php if ($list): ?><div class="grid3"><?php foreach ($list as $p) { echo post_card($p, $table); } ?></div><?= pagination($total, $per, $page) ?>
  <?php else: ?><?= empty_note($term !== '' ? t('search_none', ['q' => $term]) : t("{$table}_none")) ?><?php endif ?>
</div></section>
<?php require ROOT . '/includes/footer.php';
