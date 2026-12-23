<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/xml; charset=utf-8');
$list = array_map(static fn($p) => [$p, null], ['', 'about', 'pastor', 'services', 'ministries', 'sermons', 'news', 'articles', 'books', 'events', 'gallery', 'prayer', 'testimonies', 'give', 'contact', 'appointment', 'app']);
$list = array_values(array_filter($list, static fn($x) => part("nav-$x[0]", 'common'))); // pages taken out of the menu
$empty = array_filter([ // nothing to find there yet
    'gallery' => !has_albums(),
    'testimonies' => !val("SELECT COUNT(*) FROM testimonies WHERE status = 'approved'"),
    'books' => !val('SELECT COUNT(*) FROM books WHERE is_active = 1'),
]);
$list = array_values(array_filter($list, static fn($x) => !isset($empty[$x[0]])));
if (scripture_today()) { $list[] = ['neno-la-leo', date('Y-m-d')]; }
if (part('beliefs', 'about')) { $list[] = ['misingi-ya-imani', null]; }
foreach (['ministries' => 'is_active = 1', 'sermons' => "status = 'published'", 'news' => "status = 'published' AND published_at <= NOW()", 'articles' => "status = 'published' AND published_at <= NOW()", 'events' => "status = 'published'", 'gallery_albums' => 'is_active = 1'] as $t => $w) {
    foreach (rows("SELECT slug, updated_at FROM $t WHERE $w") as $r) { $list[] = [($t === 'gallery_albums' ? 'gallery' : $t) . '/' . $r['slug'], substr($r['updated_at'], 0, 10)]; }
}
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
foreach ($list as [$p, $mod]) {
    foreach (['en', 'sw'] as $own) {
        echo '<url><loc>' . e(lang_address($p, $own)) . '</loc>' . ($mod ? "<lastmod>$mod</lastmod>" : '');
        foreach (['en', 'sw'] as $l) { echo '<xhtml:link rel="alternate" hreflang="' . $l . '" href="' . e(lang_address($p, $l)) . '"/>'; }
        echo "</url>\n";
    }
}
echo '</urlset>';
