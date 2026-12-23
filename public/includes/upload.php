<?php
/** File uploads: images are checked, renamed, resized and re-saved; PDFs are checked and renamed. */
declare(strict_types=1);

const IMAGE_MAX_BYTES = 5 * 1024 * 1024;
const PDF_MAX_BYTES = 20 * 1024 * 1024;
const IMAGE_MAX_SIDE = 1920;
const THUMB_WIDTH = 640;

class UploadError extends RuntimeException {}

/** 'uploads/2026/12/abc.jpg' => 'uploads/2026/12/abc_thumb.jpg' */
function thumb_path(string $path): string { return preg_replace('/\.(\w+)$/', '_thumb.$1', $path); }

function thumb_url(string $path): string
{
    if (str_contains($path, 'images.unsplash.com')) {
        return preg_replace('/([?&])w=\d+/', '${1}w=480', $path);
    }
    $t = thumb_path($path);
    return media_url(str_starts_with($path, 'uploads/') && is_file(ROOT . "/$t") ? $t : $path);
}

function upload_dir(): string
{
    $dir = 'uploads/' . date('Y') . '/' . date('m');
    if (!is_dir(ROOT . "/$dir") && !@mkdir(ROOT . "/$dir", 0755, true)) {
        throw new UploadError('The uploads folder cannot be written to. Set its permissions to 755.');
    }
    return $dir;
}

function check_upload(array $f, int $max): void
{
    $err = $f['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE || ($f['size'] ?? 0) > $max) {
        throw new UploadError('That file is too big. The limit is ' . ($max / 1048576) . ' MB.');
    }
    if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        throw new UploadError('The upload did not finish. Please try again.');
    }
}

function has_file(string $field): bool
{
    return isset($_FILES[$field]) && is_string($_FILES[$field]['name']) && $_FILES[$field]['error'] !== UPLOAD_ERR_NO_FILE;
}

/** Store one uploaded image and add it to the Media Library. Returns its path. Whatever goes wrong, the page stays up and says why. */
function upload_image(array $f, bool $allowSvg = false): string
{
    try {
        return store_image($f, $allowSvg);
    } catch (UploadError $e) {
        throw $e;
    } catch (Throwable $e) {
        error_log('[TCRIC] picture not saved: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        throw new UploadError('The picture could not be saved. The server says: ' . $e->getMessage() . '.');
    }
}

function store_image(array $f, bool $allowSvg): string
{
    check_upload($f, IMAGE_MAX_BYTES);
    if ($allowSvg && preg_match('/\.svg$/i', $f['name']) && !@getimagesize($f['tmp_name'])) {
        $path = upload_dir() . '/' . bin2hex(random_bytes(12)) . '.svg';
        write_file($path, clean_svg((string) file_get_contents($f['tmp_name'])));
        return media_add($path, $f['name'], 'image/svg+xml', 0, 0);
    }
    // PHP itself reads what kind of picture this is, from its content and not from its name.
    $size = @getimagesize($f['tmp_name']);
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$size[2] ?? 0] ?? '';
    if ($ext === '') {
        throw new UploadError('Please choose a JPG, PNG or WebP image' . ($allowSvg ? ' (or an SVG logo).' : '.'));
    }
    if ($size[0] < 1 || $size[1] < 1 || $size[0] * $size[1] > 40_000_000) {
        throw new UploadError('That picture cannot be used. Please try another one.');
    }
    $path = upload_dir() . '/' . bin2hex(random_bytes(12)) . '.' . $ext;
    $mime = $size['mime'];
    [$clean, $turn] = $ext === 'jpg' ? jpeg_without_notes((string) file_get_contents($f['tmp_name'])) : [null, 1];
    if (!can_draw($ext, $size[0], $size[1])) { // the server cannot make it smaller: keep the picture as it is
        write_file($path, $clean ?? (string) file_get_contents($f['tmp_name']));
        [$w, $h] = $turn >= 5 ? [$size[1], $size[0]] : [$size[0], $size[1]];
        return media_add($path, $f['name'], $mime, $w, $h);
    }
    $im = match ($ext) {
        'jpg'   => @imagecreatefromjpeg($f['tmp_name']),
        'png'   => @imagecreatefrompng($f['tmp_name']),
        default => @imagecreatefromwebp($f['tmp_name']),
    };
    if (!$im) {
        throw new UploadError('That picture is damaged. Please try another one.');
    }
    imagepalettetotruecolor($im);
    // Phone photos are often stored sideways with a note saying how to turn them.
    $big = resize_image($im, IMAGE_MAX_SIDE);
    unset($im);
    if ($degrees = [3 => 180, 6 => -90, 8 => 90][$turn] ?? 0) {
        $big = imagerotate($big, $degrees, 0);
    }
    save_image($big, ROOT . "/$path", $ext);
    save_image(resize_image($big, THUMB_WIDTH), ROOT . '/' . thumb_path($path), $ext);
    return media_add($path, $f['name'], $mime, imagesx($big), imagesy($big));
}

