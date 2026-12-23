<?php
/** The page editor: boxes on one side, the real page on the other. */
declare(strict_types=1);
require_once ROOT . '/tcadmin/includes/page-editor.php';
return ['kind' => 'custom', 'title' => 'Page editor', 'wide' => true,
    'save' => static function (): void {
        header('Content-Type: application/json; charset=utf-8');
        $name = post('p', 20);
        $page = editor_pages()[$name] ?? null;
        $sent = json_decode(post('changes', 2000000), true);
        if (!$page || !is_array($sent)) {
            exit(json_encode(['error' => 'Nothing was saved. Reload the page and try again.']));
        }
        $off = isset($sent['x-parts']) ? json_decode((string) $sent['x-parts'], true) : null;
        [$parts, $bad] = editor_read(editor_fields($page), $sent);
        if ($bad) {
            exit(json_encode(['error' => implode(' ', $bad)]));
        }
        editor_save($parts);
        if (is_array($off)) {
            editor_save_parts($name, editor_parts($page, $off));
        }
        log_activity('updated', 'pages', null, $page[0]);
        exit(json_encode(['ok' => true]));
    },
    'show' => static function (): void {
        $pages = editor_pages();
        $on = isset($pages[get('p')]) ? get('p') : 'home';
        [$title, $path, $groups, $more, $parts] = $pages[$on];
        $fields = editor_fields($pages[$on]);
        $values = editor_values($fields);
        $names = ['slides' => 'Hero slides', 'timetable' => 'Service times', 'special' => 'Special dates', 'scriptures' => 'Scripture of the day', 'apptypes' => 'Appointment types'];
        $link = static fn(string $m): array => [$names[$m] ?? ucfirst($m), admin_url($m)];
        // Where the lists of a part come from, for words that cannot be typed on the page itself.
        $from = ['hero' => 'slides', 'timetable' => 'special', 'sermon' => 'sermons', 'news' => 'news', 'events' => 'events', 'scripture' => 'scriptures', 'books' => 'books', 'testimonies' => 'testimonies', 'stories' => 'testimonies', 'zones' => 'zones', 'ministries' => 'ministries', 'others' => 'ministries', 'verse' => 'ministries', 'past' => 'events', 'leaders' => 'leaders'];
        $info = [];
        foreach ($parts as $k => $label) {
            $m = $from[$k] ?? ($more[0] ?? '');
            $info[$k] = ['label' => ltrim($label, '!'), 'off' => $label[0] !== '!' && ($on !== 'home' || isset($fields["s-home_show_$k"]) || in_array($k, ['online', 'cards', 'map'], true)), 'from' => $m !== '' && can($m) ? $link($m) : null];
        }
        // Words that also stand on other pages.
        $shared = [];
        foreach ($pages as $k => $x) {
            foreach ($k === $on ? [] : array_intersect_key(editor_fields($x), $fields) as $box => $f) {
                $shared[$box][] = $x[0];
            }
        }
        $data = ['marks' => array_keys(editor_marks($fields)), 'parts' => $info ?: new stdClass(), 'shared' => $shared ?: new stdClass(), 'from' => array_map($link, array_values($more))];
        ?>
<div class="pe" data-pe="<?= e($on) ?>" data-lang="en" data-size="desktop" data-view="edit" data-info="<?= e(json_encode($data, JSON_UNESCAPED_UNICODE)) ?>" data-preview="<?= e(url('tcadmin/preview.php')) ?>" data-save="<?= e(admin_url('pages')) ?>">
<div class="pbar">
  <label class="ppage"><span class="sr">Page</span><select data-page><?php foreach ($pages as $k => $x): ?><option value="<?= e(admin_url('pages', ['p' => $k])) ?>"<?= $k === $on ? ' selected' : '' ?>><?= e($x[0]) ?></option><?php endforeach ?></select></label>
  <div class="seg" role="group" aria-label="Language"><button type="button" data-l="en" aria-pressed="true">English</button><button type="button" data-l="sw" aria-pressed="false">Kiswahili</button></div>
  <div class="seg sizes" role="group" aria-label="Preview size"><button type="button" data-s="phone" aria-pressed="false">Mobile</button><button type="button" data-s="tablet" aria-pressed="false">Tablet</button><button type="button" data-s="desktop" aria-pressed="true">Desktop</button></div>
  <a class="b ghost sm" href="<?= e(url($path)) ?>" target="_blank" rel="noopener">Open the page</a>
</div>
<form class="boxes" data-live autocomplete="off">
  <input type="hidden" name="x-parts" value="<?= e(json_encode(parts_off($on) ?: new stdClass())) ?>">
  <p class="help">Tap any words or picture on the page to change them right there, or use the boxes below. Visitors see your changes only after you save.</p>
  <div class="card" data-gone hidden><b>Hidden and deleted parts</b><p class="help">Visitors do not see these. Nothing is lost: bring a part back whenever you like.</p><ul></ul></div>
  <div class="card" data-pics hidden><b>Pictures on this page</b><p class="help">Tap a picture to change it.</p><div class="pics"></div></div>
  <?php $first = true; foreach ($groups as $g => $fields): ?>
  <details class="card"<?= $first ? ' open' : '' ?>><summary><?= e($g) ?><?= icon('down') ?></summary><div class="fields"><?php foreach ($fields as $k => $f) { echo draw_field($k, $f, $values); } ?></div></details>
  <?php $first = false; endforeach ?>
  <?php if ($more): ?><div class="card"><b>Also on this page</b><p class="help">These lists have their own pages in the admin.</p><p class="row"><?php foreach ($more as $m): ?><a class="b ghost sm" href="<?= e(admin_url($m)) ?>"><?= e($names[$m] ?? ucfirst($m)) ?></a><?php endforeach ?></p></div><?php endif ?>
</form>
<section class="sel" aria-label="What you tapped" hidden></section>
<div class="stage"><iframe title="Preview of the page"></iframe><p class="pmsg" role="status" hidden></p></div>
<div class="psave"><div class="seg views" role="group" aria-label="Show"><button type="button" data-v="look" aria-pressed="false">Page</button><button type="button" data-v="edit" aria-pressed="true">All boxes</button></div><p data-state aria-live="polite">No changes yet</p><form method="post" data-confirm="Take back everything you typed since the last save?" data-yes="Take back"><button class="b link" data-undo hidden>Undo</button></form><button type="button" class="b" data-savenow disabled>Save</button></div>
</div>
<?php
    }];
