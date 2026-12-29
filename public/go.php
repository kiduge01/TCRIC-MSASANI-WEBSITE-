<?php
/** Short addresses for the names people search for. Each one moves on to the real page, so search engines count only that page. */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$to = ['maombi' => ['prayer', 'sw'], 'neno-la-mungu-la-leo' => ['neno-la-leo', 'sw'], 'tag-msasani' => ['about', ''], 'paschal-mande' => ['pastor', '']][strtolower((string) ($_GET['to'] ?? ''))] ?? ['', ''];
$lang = in_array($_GET['lang'] ?? '', ['en', 'sw'], true) ? $_GET['lang'] : $to[1];
header('Location: ' . ($lang === '' ? abs_url($to[0]) : lang_address($to[0], $lang, ['lang' => $lang])), true, 301);
