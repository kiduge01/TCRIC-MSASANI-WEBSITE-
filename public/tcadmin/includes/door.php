<?php
/** Shared look of the sign-in, password and reset pages. */
declare(strict_types=1);

function door(string $title, string $body, string $error = ''): never
{
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>' . e($title) . ' | ' . e(setting('church_short')) . ' Admin</title>'
        . '<link rel="icon" href="' . e(url('site-icon-32.png')) . '"><link rel="stylesheet" href="' . e(asset('tcadmin/assets/admin.css')) . '"></head>'
        . '<body class="door"><main><img src="' . e(logo_url('light')) . '" alt="' . e(setting('church_name')) . '"><h1>' . e($title) . '</h1>' . flash_html() . ($error !== '' ? '<p class="notice bad" role="alert">' . e($error) . '</p>' : '') . $body . '</main></body></html>';
    exit;
}

function door_input(string $name, string $label, string $type, string $auto, string $value = ''): string
{
    return "<label>$label<input type=\"$type\" name=\"$name\" required autocomplete=\"$auto\" maxlength=\"190\" value=\"" . e($value) . '"></label>';
}

/** A password exactly as typed (no trimming). */
function typed(string $key): string { return is_string($_POST[$key] ?? null) ? $_POST[$key] : ''; }
