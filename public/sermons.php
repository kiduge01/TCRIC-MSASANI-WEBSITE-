<?php
declare(strict_types=1);
require __DIR__ . '/includes/page.php';
$where = ["status = 'published'"];
$args = [];
foreach (['series' => 'series', 'preacher' => 'preacher'] as $k => $col) {
    if (get($k) !== '') { $where[] = "$col = ?"; $args[] = get($k); }
}
if (preg_match('/^\d{4}-\d{2}$/', get('month'))) { $where[] = "DATE_FORMAT(sermon_date, '%Y-%m') = ?"; $args[] = get('month'); }
$w = implode(' AND ', $where);
$per = 9;
$page = max(1, (int) get('page'));
$total = (int) val("SELECT COUNT(*) FROM sermons WHERE $w", $args);
$list = rows("SELECT * FROM sermons WHERE $w ORDER BY sermon_date DESC, id DESC LIMIT ? OFFSET ?", [...$args, $per, ($page - 1) * $per]);
$opts = static fn(string $c): array => q("SELECT DISTINCT $c FROM sermons WHERE status = 'published' AND $c <> '' ORDER BY $c")->fetchAll(PDO::FETCH_COLUMN);
$months = q("SELECT DISTINCT DATE_FORMAT(sermon_date, '%Y-%m') AS m FROM sermons WHERE status = 'published' ORDER BY m DESC")->fetchAll(PDO::FETCH_COLUMN);
$meta = ['title' => t('nav_sermons'), 'description' => excerpt(t('sermon_intro'))];
require __DIR__ . '/includes/header.php';
echo page_banner(t('nav_sermons'));
$select = static function (string $name, string $label, array $values, ?callable $text = null): string {
    if (!$values) { return ''; }
    $o = '<div class="field"><label for="s-' . $name . '">' . e($label) . '</label><select id="s-' . $name . '" name="' . $name . '"><option value="">' . e(t('all')) . '</option>';
    foreach ($values as $v) { $o .= '<option value="' . e($v) . '"' . (get($name) === $v ? ' selected' : '') . '>' . e($text ? $text($v) : $v) . '</option>'; }
    return $o . '</select></div>';
};
?>
<?php if (part('live')): ?><section<?= part_tag('live') ?> class="cta dark live"><div class="vbg"><?= img(setting('live_image'), '', '100vw') ?></div><div class="wrap"><?= section_head(t('sermon_label'), t('live_title')) ?><p class="lead"><?= e(t('live_text')) ?></p><p class="btns"><?= btn(safe_link(setting('social_youtube')), t('sermon_channel')) ?></p></div></section><?php endif ?>
<section<?= part_tag('main') ?> class="sec light"><div class="wrap"><?= section_head(t('nav_sermons'), t('sermon_title'), t('sermon_intro')) ?>
  <form class="filters" method="get"><?= $select('series', t('sermon_series'), $opts('series')) . $select('preacher', t('sermon_preacher'), $opts('preacher')) . $select('month', t('sermon_date'), $months, static fn($m) => t('month_' . (int) substr($m, 5)) . ' ' . substr($m, 0, 4)) ?><button class="btn" type="submit"><span><?= e(t('filter')) ?></span></button><?php if ($args): ?><a class="tlink" href="<?= e(url('sermons')) ?>"><?= e(t('clear')) ?></a><?php endif ?></form>
  <?php if ($list): ?><div class="grid3"><?php foreach ($list as $s) { echo sermon_card($s); } ?></div><?= pagination($total, $per, $page) ?><?php else: ?><?= empty_note(t('sermon_none')) ?><?php endif ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php';
