<?php
/** Site icons in 32, 180, 192 and 512 px, made from the favicon. Without one, the supplied logo uses its cross and an uploaded logo is used whole. */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$size = (int) get('size');
if (!in_array($size, [32, 180, 192, 512], true)) { http_response_code(404); exit; }
$src = '';
$cross = str_starts_with(setting('site_logo'), 'assets/') ? 'assets/img/icon-512.png' : '';
foreach ([setting('favicon'), $cross, setting('site_logo_png'), 'assets/img/logo-512.png'] as $try) {
    if ($try !== '' && preg_match('~^(uploads|assets/img)/[\w/.\-]+\.(png|jpe?g|webp)$~', $try) && !str_contains($try, '..') && is_file(ROOT . "/$try")) { $src = ROOT . "/$try"; break; }
}
$tag = '"' . md5($src . filemtime($src) . $size . setting('color_dark') . setting('favicon') . isset($_GET['safe'])) . '"';
header('Content-Type: image/png');
header('Cache-Control: public, max-age=86400');
header("ETag: $tag");
if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $tag) { http_response_code(304); exit; }
$im = imagecreatefromstring((string) file_get_contents($src));
$out = imagecreatetruecolor($size, $size);
[$r, $g, $b] = sscanf(preg_match('/^#[0-9a-f]{6}$/i', setting('color_dark')) ? setting('color_dark') : '#050304', '#%02x%02x%02x');
imagefill($out, 0, 0, imagecolorallocate($out, $r, $g, $b));
$fit = $size * (setting('favicon') . $cross !== '' ? 1 : 0.86) * (isset($_GET['safe']) ? 0.74 : 1); // safe: room for phones that cut icons into a circle
$k = $fit / max(imagesx($im), imagesy($im));
[$w, $h] = [(int) round(imagesx($im) * $k), (int) round(imagesy($im) * $k)];
imagecopyresampled($out, $im, intdiv($size - $w, 2), intdiv($size - $h, 2), 0, 0, $w, $h, imagesx($im), imagesy($im));
imagepng($out);
