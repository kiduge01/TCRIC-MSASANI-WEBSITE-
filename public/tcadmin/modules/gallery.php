<?php
/** Albums, with their photos added in groups at the bottom of the album page. */
$photos = static function (array $a): string {
    $o = '<form class="card" method="post" enctype="multipart/form-data">' . csrf_field() . '<input type="hidden" name="extra" value="add"><h2>Add photos</h2><p>You can choose up to 20 photos at once (JPG, PNG or WebP, up to 5 MB each).</p><div class="row pick"><input type="file" name="photos[]" multiple required accept="image/jpeg,image/png,image/webp" aria-label="Photos"><button class="b">Upload photos</button></div></form>';
    $pics = rows('SELECT * FROM gallery_images WHERE album_id = ? ORDER BY sort_order, id', [$a['id']]);
    if (!$pics) {
        return $o;
    }
    $o .= '<form class="card" method="post">' . csrf_field() . '<input type="hidden" name="extra" value="edit"><h2>Photos in this album</h2><div class="photos">';
    foreach ($pics as $p) {
        $n = 'p[' . (int) $p['id'] . ']';
        $o .= '<div><img src="' . e(thumb_url($p['image'])) . '" alt="" loading="lazy"><label>Caption, English<input name="' . $n . '[en]" maxlength="255" value="' . e($p['caption_en']) . '"></label><label>Caption, Kiswahili<input name="' . $n . '[sw]" maxlength="255" value="' . e($p['caption_sw']) . '"></label>'
            . '<label>Order<input type="number" min="0" name="' . $n . '[order]" value="' . (int) $p['sort_order'] . '"></label><label class="tick"><input type="checkbox" name="' . $n . '[remove]" value="1"><span>Remove from album</span></label></div>';
    }
    return $o . '</div><div class="savebar"><button class="b">Save photos</button></div></form>';
};
$savePhotos = static function (array $a): void {
    $album = (int) $a['id'];
    if (post('extra') === 'add') {
        $n = (int) val('SELECT COALESCE(MAX(sort_order), 0) FROM gallery_images WHERE album_id = ?', [$album]);
        [$paths, $bad] = upload_many('photos');
        foreach ($paths as $path) {
            insert('gallery_images', ['album_id' => $album, 'image' => $path, 'sort_order' => ++$n]);
        }
        log_activity('added photos to', 'gallery', $album, count($paths) . ' photos');
        flash(count($paths) . ' added.' . ($bad ? ' ' . implode(' ', $bad) : ''), $bad ? 'bad' : 'ok');
        return;
    }
    foreach ((array) ($_POST['p'] ?? []) as $id => $p) {
        if (!is_array($p)) {
            continue;
        }
        if (!empty($p['remove'])) {
            q('DELETE FROM gallery_images WHERE id = ? AND album_id = ?', [(int) $id, $album]);
        } else {
            $text = static fn(string $k): string => is_string($p[$k] ?? null) ? mb_substr(trim($p[$k]), 0, 255) : '';
            q('UPDATE gallery_images SET caption_en = ?, caption_sw = ?, sort_order = ? WHERE id = ? AND album_id = ?', [$text('en'), $text('sw'), max(0, (int) $text('order')), (int) $id, $album]);
        }
    }
    log_activity('updated photos in', 'gallery', $album);
    flash('Photos saved.');
};
return ['kind' => 'crud', 'title' => 'Gallery', 'singular' => 'Album', 'table' => 'gallery_albums', 'name' => 'title_en', 'order' => 'album_date IS NULL, album_date DESC, id DESC',
    'intro' => 'Save the album first, then add its photos at the bottom of the album page.', 'view' => static fn($r) => $r['is_active'] ? 'gallery/' . $r['slug'] : '',
    'list' => ['cover_image' => ['', 'image'], 'title_en' => ['Album', 'link'], 'id' => ['Photos', 'fn', static fn($r) => (string) val('SELECT COUNT(*) FROM gallery_images WHERE album_id = ?', [(int) $r['id']])], 'album_date' => ['Date', 'date'], 'is_active' => ['Showing', 'yes']],
    'extra' => $photos, 'extra_save' => $savePhotos,
    'fields' => [
        'title' => ['label' => 'Album name', 'type' => 'text', 'l' => true, 'required' => true],
        'description' => ['label' => 'Description', 'type' => 'textarea', 'l' => true],
        'cover_image' => ['label' => 'Cover (optional)', 'type' => 'image', 'help' => 'Without a cover, one of the photos is used.'],
        'album_date' => ['label' => 'Date', 'type' => 'date', 'half' => true],
        'is_active' => ['label' => 'Show on the website', 'type' => 'checkbox', 'default' => '1', 'half' => true],
        'slug' => ['label' => 'Web address', 'type' => 'slug', 'help' => 'Leave empty to make it from the name.'],
    ]];
