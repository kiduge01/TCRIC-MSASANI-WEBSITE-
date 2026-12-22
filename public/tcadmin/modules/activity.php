<?php
return ['kind' => 'custom', 'title' => 'Activity log', 'show' => static function (): void {
    $per = 50;
    $page = max(1, (int) get('page'));
    $total = (int) val('SELECT COUNT(*) FROM activity_log');
    echo '<p class="intro">Who changed what, and when.</p><div class="card table"><table><thead><tr><th>When</th><th>Who</th><th>What</th><th>Details</th></tr></thead><tbody>';
    foreach (rows('SELECT * FROM activity_log ORDER BY id DESC LIMIT ? OFFSET ?', [$per, ($page - 1) * $per]) as $r) {
        echo '<tr><td data-l="When">' . date('j M Y, H:i', strtotime($r['created_at'])) . '</td><td data-l="Who">' . e($r['user_name'] ?: 'Unknown') . '</td><td data-l="What">' . e(trim(ucfirst($r['action']) . ' ' . $r['module'] . ($r['record_id'] ? ' #' . $r['record_id'] : ''))) . '</td><td data-l="Details">' . e($r['details']) . '</td></tr>';
    }
    echo '</tbody></table></div>' . pagination($total, $per, $page);
}];
