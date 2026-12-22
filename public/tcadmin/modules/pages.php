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
        [$parts, $bad] = editor_read(editor_fields($page), $sent);
        if ($bad) {
            exit(json_encode(['error' => implode(' ', $bad)]));
        }
        editor_save($parts);
        log_activity('updated', 'pages', null, $page[0]);
        exit(json_encode(['ok' => true]));
    },
    'show' => static function (): void {
        $pages = editor_pages();
        $on = isset($pages[get('p')]) ? get('p') : 'home';
        [$title, $path, $groups, $more] = $pages[$on];
        $values = editor_values(editor_fields($pages[$on]));
        $names = ['slides' => 'Hero slides', 'timetable' => 'Service times', 'special' => 'Special dates', 'scriptures' => 'Scripture of the day', 'apptypes' => 'Appointment types'];
        ?>
<div class="pe" data-pe="<?= e($on) ?>" data-lang="en" data-size="desktop" data-view="edit" data-preview="<?= e(url('tcadmin/preview.php')) ?>" data-save="<?= e(admin_url('pages')) ?>">
<div class="pbar">
  <label class="ppage"><span class="sr">Page</span><select data-page><?php foreach ($pages as $k => $x): ?><option value="<?= e(admin_url('pages', ['p' => $k])) ?>"<?= $k === $on ? ' selected' : '' ?>><?= e($x[0]) ?></option><?php endforeach ?></select></label>
  <div class="seg" role="group" aria-label="Language"><button type="button" data-l="en" aria-pressed="true">English</button><button type="button" data-l="sw" aria-pressed="false">Kiswahili</button></div>
  <div class="seg sizes" role="group" aria-label="Preview size"><button type="button" data-s="phone" aria-pressed="false">Mobile</button><button type="button" data-s="tablet" aria-pressed="false">Tablet</button><button type="button" data-s="desktop" aria-pressed="true">Desktop</button></div>
  <a class="b ghost sm" href="<?= e(url($path)) ?>" target="_blank" rel="noopener">Open the page</a>
</div>
<form class="boxes" data-live autocomplete="off">
  <p class="help">Type here and watch the page change. Visitors see it only after you save. You can also tap any words in the preview to find their box. Some words, such as a button, are used on several pages and change on all of them.</p>
  <?php $first = true; foreach ($groups as $g => $fields): ?>
  <details class="card"<?= $first ? ' open' : '' ?>><summary><?= e($g) ?><?= icon('down') ?></summary><div class="fields"><?php foreach ($fields as $k => $f) { echo draw_field($k, $f, $values); } ?></div></details>
  <?php $first = false; endforeach ?>
  <?php if ($more): ?><div class="card"><b>Also on this page</b><p class="help">These lists have their own pages in the admin.</p><p class="row"><?php foreach ($more as $m): ?><a class="b ghost sm" href="<?= e(admin_url($m)) ?>"><?= e($names[$m] ?? ucfirst($m)) ?></a><?php endforeach ?></p></div><?php endif ?>
</form>
<div class="stage"><iframe title="Preview of the page"></iframe><p class="pmsg" role="status" hidden></p></div>
<div class="psave"><div class="seg views" role="group" aria-label="Show"><button type="button" data-v="edit" aria-pressed="true">Edit</button><button type="button" data-v="look" aria-pressed="false">Preview</button></div><p data-state aria-live="polite">No changes yet</p><form method="post" data-confirm="Take back everything you typed since the last save?" data-yes="Take back"><button class="b link" data-undo hidden>Undo</button></form><button type="button" class="b" data-savenow disabled>Save</button></div>
</div>
<?php
    }];
