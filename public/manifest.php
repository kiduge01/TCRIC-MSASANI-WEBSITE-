<?php
/** Describes the website to phones and computers, so that it can be installed as an app. */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/manifest+json; charset=utf-8');
$dark = setting('color_dark', '#050304');
$short = static fn(string $name, string $page): array => ['name' => t($name), 'url' => url($page), 'icons' => [['src' => url('site-icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png']]];
echo json_encode(['id' => url(''), 'name' => setting('church_name'), 'short_name' => setting('church_short'), 'description' => setting_l('seo_description'), 'lang' => lang(),
    'start_url' => url(''), 'scope' => url(''), 'display' => 'standalone', 'background_color' => $dark, 'theme_color' => $dark,
    'icons' => [...array_map(static fn($s) => ['src' => url("site-icon-$s.png"), 'sizes' => "{$s}x{$s}", 'type' => 'image/png', 'purpose' => 'any'], [192, 512]),
        ['src' => url('site-icon.php?size=512&safe=1'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable']],
    'shortcuts' => [$short('nav_services', 'services'), $short('nav_sermons', 'sermons'), $short('nav_prayer', 'prayer'), $short('nav_appointment', 'appointment')],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
