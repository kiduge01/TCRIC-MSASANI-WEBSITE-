<?php
/** JSON for the picture chooser and for pictures added inside the text editor. */
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';
$u = user();
header('Content-Type: application/json; charset=utf-8');
$answer = static function (array $data, int $code = 200): never {
    http_response_code($code);
    exit(json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
};
if (!$u || $u['must_change_password'] || !can('media')) {
    $answer(['error' => 'Please sign in again.'], 403);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        $answer(['error' => 'The page was open for too long. Reload it and try again.'], 400);
    }
    try {
        $path = upload_image($_FILES['image'] ?? []);
        log_activity('uploaded', 'media', null, $path);
        $answer(['path' => $path, 'url' => media_url($path)]);
    } catch (UploadError $x) {
        $answer(['error' => $x->getMessage()], 422);
    }
}
$answer(array_map(static fn($r) => ['path' => $r['path'], 'title' => $r['title'], 'thumb' => thumb_url($r['path'])],
    rows('SELECT path, title FROM media WHERE title LIKE ? ORDER BY created_at DESC, id DESC LIMIT 60', [like(get('q', 80))])));
