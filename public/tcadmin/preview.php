<?php
/** One public page with the unsaved changes of the page editor. Nothing is stored, and only a signed-in editor gets it. */
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/page-editor.php';
require_login();
$which = editor_pages()[post('p', 20)] ?? null;
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !can('pages') || !$which) {
    http_response_code(404);
    exit;
}
$lang = post('lang') === 'sw' ? 'sw' : 'en';
[$parts] = editor_read(editor_fields($which), json_decode(post('changes', 2000000), true) ?: []);
array_walk($parts, static fn($v, $part) => draft($part, $v));
settings_all(true);
lang($lang);
csrf_token();
session_write_close();

// From here on it is an ordinary visit to the page: without this the page would take the request for a filled-in form.
$_POST = $_GET = $_FILES = $_COOKIE = [];
$_SESSION = ['csrf' => ''];
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = url($which[1]);
require ROOT . '/' . ($which[1] ?: 'index') . '.php';
