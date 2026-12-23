<?php
/** Site icons in 16, 32, 48, 180, 192 and 512 px, as chosen by icon_source(). */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$size = (int) get('size');
if (!in_array($size, [16, 32, 48, 180, 192, 512], true)) { http_response_code(404); exit; }
$safe = isset($_GET['safe']);
[$file, $fill] = icon_source($size, $safe);
$src = ROOT . "/$file";
$tag = '"' . md5($file . filemtime($src) . $size . setting('color_dark') . ($safe ? 1 : 0)) . '"';
header('Content-Type: image/png');
header('Cache-Control: public, max-age=86400');
header("ETag: $tag");
if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $tag) { http_response_code(304); exit; }
if (str_ends_with($file, "tab-icon-$size.png")) { readfile($src); exit; } // drawn for exactly this size
if (!function_exists('imagecreatetruecolor')) { header('Content-Type: ' . (getimagesize($src)['mime'] ?? 'image/png')); readfile($src); exit; } // the browser makes it smaller
$im = imagecreatefromstring((string) file_get_contents($src));
$out = imagecreatetruecolor($size, $size);
[$r, $g, $b] = sscanf(preg_match('/^#[0-9a-f]{6}$/i', setting('color_dark')) ? setting('color_dark') : '#050304', '#%02x%02x%02x');
imagefill($out, 0, 0, imagecolorallocate($out, $r, $g, $b));
$fit = $size * $fill;
$k = $fit / max(imagesx($im), imagesy($im));
[$w, $h] = [(int) round(imagesx($im) * $k), (int) round(imagesy($im) * $k)];
imagecopyresampled($out, $im, intdiv($size - $w, 2), intdiv($size - $h, 2), 0, 0, $w, $h, imagesx($im), imagesy($im));
imagepng($out);
