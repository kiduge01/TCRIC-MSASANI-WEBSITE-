<?php
/** Draws the form fields used by every admin module and reads them back when a form is saved. */
declare(strict_types=1);

/** A bilingual field "title" becomes title_en and title_sw. */
function field_columns(string $name, array $f): array
{
    return empty($f['l']) ? [$name => ''] : [$name . '_en' => 'English', $name . '_sw' => 'Kiswahili'];
}

function field_options(array $f): array { return is_callable($f['options']) ? $f['options']() : $f['options']; }

function draw_field(string $name, array $f, array $row): string
{
    $out = '';
    foreach (field_columns($name, $f) as $col => $langName) {
        $out .= draw_input($col, $f, array_key_exists($col, $row) ? $row[$col] : ($f['default'] ?? ''), $langName);
    }
    return '<div class="f f-' . $f['type'] . (empty($f['l']) ? '' : ' pair') . (empty($f['half']) ? '' : ' half') . '"' . (isset($f['when']) ? ' data-when="' . e($f['when']) . '"' : '') . '>' . $out . (isset($f['help']) ? '<p class="help">' . e($f['help']) . '</p>' : '') . '</div>';
}

function draw_input(string $col, array $f, mixed $v, string $langName): string
{
    $id = 'x-' . $col;
    $v = (string) $v;
    $req = !empty($f['required']) && $langName !== 'Kiswahili';
    $label = e($f['label']) . ($langName ? ' <small>' . $langName . '</small>' : '') . ($req ? ' <em title="Required">*</em>' : '');
    $attr = 'id="' . $id . '" name="' . $col . '"' . ($req && !in_array($f['type'], ['rich', 'image', 'logo'], true) ? ' required' : '') . ($langName === 'Kiswahili' ? ' lang="sw"' : '');
    $lab = '<label for="' . $id . '">' . $label . '</label>';
    switch ($f['type']) {
        case 'checkbox':
            return '<label class="tick"><input type="checkbox" value="1" ' . $attr . ($v === '1' ? ' checked' : '') . '><span>' . $label . '</span></label>';
        case 'textarea':
            return "<div>$lab<textarea rows=\"" . ($f['rows'] ?? 3) . "\" $attr maxlength=\"" . ($f['max'] ?? 5000) . '">' . e($v) . '</textarea></div>';
        case 'rich':
            // Show local pictures correctly inside the editor.
            $html = preg_replace('~src="(uploads|assets)/~', 'src="' . e(url('')) . '$1/', $v);
            return "<div>$lab<textarea $attr class=\"richsrc\" rows=\"10\">" . e($html) . "</textarea><div class=\"editor\" data-for=\"$id\" hidden></div></div>";
        case 'select':
            $o = '';
            foreach (field_options($f) as $k => $t) {
                $o .= '<option value="' . e($k) . '"' . ((string) $k === $v ? ' selected' : '') . '>' . e($t) . '</option>';
            }
            return "<div>$lab<select $attr>$o</select></div>";
        case 'image':
        case 'logo':
            $logo = $f['type'] === 'logo';
            return "<div data-imgf>$lab<div class=\"pv" . ($logo ? ' logo ' . ($f['bg'] ?? 'dark') : '') . '">' . ($v !== '' ? '<img src="' . e(thumb_url($v)) . '" alt="Current picture">' : '<span>No picture</span>') . '</div>'
                . '<input type="hidden" name="' . $col . '" value="' . e($v) . '"><div class="row"><label class="b">Upload new<input type="file" class="sr" id="' . $id . '" name="' . $col . '__file" accept="image/jpeg,image/png,image/webp' . ($logo ? ',image/svg+xml,.svg' : '') . '"></label>'
                . '<button type="button" class="b ghost" data-pick>Choose from library</button>' . ($req ? '' : '<button type="button" class="b link" data-clear>Remove</button>') . '</div>' . ($logo ? '<input type="hidden" name="' . $col . '__png" data-png>' : '') . '</div>';
        case 'pdf':
            return "<div>$lab" . ($v !== '' ? '<p class="row"><a href="' . e(media_url($v)) . '" target="_blank" rel="noopener">Open the current PDF</a> <label class="tick"><input type="checkbox" name="' . $col . '__clear" value="1"><span>Remove it</span></label></p>' : '')
                . '<input type="file" accept="application/pdf" id="' . $id . '" name="' . $col . '__file"></div>';
        case 'range':
            return "<div>$lab<div class=\"range\"><input type=\"range\" min=\"{$f['min']}\" max=\"{$f['maxv']}\" value=\"" . e($v) . "\" $attr data-range=\"{$f['target']}\"><output>" . e($v) . ' px</output></div></div>';
        case 'color':
            return "<div>$lab<input type=\"color\" value=\"" . e($v) . "\" $attr></div>";
        case 'datetime':
            $v = $v !== '' ? (new DateTimeImmutable($v))->format('Y-m-d\TH:i') : '';
            return "<div>$lab<input type=\"datetime-local\" value=\"$v\" $attr></div>";
        case 'time':
            return "<div>$lab<input type=\"time\" value=\"" . e(substr($v, 0, 5)) . "\" $attr></div>";
        case 'number':
            return "<div>$lab<input type=\"number\" min=\"0\" value=\"" . e($v) . "\" $attr></div>";
        case 'date':
            return "<div>$lab<input type=\"date\" value=\"" . e($v) . "\" $attr></div>";
        default: // text, slug, link, youtube, email
            return "<div>$lab<input type=\"" . ($f['type'] === 'email' ? 'email' : 'text') . '" value="' . e($v) . "\" $attr maxlength=\"" . ($f['max'] ?? 190) . '"></div>';
    }
}

