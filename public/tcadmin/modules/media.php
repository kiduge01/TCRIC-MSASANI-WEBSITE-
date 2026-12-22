<?php
/** Every picture on the site. Replace swaps one picture everywhere it is used. */
$places = static fn(int $n): string => $n . ($n === 1 ? ' place' : ' places');
return ['kind' => 'custom', 'title' => 'Media library',
    'save' => static function () use ($places): void {
        if (post('do') === 'add') {
            [$paths, $bad] = upload_many('photos');
            log_activity('uploaded', 'media', null, count($paths) . ' pictures');
            flash(count($paths) . ' uploaded.' . ($bad ? ' ' . implode(' ', $bad) : ''), $bad ? 'bad' : 'ok');
            return;
        }
        $r = row('SELECT * FROM media WHERE id = ?', [(int) post('id')]);
        if (!$r) {
            return;
        }
        $used = media_usage($r['path']);
        if (post('do') === 'replace') {
            try {
                $new = upload_image($_FILES['image'] ?? []);
            } catch (UploadError $x) {
                flash($x->getMessage(), 'bad');
                return;
            }
            $wasLogo = $r['path'] === setting('site_logo');
            media_swap($r['path'], $new);
            settings_all(true);
            if ($wasLogo) {
                require_once ROOT . '/tcadmin/includes/branding.php';
                refresh_brand_files($new);
            }
            flash($used ? 'Replaced in ' . $places(count($used)) . ' on the website.' : 'Replaced.');
            log_activity('replaced', 'media', (int) $r['id'], $r['title']);
        } elseif (post('do') === 'delete') {
            if ($used) {
                flash('This picture is still used in: ' . implode(', ', array_slice($used, 0, 6)) . '. Use Replace, or change it there first.', 'bad');
                return;
            }
            flash('Picture deleted.');
            log_activity('deleted', 'media', (int) $r['id'], $r['title']);
        } else {
            return;
        }
        q('DELETE FROM media WHERE id = ?', [(int) $r['id']]);
        delete_file($r['path']);
    },
    'show' => static function () use ($places): void {
        $term = get('q', 80);
        $per = 24;
        $page = max(1, (int) get('page'));
        $total = (int) val('SELECT COUNT(*) FROM media WHERE title LIKE ?', [like($term)]);
        $list = rows('SELECT * FROM media WHERE title LIKE ? ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?', [like($term), $per, ($page - 1) * $per]);
        ?>
<p class="intro">Every picture on the website is here. Replace changes a picture everywhere it is used, in one step.</p>
<div class="bar"><form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="do" value="add"><input type="file" name="photos[]" multiple required accept="image/jpeg,image/png,image/webp" aria-label="Pictures to upload"><button class="b">Upload</button></form>
<form method="get"><input type="hidden" name="m" value="media"><input type="search" name="q" value="<?= e($term) ?>" placeholder="Search" aria-label="Search"><button class="b ghost">Search</button></form></div>
<?php if (!$list): ?><p class="card">No pictures found.</p><?php endif ?>
<div class="lib">
<?php foreach ($list as $r): $n = count(media_usage($r['path'])); $size = $r['width'] ? $r['width'] . ' × ' . $r['height'] . ', ' . round($r['size_bytes'] / 1024) . ' KB' : (str_starts_with($r['path'], 'http') ? 'Online picture' : 'SVG'); ?>
<figure class="card"><img src="<?= e(thumb_url($r['path'])) ?>" alt="" loading="lazy"><figcaption><b title="<?= e($r['title']) ?>"><?= e($r['title']) ?></b><small><?= e($size) ?><br><?= $n ? 'Used in ' . $places($n) : 'Not used' ?></small><div class="row">
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="do" value="replace"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><label class="b ghost sm">Replace<input class="sr" type="file" name="image" accept="image/jpeg,image/png,image/webp" data-autosubmit></label></form>
<form method="post" data-confirm="Delete this picture?"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="b link">Delete</button></form></div></figcaption></figure>
<?php endforeach ?>
</div>
        <?= pagination($total, $per, $page);
    }];
