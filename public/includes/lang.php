<?php
/**
 * English / Kiswahili.
 * Default wording is in /lang/en.php and /lang/sw.php. Changes made in
 * Admin > Text & Labels are stored in the translations table and win.
 */
declare(strict_types=1);

function lang(?string $use = null): string
{
    static $lang = null;
    if ($use !== null) { // chosen by the program, for a preview or a message to somebody else
        return $lang = $use;
    }
    if ($lang !== null) {
        return $lang;
    }
    $ask = $_GET['lang'] ?? '';
    if (in_array($ask, ['en', 'sw'], true)) {
        if (!headers_sent()) {
            setcookie('lang', $ask, ['expires' => time() + 31536000, 'path' => url(''), 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax']);
        }
        return $lang = $ask;
    }
    $cookie = $_COOKIE['lang'] ?? '';
    return $lang = in_array($cookie, ['en', 'sw'], true) ? $cookie : (setting('default_lang') === 'sw' ? 'sw' : 'en');
}

function lang_defaults(string $lang): array
{
    static $cache = [];
    return $cache[$lang] ??= require ROOT . "/lang/$lang.php";
}

/** Translate a label. Extra values replace {name} markers. */
function t(string $key, array $vars = []): string
{
    static $custom = null;
    if ($custom === null) {
        $custom = array_column(rows('SELECT tkey, text_en, text_sw FROM translations'), null, 'tkey');
        foreach (draft('labels') as $k => $texts) {
            $custom[$k] = $texts + ($custom[$k] ?? []);
        }
    }
    if (in_page() && !part("t-$key")) {
        return '';
    }
    $l = lang();
    $text = $custom[$key]["text_$l"] ?? '';
    if ($text === '') {
        $text = lang_defaults($l)[$key] ?? lang_defaults('en')[$key] ?? $key;
    }
    foreach ($vars as $k => $v) {
        $text = str_replace('{' . $k . '}', (string) $v, $text);
    }
    return $vars ? $text : mark("t-$key", $text);
}

/** Do something in another language, for example write to a visitor in the language they use. */
function in_lang(string $lang, callable $do): mixed
{
    $was = lang();
    lang($lang);
    try {
        return $do();
    } finally {
        lang($was);
    }
}

/** Field from a database row in the visitor's language; falls back to the other language if empty. */
function l(array $row, string $field): string
{
    $first = lang();
    $other = $first === 'sw' ? 'en' : 'sw';
    if (isset($row['_part']) && in_page() && !part("{$row['_part']}-$field")) {
        return '';
    }
    $text = (string) (($row["{$field}_$first"] ?? '') ?: ($row["{$field}_$other"] ?? ''));
    return isset($row['_box']) ? mark("{$row['_box']}-$field", $text) : $text;
}

function day_name(int $n): string { return t('day_' . $n); }

function format_date(string|DateTimeInterface $d, bool $year = true): string
{
    $d = $d instanceof DateTimeInterface ? $d : new DateTimeImmutable($d);
    return $d->format('j') . ' ' . t('month_' . $d->format('n')) . ($year ? ' ' . $d->format('Y') : '');
}

/** 7:00 AM in English; the Swahili clock (saa 1:00 asubuhi) in Kiswahili. */
function format_time(string|DateTimeInterface $d): string
{
    $d = $d instanceof DateTimeInterface ? $d : new DateTimeImmutable($d);
    if (lang() === 'en') {
        return $d->format('g:i A');
    }
    $h = (int) $d->format('G');
    $part = match (true) {
        $h >= 4 && $h < 12  => 'asubuhi',
        $h >= 12 && $h < 16 => 'mchana',
        $h >= 16 && $h < 19 => 'jioni',
        default             => 'usiku',
    };
    return 'saa ' . ((($h + 5) % 12) + 1) . ':' . $d->format('i') . ' ' . $part;
}
