<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/xml; charset=utf-8');
$list = array_map(static fn($p) => [$p, null], ['', 'about', 'pastor', 'services', 'ministries', 'sermons', 'news', 'articles', 'books', 'events', 'gallery', 'prayer', 'testimonies', 'give', 'contact', 'appointment', 'app']);
$list = array_values(array_filter($list, static fn($x) => part("nav-$x[0]", 'common'))); // pages taken out of the menu
foreach (['ministries' => 'is_active = 1', 'sermons' => "status = 'published'", 'news' => "status = 'published' AND published_at <= NOW()", 'articles' => "status = 'published' AND published_at <= NOW()", 'events' => "status = 'published'", 'gallery_albums' => 'is_active = 1'] as $t => $w) {
    foreach (rows("SELECT slug, updated_at FROM $t WHERE $w") as $r) { $list[] = [($t === 'gallery_albums' ? 'gallery' : $t) . '/' . $r['slug'], substr($r['updated_at'], 0, 10)]; }
}
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
foreach ($list as [$p, $mod]) {
    echo '<url><loc>' . e(abs_url($p)) . '</loc>' . ($mod ? "<lastmod>$mod</lastmod>" : '');
    foreach (['en', 'sw'] as $l) { echo '<xhtml:link rel="alternate" hreflang="' . $l . '" href="' . e(abs_url($p) . '?lang=' . $l) . '"/>'; }
    echo "</url>\n";
}
echo '</urlset>';