/** Read one module form. Returns [values, list of problems]. Uploads happen here. */
function read_fields(array $fields, array $old = []): array
{
    $data = [];
    $bad = [];
    foreach ($fields as $name => $f) {
        foreach (field_columns($name, $f) as $col => $langName) {
            $label = $f['label'] . ($langName ? " ($langName)" : '');
            try {
                $data[$col] = read_value($col, $f, $old[$col] ?? null);
            } catch (UploadError $x) {
                $bad[] = "$label: " . $x->getMessage();
                $data[$col] = $old[$col] ?? null;
                continue;
            }
            if (!empty($f['required']) && $langName !== 'Kiswahili' && in_array($data[$col], ['', null], true)) {
                $bad[] = "$label is needed.";
            }
        }
    }
    return [$data, $bad];
}

function read_value(string $col, array $f, mixed $old): mixed
{
    $raw = post($col, 500000);
    $max = $f['max'] ?? 190;
    $file = $col . '__file';
    switch ($f['type']) {
        case 'checkbox':
            return $raw === '1' ? 1 : 0;
        case 'rich':
            return clean_html(preg_replace('~src="' . preg_quote(url(''), '~') . '(uploads|assets)/~', 'src="$1/', $raw));
        case 'image':
        case 'logo':
            if (has_file($file)) {
                return upload_image($_FILES[$file], $f['type'] === 'logo');
            }
            return preg_match('~^(https://|uploads/|assets/)[^"\'<>\\\\]+$~', $raw) && !str_contains($raw, '..') ? mb_substr($raw, 0, 255) : '';
        case 'pdf':
            return has_file($file) ? upload_pdf($_FILES[$file]) : (isset($_POST[$col . '__clear']) ? '' : (string) $old);
        case 'number':
            return $raw === '' ? (empty($f['null']) ? 0 : null) : max(0, min(4000000000, (int) $raw));
        case 'range':
            return max($f['min'], min($f['maxv'], (int) $raw));
        case 'color':
            return preg_match('/^#[0-9a-f]{6}$/i', $raw) ? strtolower($raw) : (string) $old;
        case 'date':
            return read_date($raw, 'Y-m-d', 'Y-m-d');
        case 'time':
            return read_date($raw, 'H:i', 'H:i:s');
        case 'datetime':
            return read_date($raw, 'Y-m-d\TH:i', 'Y-m-d H:i:s');
        case 'select':
            if (!array_key_exists($raw, field_options($f))) {
                throw new UploadError('please choose from the list.');
            }
            return $raw === '' && !empty($f['null']) ? null : $raw;
        case 'textarea':
            return mb_substr(str_replace("\r", '', $raw), 0, $f['max'] ?? 5000);
        case 'youtube':
            if (youtube_id($raw) === '') {
                throw new UploadError('this does not look like a YouTube link.');
            }
            return 'https://www.youtube.com/watch?v=' . youtube_id($raw);
        case 'link':
            if ($raw !== '' && safe_link($raw) === '') {
                throw new UploadError('this link is not allowed.');
            }
            return mb_substr($raw, 0, $f['max'] ?? 255);
        case 'email':
            if ($raw !== '' && !filter_var($raw, FILTER_VALIDATE_EMAIL)) {
                throw new UploadError('this email address does not look right.');
            }
            return $raw;
        default:
            return mb_substr($raw, 0, $max);
    }
}

function read_date(string $raw, string $format, string $out): ?string
{
    $d = DateTimeImmutable::createFromFormat('!' . $format, substr($raw, 0, $format === 'H:i' ? 5 : ($format === 'Y-m-d' ? 10 : 16)));
    return $d ? $d->format($out) : null;
}

/** Several pictures from one file box. Returns [saved paths, problems]. */
function upload_many(string $field): array
{
    $paths = [];
    $bad = [];
    $all = $_FILES[$field] ?? [];
    foreach ((array) ($all['name'] ?? []) as $i => $name) {
        try {
            $paths[] = upload_image(array_map(static fn($col) => is_array($col) ? ($col[$i] ?? null) : null, $all));
        } catch (UploadError $x) {
            $bad[] = "$name: " . $x->getMessage();
        }
    }
    return [$paths, $bad];
}
