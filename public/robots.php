<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
header('Content-Type: text/plain; charset=utf-8');
echo "User-agent: *\nDisallow: " . url('tcadmin/') . "\nDisallow: " . url('search') . "\n\nSitemap: " . abs_url('sitemap.xml') . "\n";
