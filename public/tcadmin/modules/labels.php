<?php
/** Wording of menus, headings, buttons and messages. Only changed wording is stored. */
return ['kind' => 'custom', 'title' => 'Text and labels',
    'save' => static function (): void {
        $en = lang_defaults('en');
        $sw = lang_defaults('sw');
        $new = json_decode(post('changes', 500000), true); // sent as one value: hosts limit the number of boxes in a form
        foreach (is_array($new) ? $new : [] as $k => $v) {
            if (!isset($en[$k]) || !is_array($v)) {
                continue;
            }
            $clean = static fn(string $l, string $was): string => ($t = trim((string) ($v[$l] ?? ''))) === $was ? '' : mb_substr($t, 0, 1000);
            [$a, $b] = [$clean('en', $en[$k]), $clean('sw', $sw[$k] ?? '')];
            q('DELETE FROM translations WHERE tkey = ?', [$k]);
            if ($a !== '' || $b !== '') {
                q('INSERT INTO translations (tkey, text_en, text_sw) VALUES (?, ?, ?)', [$k, $a, $b]);
            }
        }
        log_activity('updated', 'labels');
        flash('Saved. The website shows the changes now.');
    },
    'show' => static function (): void {
        $custom = array_column(rows('SELECT * FROM translations'), null, 'tkey');
        $sw = lang_defaults('sw');
        echo '<p class="intro">Menu names, headings, buttons and messages. Empty a box to bring back the original wording. Keep words in {curly brackets} as they are.</p>'
            . '<div class="bar"><input type="search" data-find placeholder="Find a word" aria-label="Find a word"></div><form method="post" class="card" data-labels>' . csrf_field() . '<input type="hidden" name="changes"><div class="labels head2"><b>English</b><b>Kiswahili</b></div>';
        foreach (lang_defaults('en') as $k => $en) {
            echo '<div class="labels" data-k="' . e($k) . '">';
            foreach (['en' => ($custom[$k]['text_en'] ?? '') ?: $en, 'sw' => ($custom[$k]['text_sw'] ?? '') ?: ($sw[$k] ?? '')] as $l => $v) {
                $a = 'lang="' . $l . '" data-l="' . $l . '" maxlength="1000" aria-label="' . e(($l === 'en' ? 'English: ' : 'Kiswahili: ') . $en) . '"';
                echo mb_strlen($v) > 55 ? "<textarea rows=\"3\" $a>" . e($v) . '</textarea>' : "<input $a value=\"" . e($v) . '">';
            }
            echo '</div>';
        }
        echo '<div class="savebar"><button class="b">Save changes</button></div></form>';
    }];
