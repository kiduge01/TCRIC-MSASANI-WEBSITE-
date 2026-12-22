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

/** Store one uploaded image and add it to the Media Library. Returns its path. */
function upload_image(array $f, bool $allowSvg = false): string
{
    check_upload($f, IMAGE_MAX_BYTES);
    $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if ($allowSvg && in_array($mime, ['image/svg+xml', 'text/xml', 'application/xml', 'text/plain', 'text/html'], true) && preg_match('/\.svg$/i', $f['name'])) {
        $path = upload_dir() . '/' . bin2hex(random_bytes(12)) . '.svg';
        file_put_contents(ROOT . "/$path", clean_svg((string) file_get_contents($f['tmp_name'])));
        return media_add($path, $f['name'], 'image/svg+xml', 0, 0);
    }
    if (!isset($types[$mime])) {
        throw new UploadError('Please choose a JPG, PNG or WebP image' . ($allowSvg ? ' (or an SVG logo).' : '.'));
    }
    $size = @getimagesize($f['tmp_name']);
    if (!$size || $size[0] < 1 || $size[0] * $size[1] > 40_000_000) {
        throw new UploadError('That picture cannot be used. Please try another one.');
    }
    @ini_set('memory_limit', '384M');
    $im = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($f['tmp_name']),
        'image/png'  => @imagecreatefrompng($f['tmp_name']),
        default      => @imagecreatefromwebp($f['tmp_name']),
    };
    if (!$im) {
        throw new UploadError('That picture is damaged. Please try another one.');
    }
    imagepalettetotruecolor($im);
    // Phone photos are often stored sideways with a note saying how to turn them.
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $turn = [3 => 180, 6 => -90, 8 => 90][(int) (@exif_read_data($f['tmp_name'])['Orientation'] ?? 0)] ?? 0;
        if ($turn) {
            $im = imagerotate($im, $turn, 0);
        }
    }
    $ext = $types[$mime];
    $path = upload_dir() . '/' . bin2hex(random_bytes(12)) . '.' . $ext;
    $big = resize_image($im, IMAGE_MAX_SIDE);
    save_image($big, ROOT . "/$path", $ext);
    save_image(resize_image($im, THUMB_WIDTH), ROOT . '/' . thumb_path($path), $ext);
    return media_add($path, $f['name'], $mime, imagesx($big), imagesy($big));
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
        'jpg'  => imageinterlace($im, true) !== null && imagejpeg($im, $file, 82),
        'png'  => imagepng($im, $file, 8),
        default => imagewebp($im, $file, 82),
    };
    if (!$ok) {
        throw new UploadError('The picture could not be saved. Check the uploads folder permissions.');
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
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if ($mime !== 'application/pdf' || file_get_contents($f['tmp_name'], false, null, 0, 5) !== '%PDF-') {
        throw new UploadError('Please choose a PDF file.');
    }
    $path = upload_dir() . '/' . bin2hex(random_bytes(12)) . '.pdf';
    if (!move_uploaded_file($f['tmp_name'], ROOT . "/$path")) {
        throw new UploadError('The PDF could not be saved. Check the uploads folder permissions.');
    }
    return $path;
}

/** SVG logos may contain scripts, so only drawing elements and attributes are kept. */
function clean_svg(string $svg): string
{
    if (stripos($svg, '<!ENTITY') !== false || stripos($svg, '<!DOCTYPE') !== false) {
        $svg = preg_replace('/<!DOCTYPE[^>\[]*(\[.*?\])?\s*>/is', '', $svg);
    }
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