/** Can this server open and shrink the picture, with the drawing functions and the memory it has? */
function can_draw(string $ext, int $w, int $h): bool
{
    $kind = $ext === 'jpg' ? 'jpeg' : $ext;
    if (!function_exists('imagecreatetruecolor') || !function_exists("imagecreatefrom$kind") || !function_exists("image$kind")) {
        return false;
    }
    if (function_exists('ini_set')) {
        @ini_set('memory_limit', '384M');
    }
    $limit = trim((string) ini_get('memory_limit'));
    $bytes = (int) $limit * (['k' => 1024, 'm' => 1048576, 'g' => 1073741824][strtolower(substr($limit, -1))] ?? 1);
    return $bytes <= 0 || $w * $h * 5 + 48 * 1048576 < $bytes - memory_get_usage(); // 48 MB for the smaller copies
}

/**
 * A photo without its hidden notes, such as the place where it was taken. Only the note that says how to turn it stays.
 * @return array{0:string, 1:int} the file, and that note (1 = upright)
 */
function jpeg_without_notes(string $raw): array
{
    $out = "\xFF\xD8";
    $turn = 1;
    $at = 2;
    $end = strlen($raw);
    while ($at + 4 <= $end && $raw[$at] === "\xFF" && ($mark = ord($raw[$at + 1])) !== 0xDA) {
        $len = 2 + unpack('n', $raw, $at + 2)[1];
        $part = substr($raw, $at, $len);
        if ($mark === 0xE1 && substr($part, 4, 6) === "Exif\0\0" && strlen($part) > 20) {
            $tiff = substr($part, 10);
            [$n, $l] = str_starts_with($tiff, 'II') ? ['v', 'V'] : ['n', 'N'];
            $dir = unpack($l, $tiff, 4)[1];
            for ($i = 0; $dir + 2 <= strlen($tiff) && $i < unpack($n, $tiff, $dir)[1] && $dir + 14 + $i * 12 <= strlen($tiff); $i++) {
                if (unpack($n, $tiff, $dir + 2 + $i * 12)[1] === 0x0112) {
                    $turn = max(1, min(8, unpack($n, $tiff, $dir + 10 + $i * 12)[1]));
                }
            }
        }
        if (!in_array($mark, [0xE1, 0xED, 0xFE], true)) {
            $out .= $part;
        }
        $at += $len;
    }
    $note = $turn === 1 ? '' : "\xFF\xE1\x00\x22Exif\0\0MM\x00\x2A\x00\x00\x00\x08\x00\x01\x01\x12\x00\x03\x00\x00\x00\x01\x00" . chr($turn) . "\x00\x00\x00\x00\x00\x00";
    return ["\xFF\xD8" . $note . substr($out, 2) . substr($raw, $at), $turn];
}

function write_file(string $path, string $content): void
{
    if (@file_put_contents(ROOT . "/$path", $content) !== strlen($content)) {
        throw new UploadError('The picture could not be saved. Check that the uploads folder may be written to, and that your hosting is not full.');
    }
}

