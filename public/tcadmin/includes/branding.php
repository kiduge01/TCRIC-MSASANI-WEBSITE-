<?php
/** After a new logo: make the PNG used for icons, and a sharing picture for WhatsApp and Facebook. */
declare(strict_types=1);

function refresh_brand_files(string $logo, string $pngData = ''): void
{
    if (!function_exists('imagecreatetruecolor')) {
        return; // the logo itself still changes; only the icons made from it stay as they were
    }
    $im = false;
    if (str_ends_with($logo, '.svg')) {
        // PHP cannot draw SVG files, so the admin page sends a PNG copy made by the browser.
        $raw = str_starts_with($pngData, 'data:image/png;base64,') ? (string) base64_decode(substr($pngData, 22), true) : '';
        $info = $raw !== '' ? @getimagesizefromstring($raw) : false;
        if ($info && $info[2] === IMAGETYPE_PNG && $info[0] <= 1200 && $info[1] <= 1200) {
            $im = @imagecreatefromstring($raw);
        }
    } elseif (is_file(ROOT . "/$logo")) {
        $im = @imagecreatefromstring((string) file_get_contents(ROOT . "/$logo"));
    }
    if (!$im) {
        return;
    }
    imagepalettetotruecolor($im);
    imagesavealpha($im, true);
    $png = upload_dir() . '/' . bin2hex(random_bytes(12)) . '.png';
    save_image(resize_image($im, 512), ROOT . "/$png", 'png');
    save_setting('site_logo_png', $png);

    if (!in_array(setting('og_image'), ['', 'assets/img/og-default.jpg', setting('og_image_auto')], true)) {
        return; // a sharing picture was chosen by hand: keep it
    }
    $og = imagecreatetruecolor(1200, 630);
    [$r, $g, $b] = sscanf(setting('color_dark', '#050304'), '#%02x%02x%02x');
    [$pr, $pg, $pb] = sscanf(setting('color_primary', '#c0142f'), '#%02x%02x%02x');
    for ($x = 0; $x < 1200; $x++) { // dark, glowing in the main colour towards the right
        $k = max(0, ($x - 500) / 700) ** 2 * 0.6;
        imageline($og, $x, 0, $x, 629, imagecolorallocate($og, (int) ($r + ($pr - $r) * $k), (int) ($g + ($pg - $g) * $k), (int) ($b + ($pb - $b) * $k)));
    }
    $k = min(900 / imagesx($im), 470 / imagesy($im));
    [$w, $h] = [(int) (imagesx($im) * $k), (int) (imagesy($im) * $k)];
    imagecopyresampled($og, $im, intdiv(1200 - $w, 2), intdiv(630 - $h, 2), 0, 0, $w, $h, imagesx($im), imagesy($im));
    $jpg = upload_dir() . '/' . bin2hex(random_bytes(12)) . '.jpg';
    save_image($og, ROOT . "/$jpg", 'jpg');
    save_setting('og_image', $jpg);
    save_setting('og_image_auto', $jpg);
}
