<?php
/** The church zones. Each zone page has its ushers at the bottom. */
try {
    val('SELECT COUNT(*) FROM zone_ushers');
} catch (PDOException) {
    flash('Zones need one more step: import update.sql in phpMyAdmin.', 'bad');
    redirect(url('tcadmin/'));
}
$ushers = static function (array $z): string {
    $line = static function (string $n, array $u, bool $new): string {
        return '<div class="usher"><label>Name<input name="' . $n . '[name]" maxlength="120" value="' . e($u['name'] ?? '') . '"></label><label>Phone number<input type="tel" name="' . $n . '[phone]" maxlength="30" placeholder="0712 345 678" value="' . e($u['phone'] ?? '') . '"></label>'
            . '<label class="tick"><input type="checkbox" name="' . $n . '[show]" value="1"' . (!empty($u['is_active']) ? ' checked' : '') . '><span>Show on the website</span></label>'
            . ($new ? '' : '<label class="tick"><input type="checkbox" name="' . $n . '[remove]" value="1"><span>Remove</span></label>') . '</div>';
    };
    $o = '<form class="card" method="post">' . csrf_field() . '<input type="hidden" name="extra" value="ushers"><h2>Ushers of this zone</h2><p>Everyone who opens the website can see the name and number of an usher who is ticked. Ask the usher first.</p>';
    foreach (rows('SELECT * FROM zone_ushers WHERE zone_id = ? ORDER BY sort_order, id', [$z['id']]) as $u) {
        $o .= $line('u[' . (int) $u['id'] . ']', $u, false);
    }
    return $o . '<h3>Add an usher</h3>' . $line('u[0]', ['is_active' => 1], true) . '<div class="savebar"><button class="b">Save ushers</button></div></form>';
};
$saveUshers = static function (array $z): void {
    $zone = (int) $z['id'];
    $bad = [];
    foreach ((array) ($_POST['u'] ?? []) as $id => $u) {
        if (!is_array($u)) {
            continue;
        }
        $text = static fn(string $k, int $max): string => is_string($u[$k] ?? null) ? mb_substr(trim($u[$k]), 0, $max) : '';
        $data = ['name' => $text('name', 120), 'phone' => $text('phone', 30), 'is_active' => empty($u['show']) ? 0 : 1];
        if (!empty($u['remove'])) {
            q('DELETE FROM zone_ushers WHERE id = ? AND zone_id = ?', [(int) $id, $zone]);
        } elseif ($data['name'] === '' && $data['phone'] === '' && !$id) {
            continue;
        } elseif ($data['name'] === '') {
            $bad[] = 'An usher needs a name.';
        } elseif ($data['phone'] !== '' && !preg_match('/^\+?[\d\s().-]{9,}$/', $data['phone'])) {
            $bad[] = 'The phone number of ' . $data['name'] . ' does not look right.';
        } elseif (!$id) {
            insert('zone_ushers', $data + ['zone_id' => $zone, 'sort_order' => 1 + (int) val('SELECT COALESCE(MAX(sort_order), 0) FROM zone_ushers WHERE zone_id = ?', [$zone])]);
        } else {
            q('UPDATE zone_ushers SET name = ?, phone = ?, is_active = ? WHERE id = ? AND zone_id = ?', [$data['name'], $data['phone'], $data['is_active'], (int) $id, $zone]);
        }
    }
    log_activity('updated ushers of', 'zones', $zone, $z['name']);
    flash($bad ? implode(' ', $bad) . ' The rest is saved.' : 'Ushers saved.', $bad ? 'bad' : 'ok');
};
return ['kind' => 'crud', 'title' => 'Zones', 'singular' => 'Zone', 'table' => 'zones', 'name' => 'name', 'order' => 'sort_order, name', 'view' => static fn($r) => 'ministries/zones#zones',
    'intro' => 'The zones that meet on Thursday. Open a zone to set its time and to add its ushers. A zone without an usher shows a button to the church office instead.',
    'list' => ['name' => ['Zone', 'link'], 'place' => ['Place'],
        'start_time' => ['Thursday', 'fn', static fn($r) => $r['start_time'] ? substr($r['start_time'], 0, 5) . ($r['end_time'] ? ' to ' . substr($r['end_time'], 0, 5) : '') : 'Not set'],
        'id' => ['Ushers', 'fn', static fn($r) => (string) val('SELECT COUNT(*) FROM zone_ushers WHERE zone_id = ?', [(int) $r['id']])], 'is_active' => ['Showing', 'yes']],
    'check' => static fn($d) => $d['end_time'] && (!$d['start_time'] || $d['end_time'] <= $d['start_time']) ? ['The end time must be after the start time.'] : [],
    'extra' => $ushers, 'extra_save' => $saveUshers,
    'fields' => [
        'name' => ['label' => 'Zone name', 'type' => 'text', 'required' => true, 'max' => 120],
        'place' => ['label' => 'Place', 'type' => 'text', 'max' => 120],
        'start_time' => ['label' => 'Starts on Thursday', 'type' => 'time', 'half' => true],
        'end_time' => ['label' => 'Ends', 'type' => 'time', 'half' => true],
        'sort_order' => ['label' => 'Order (1 comes first)', 'type' => 'number', 'half' => true],
        'is_active' => ['label' => 'Show on the website', 'type' => 'checkbox', 'default' => '1', 'half' => true],
    ]];