function resize_image(GdImage $im, int $max): GdImage
{
    [$w, $h] = [imagesx($im), imagesy($im)];
    $k = min(1, $max / max($w, $h));
    [$nw, $nh] = [max(1, (int) round($w * $k)), max(1, (int) round($h * $k))];
    $out = imagecreatetruecolor($nw, $nh);
    imagealphablending($out, false);
    imagesavealpha($out, true);
    imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
    imagecopyresampled($out, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
    return $out;
}

function save_image(GdImage $im, string $file, string $ext): void
{
    $ok = match ($ext) {
        'jpg'  => imageinterlace($im, true) !== null && @imagejpeg($im, $file, 82),
        'png'  => @imagepng($im, $file, 8),
        default => @imagewebp($im, $file, 82),
    };
    if (!$ok) {
        throw new UploadError('The picture could not be saved. Check that the uploads folder may be written to, and that your hosting is not full.');
    }
}

function media_add(string $path, string $name, string $mime, int $w, int $h): string
{
    insert('media', ['path' => $path, 'title' => mb_substr(pathinfo($name, PATHINFO_FILENAME), 0, 190), 'mime' => $mime, 'size_bytes' => (int) @filesize(ROOT . "/$path"),
                     'width' => $w, 'height' => $h, 'uploaded_by' => $_SESSION['uid'] ?? null]);
    return $path;
}

function upload_pdf(array $f): string
{
    check_upload($f, PDF_MAX_BYTES);
    if (file_get_contents($f['tmp_name'], false, null, 0, 5) !== '%PDF-') {
        throw new UploadError('Please choose a PDF file.');
    }
    $path = upload_dir() . '/' . bin2hex(random_bytes(12)) . '.pdf';
    if (!move_uploaded_file($f['tmp_name'], ROOT . "/$path")) {
        throw new UploadError('The PDF could not be saved. Check the uploads folder permissions.');
    }
    return $path;
}

/** Texts and SVG logos are cleaned with PHP's "dom" extension. Without it they are not saved, because they could carry harmful code. */
function needs_dom(): void
{
    if (!class_exists('DOMDocument')) {
        throw new UploadError('this cannot be saved while the PHP extension "dom" is off. In cPanel open Select PHP Version, then Extensions, and tick dom (or xml).');
    }
}

/** SVG logos may contain scripts, so only drawing elements and attributes are kept. */
function clean_svg(string $svg): string
{
    if (stripos($svg, '<!ENTITY') !== false || stripos($svg, '<!DOCTYPE') !== false) {
        $svg = preg_replace('/<!DOCTYPE[^>\[]*(\[.*?\])?\s*>/is', '', $svg);
    }
    needs_dom();
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $ok = stripos($svg, '<!ENTITY') === false && $doc->loadXML($svg, LIBXML_NONET);
    libxml_clear_errors();
    if (!$ok || strtolower($doc->documentElement->localName) !== 'svg') {
        throw new UploadError('That SVG file cannot be read. Please export it again or use a PNG.');
    }
    $tags = ['svg', 'g', 'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon', 'defs', 'lineargradient', 'radialgradient', 'stop', 'clippath', 'mask', 'use', 'symbol', 'title', 'desc', 'text', 'tspan'];
    $attrs = '/^(xmlns|id|class|d|x|y|x1|x2|y1|y2|cx|cy|r|rx|ry|fx|fy|dx|dy|width|height|viewbox|points|transform|fill|stroke|opacity|offset|version|preserveaspectratio|gradientunits|gradienttransform|clippathunits|maskunits|font-[a-z]+|text-anchor|letter-spacing|(fill|stroke|stop|clip)-[a-z-]+|mask)$/';
    foreach (iterator_to_array($doc->getElementsByTagName('*')) as $el) {
        if (!in_array(strtolower($el->localName), $tags, true)) {
            $el->parentNode?->removeChild($el);
            continue;
        }
        foreach (iterator_to_array($el->attributes) as $a) {
            $name = strtolower($a->localName);
            $isRef = $name === 'href' && str_starts_with(trim($a->value), '#');
            if (!$isRef && (!preg_match($attrs, $name) || preg_match('/url\s*\(\s*["\']?(?!#)|javascript:/i', $a->value))) {
                $el->removeAttributeNode($a);
            }
        }
    }
    return $doc->saveXML($doc->documentElement);
}

/** Remove a stored file and its small version. Only files inside /uploads can be removed. */
function delete_file(string $path): void
{
    if (preg_match('~^uploads/\d{4}/\d{2}/[a-f0-9]+\.\w+$~', $path)) {
        @unlink(ROOT . "/$path");
        @unlink(ROOT . '/' . thumb_path($path));
    }
}

/** Where a picture is used: list of "table #id". */
function media_usage(string $path): array
{
    $used = [];
    foreach (image_columns() as $table => $cols) {
        $id = $table === 'settings' ? 'skey' : 'id';
        foreach ($cols as $c) {
            foreach (q("SELECT $id FROM $table WHERE $c = ?", [$path])->fetchAll(PDO::FETCH_COLUMN) as $r) {
                $used[] = str_replace('_', ' ', $table) . ' ' . (is_numeric($r) ? "#$r" : "($r)");
            }
        }
    }
    foreach (rich_columns() as $table => $cols) {
        foreach ($cols as $c) {
            foreach (q("SELECT id FROM $table WHERE $c LIKE ?", [like(e($path))])->fetchAll(PDO::FETCH_COLUMN) as $r) {
                $used[] = "$table #$r text";
            }
        }
    }
    return array_values(array_unique($used));
}

function rich_columns(): array
{
    $b = ['body_en', 'body_sw'];
    return ['pages' => $b, 'ministries' => $b, 'news' => $b, 'articles' => $b, 'events' => ['description_en', 'description_sw']];
}

/** Swap one picture for another everywhere on the site. */
function media_swap(string $old, string $new): void
{
    foreach (image_columns() as $table => $cols) {
        foreach ($cols as $c) {
            q("UPDATE $table SET $c = ? WHERE $c = ?", [$new, $old]);
        }
    }
    foreach (rich_columns() as $table => $cols) {
        foreach ($cols as $c) {
            q("UPDATE $table SET $c = REPLACE($c, ?, ?) WHERE $c LIKE ?", [e($old), e($new), like(e($old))]);
        }
    }
}
