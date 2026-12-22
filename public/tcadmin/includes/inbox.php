<?php
/** Things sent by visitors: read, change status, delete, export. */
declare(strict_types=1);
$table = ident($mod['table']);
$st = $mod['status'];
$row = $id ? row("SELECT * FROM $table WHERE id = ?", [$id]) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $to = post('status');
    if ($row && $act === 'delete') {
        q("DELETE FROM $table WHERE id = ?", [$id]);
        log_activity('deleted', $m, $id);
        flash('Deleted.');
    } elseif ($row && $act === 'status' && isset($mod['actions'][$to])) {
        q("UPDATE $table SET " . ident($st) . ' = ? WHERE id = ?', [$to, $id]);
        log_activity('set to ' . lcfirst($mod['tags'][$to]) . ':', $m, $id);
        flash('Set to "' . $mod['tags'][$to] . '".');
    }
    redirect(admin_url($m));
}

if ($act === 'export' && isset($mod['export'])) {
    log_activity('exported', $m);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $m . '-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\u{FEFF}"); // so Excel reads the letters correctly
    fputcsv($out, array_values($mod['export']), ',', '"', '');
    // Text starting with = + - @ could run as a formula in Excel, so it gets a ' in front. Phone numbers are safe.
    $safe = static fn($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) && !preg_match('/^\+[\d ]+$/', (string) $v) ? "'" . $v : (string) $v;
    foreach (q('SELECT ' . implode(', ', array_map('ident', array_keys($mod['export']))) . " FROM $table ORDER BY created_at DESC") as $r) {
        fputcsv($out, array_map($safe, $r), ',', '"', '');
    }
    exit;
}

$buttons = static function (array $r) use ($mod, $m, $st): string {
    $o = '';
    foreach ($mod['actions'] as $k => $label) {
        if ((string) $r[$st] !== (string) $k) {
            $o .= '<form method="post" action="' . e(admin_url($m, ['a' => 'status', 'id' => $r['id']])) . '">' . csrf_field() . '<input type="hidden" name="status" value="' . e($k) . '"><button class="b ghost sm">' . e($label) . '</button></form>';
        }
    }
    return $o . '<form method="post" action="' . e(admin_url($m, ['a' => 'delete', 'id' => $r['id']])) . '" data-confirm="Delete this? It cannot be undone.">' . csrf_field() . '<button class="b link">Delete</button></form>';
};

if ($act === 'view' && $row) {
    if ($row[$st] === 'new') { // opening it marks it as read
        q("UPDATE $table SET status = 'read' WHERE id = ?", [$id]);
        $row[$st] = 'read';
    }
    $pageTitle = $mod['singular'];
    require __DIR__ . '/admin-header.php';
    echo '<p class="crumb"><a href="' . e(admin_url($m)) . '">Back to ' . e(lcfirst($mod['title'])) . '</a></p><article class="card letter"><h2>' . e($row['name']) . '</h2>'
        . '<p class="meta">' . e(date('j F Y, H:i', strtotime($row['created_at']))) . (!empty($row['location']) ? ', ' . e($row['location']) : '') . '</p>'
        . (!empty($row['is_confidential']) ? '<p class="notice bad">Confidential. Please do not share this request.</p>' : '')
        . (!empty($row['subject']) ? '<h3>' . e($row['subject']) . '</h3>' : '') . '<p class="body">' . nl2br(e($row[$mod['body']])) . '</p><div class="row">';
    if (!empty($row['phone'])) {
        echo '<a class="b" href="tel:' . e(preg_replace('/[^\d+]/', '', $row['phone'])) . '">' . icon('phone') . e($row['phone']) . '</a><a class="b ghost" href="https://wa.me/' . e(wa_number($row['phone'])) . '" target="_blank" rel="noopener">' . icon('whatsapp') . 'WhatsApp</a>';
    }
    if (!empty($row['email'])) {
        echo '<a class="b ghost" href="mailto:' . e($row['email']) . '">' . icon('mail') . e($row['email']) . '</a>';
    }
    echo '</div><hr><div class="row">' . $buttons($row) . '</div></article>';
    require __DIR__ . '/admin-footer.php';
    exit;
}

$filter = get('status', 20);
$on = $filter !== '' && isset($mod['tags'][$filter]);
$where = $on ? 'WHERE ' . ident($st) . ' = ?' : '';
$args = $on ? [$filter] : [];
$per = 25;
$page = max(1, (int) get('page'));
$total = (int) val("SELECT COUNT(*) FROM $table $where", $args);
$list = rows("SELECT * FROM $table $where ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?", [...$args, $per, ($page - 1) * $per]);
$body = $mod['body'];
$pageTitle = $mod['title'];
require __DIR__ . '/admin-header.php';
if (isset($mod['intro'])) {
    echo '<p class="intro">' . e($mod['intro']) . '</p>';
}
?>
<div class="bar"><nav class="tabs" aria-label="Filter"><a href="<?= e(admin_url($m)) ?>"<?= $on ? '' : ' aria-current="true"' ?>>All</a><?php foreach ($mod['tags'] as $k => $label): ?><a href="<?= e(admin_url($m, ['status' => $k])) ?>"<?= $on && (string) $k === $filter ? ' aria-current="true"' : '' ?>><?= e($label) ?></a><?php endforeach ?></nav>
<?php if (isset($mod['export'])): ?><a class="b ghost" href="<?= e(admin_url($m, ['a' => 'export'])) ?>"><?= icon('download') ?>Export CSV</a><?php endif ?></div>
<?php if (!$list): ?>
<p class="card">Nothing here yet.</p>
<?php else: ?>
<div class="card table"><table><thead><tr><th>From</th><?= $body ? '<th>Text</th>' : '' ?><th>Status</th><th>Date</th><th><span class="sr">Actions</span></th></tr></thead><tbody>
<?php foreach ($list as $r): $open = admin_url($m, ['a' => 'view', 'id' => $r['id']]); ?>
<tr><td data-l="From"><?= $body ? '<a href="' . e($open) . '"><b>' . e($r['name']) . '</b></a>' : '<b>' . e($r['email']) . '</b>' ?></td>
<?php if ($body): ?><td data-l="Text"><?= !empty($r['is_confidential']) ? '<span class="tag new">Confidential</span>' : e(mb_strimwidth($r[$body], 0, 90, '…')) ?></td><?php endif ?>
<td data-l="Status"><span class="tag <?= in_array($r[$st], ['new', 'pending'], true) ? 'new' : 'on' ?>"><?= e($mod['tags'][$r[$st]] ?? '') ?></span></td><td data-l="Date"><?= date('j M Y', strtotime($r['created_at'])) ?></td>
<td class="acts"><?= $body ? '<a class="b ghost sm" href="' . e($open) . '">Open</a>' : '' ?><?= $buttons($r) ?></td></tr>
<?php endforeach ?>
</tbody></table></div><?= pagination($total, $per, $page) ?>
<?php endif;
require __DIR__ . '/admin-footer.php';
