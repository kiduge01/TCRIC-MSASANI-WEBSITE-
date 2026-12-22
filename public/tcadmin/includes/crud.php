<?php
/** List, add, edit and delete for one table, driven by the module description in $mod. */
declare(strict_types=1);
$table = $mod['table'];
$tq = ident($table);
$fixed = !empty($mod['fixed']); // fixed = rows can be edited but not added or deleted
$row = $id ? row("SELECT * FROM $tq WHERE id = ?", [$id]) : null;
if ($id && !$row) {
    flash('That item no longer exists.', 'bad');
    redirect(admin_url($m));
}
$name = static fn(array $r): string => (string) ($r[$mod['name']] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($act === 'delete' && $row && !$fixed) {
        q("DELETE FROM $tq WHERE id = ?", [$id]);
        log_activity('deleted', $m, $id, $name($row));
        flash($mod['singular'] . ' deleted.');
        redirect(admin_url($m));
    }
    if ($act === 'edit' && isset($_POST['extra'], $mod['extra_save']) && $row) {
        $mod['extra_save']($row);
        redirect(admin_url($m, ['a' => 'edit', 'id' => $id]));
    }
    if ($act === 'edit' && ($row || !$fixed)) {
        [$data, $bad] = read_fields($mod['fields'], $row ?? []);
        if (isset($mod['check'])) {
            $bad = array_merge($bad, $mod['check']($data));
        }
        if (!$bad) {
            if (isset($mod['fields']['slug'])) {
                $scope = array_intersect_key($data, array_flip($mod['slug_scope'] ?? []));
                $data['slug'] = unique_slug($table, slugify($data['slug'] ?: $name($data)), $id, $scope);
            }
            if ($row) {
                update($table, $data, $id);
            } else {
                $id = insert($table, $data);
            }
            log_activity($row ? 'updated' : 'created', $m, $id, $name($data));
            flash($mod['singular'] . ' saved.');
            $stay = isset($_POST['stay']) || (!$row && isset($mod['extra']));
            redirect($stay ? admin_url($m, ['a' => 'edit', 'id' => $id]) : admin_url($m));
        }
        flash(implode(' ', $bad), 'bad');
        $row = $data + ($row ?? []); // keep what was typed
    }
}

if ($act === 'edit' && ($id || !$fixed)) {
    $pageTitle = $id ? 'Edit: ' . mb_strimwidth($name($row), 0, 60, '…') : 'Add ' . lcfirst($mod['singular']);
    require __DIR__ . '/admin-header.php';
    $view = $id && isset($mod['view']) ? $mod['view']($row) : '';
    echo '<p class="crumb"><a href="' . e(admin_url($m)) . '">Back to ' . e(lcfirst($mod['title'])) . '</a>' . ($view ? ' <a href="' . e(url($view)) . '" target="_blank" rel="noopener">See it on the website</a>' : '') . '</p>'
        . '<form class="card fields" method="post" enctype="multipart/form-data" action="' . e(admin_url($m, ['a' => 'edit'] + ($id ? ['id' => $id] : []))) . '">' . csrf_field();
    foreach ($mod['fields'] as $k => $f) {
        echo draw_field($k, $f, $row ?? []);
    }
    echo '<div class="savebar"><button class="b">Save</button><button class="b ghost" name="stay" value="1">Save and keep editing</button></div></form>';
    if ($id && isset($mod['extra'])) {
        echo $mod['extra']($row);
    }
    require __DIR__ . '/admin-footer.php';
    exit;
}

$term = get('q', 80);
$where = '';
$args = [];
if ($term !== '' && !empty($mod['search'])) {
    $where = 'WHERE ' . implode(' OR ', array_map(static fn($c) => ident($c) . ' LIKE ?', $mod['search']));
    $args = array_fill(0, count($mod['search']), like($term));
}
$per = 25;
$page = max(1, (int) get('page'));
$total = (int) val("SELECT COUNT(*) FROM $tq $where", $args);
$list = rows("SELECT * FROM $tq $where ORDER BY {$mod['order']} LIMIT ? OFFSET ?", [...$args, $per, ($page - 1) * $per]);

/** One table cell. */
$cell = static function (array $r, string $col, array $x, string $edit): string {
    $v = (string) ($r[$col] ?? '');
    return match ($x[1] ?? 'text') {
        'image'    => $v !== '' ? '<img class="th" src="' . e(thumb_url($v)) . '" alt="" loading="lazy">' : '<span class="th"></span>',
        'link'     => '<a href="' . e($edit) . '"><b>' . e($v) . '</b></a>',
        'yes'      => '<span class="tag ' . ($v ? 'on' : '') . '">' . ($v ? 'Yes' : 'No') . '</span>',
        'status'   => '<span class="tag ' . ($v === 'published' ? 'on' : '') . '">' . e(ucfirst($v)) . '</span>',
        'date'     => $v !== '' ? date('j M Y', strtotime($v)) : '',
        'datetime' => $v !== '' ? date('j M Y, H:i', strtotime($v)) : '',
        'fn'       => e($x[2]($r)),
        default    => e(mb_strimwidth($v, 0, 80, '…')),
    };
};
$pageTitle = $mod['title'];
require __DIR__ . '/admin-header.php';
if (isset($mod['intro'])) {
    echo '<p class="intro">' . e($mod['intro']) . '</p>';
}
?>
<div class="bar"><?php if (!$fixed): ?><a class="b" href="<?= e(admin_url($m, ['a' => 'edit'])) ?>"><?= icon('plus') ?>Add <?= e(lcfirst($mod['singular'])) ?></a><?php endif ?>
<?php if (!empty($mod['search'])): ?><form method="get"><input type="hidden" name="m" value="<?= e($m) ?>"><input type="search" name="q" value="<?= e($term) ?>" placeholder="Search" aria-label="Search"><button class="b ghost">Search</button></form><?php endif ?></div>
<?php if (!$list): ?>
<p class="card"><?= $term !== '' ? 'Nothing matches "' . e($term) . '".' : 'Nothing here yet.' ?></p>
<?php else: ?>
<div class="card table"><table><thead><tr><?php foreach ($mod['list'] as $x): ?><th><?= e($x[0]) ?></th><?php endforeach ?><th><span class="sr">Actions</span></th></tr></thead><tbody>
<?php foreach ($list as $r): $edit = admin_url($m, ['a' => 'edit', 'id' => $r['id']]); ?>
<tr><?php foreach ($mod['list'] as $c => $x): ?><td data-l="<?= e($x[0]) ?>"><?= $cell($r, $c, $x, $edit) ?></td><?php endforeach ?>
<td class="acts"><a class="b ghost sm" href="<?= e($edit) ?>">Edit</a><?php if (!$fixed): ?><form method="post" action="<?= e(admin_url($m, ['a' => 'delete', 'id' => $r['id']])) ?>" data-confirm="Delete &quot;<?= e($name($r)) ?>&quot;? This cannot be undone."><?= csrf_field() ?><button class="b link">Delete</button></form><?php endif ?></td></tr>
<?php endforeach ?>
</tbody></table></div><?= pagination($total, $per, $page) ?>
<?php endif;
require __DIR__ . '/admin-footer.php';
