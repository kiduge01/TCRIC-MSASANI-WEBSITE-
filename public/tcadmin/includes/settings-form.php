<?php
/** Modules whose fields are saved in the settings table (Site settings, Homepage, Pastor). */
declare(strict_types=1);
$now = settings_all();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fields = array_merge(...array_values(array_column($mod['groups'], 'fields')));
    [$data, $bad] = read_fields($fields, $now);
    if ($bad) {
        flash(implode(' ', $bad), 'bad');
        $now = $data + $now;
    } else {
        $changed = [];
        foreach ($data as $k => $v) {
            if ((string) ($now[$k] ?? '') !== (string) $v) {
                save_setting($k, (string) $v);
                $changed[] = $k;
            }
        }
        if (isset($mod['after'])) {
            $mod['after']($now, $data);
        }
        if ($changed) {
            log_activity('updated', $m, null, implode(', ', $changed));
        }
        flash('Saved. The website shows the changes now.');
        redirect(admin_url($m));
    }
}
$pageTitle = $mod['title'];
require __DIR__ . '/admin-header.php';
if (isset($mod['intro'])) {
    echo '<p class="intro">' . e($mod['intro']) . '</p>';
}
echo '<form method="post" enctype="multipart/form-data">' . csrf_field();
foreach ($mod['groups'] as $gid => $g) {
    echo '<section class="card fields" id="' . e($gid) . '"><h2>' . e($g['title']) . '</h2>' . (isset($g['help']) ? '<p class="help">' . e($g['help']) . '</p>' : '');
    foreach ($g['fields'] as $k => $f) {
        echo draw_field($k, $f, $now);
    }
    echo '</section>';
}
echo '<div class="savebar"><button class="b">Save changes</button></div></form>';
require __DIR__ . '/admin-footer.php';
