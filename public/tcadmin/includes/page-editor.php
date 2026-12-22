<?php
/**
 * The page editor: which texts and pictures belong to which page, how they are read, previewed and saved.
 * A box is named by where its content is kept:
 *   t-KEY wording (Text and labels), s-KEY a setting, p-NAME-FIELD a text in the pages table, h-ID-FIELD a slide of the homepage.
 */
declare(strict_types=1);

/** Every page that can be edited: name => [title, address, groups of boxes, other modules that feed the page]. */
function editor_pages(): array
{
    $settings = [];
    foreach (['pastor', 'homepage', 'settings'] as $file) {
        foreach ((require ROOT . "/tcadmin/modules/$file.php")['groups'] as $g) {
            foreach ($g['fields'] as $k => $f) {
                unset($f['half'], $f['help']);
                $settings[$k] = $f + ['need' => $file];
            }
        }
    }
    $s = static fn(string ...$keys): array => array_combine(array_map(static fn($k) => "s-$k", $keys), array_map(static fn($k) => $settings[$k], $keys));
    $show = static fn(string $k): array => ["s-home_show_$k" => ['label' => 'Show this part'] + $settings["home_show_$k"]];
    $t = static function (array $labels): array {
        $o = [];
        foreach ($labels as $k => $label) {
            $long = mb_strlen(lang_defaults('en')[$k]) > 55 || str_contains(lang_defaults('en')[$k], "\n");
            $o["t-$k"] = ['label' => $label, 'type' => $long ? 'textarea' : 'text', 'l' => true, 'max' => 1000, 'rows' => str_contains(lang_defaults('en')[$k], "\n") ? 6 : 3];
        }
        return $o;
    };
    $p = static fn(string $slug, bool $picture = true): array => ["p-$slug-title" => ['label' => 'Heading', 'type' => 'text', 'l' => true, 'required' => true], "p-$slug-body" => ['label' => 'Text', 'type' => 'rich', 'l' => true]]
        + ($picture ? ["p-$slug-image" => ['label' => 'Picture', 'type' => 'image']] : []);
    $head = ['label' => 'Small label', 'title' => 'Heading', 'intro' => 'Text'];
    $top = static function (string $prefix, string $parts = 'label title') use ($t, $head): array { // the usual label, heading and text of a section
        $o = [];
        foreach (explode(' ', $parts) as $x) {
            $o["{$prefix}_$x"] = $head[$x];
        }
        return $t($o);
    };
    $slides = [];
    foreach (rows('SELECT id FROM hero_slides WHERE is_active = 1 ORDER BY sort_order, id') as $i => $r) {
        $slides['Large picture ' . ($i + 1)] = ["h-{$r['id']}-title" => ['label' => 'Title', 'type' => 'text', 'l' => true, 'required' => true], "h-{$r['id']}-subtitle" => ['label' => 'Short text', 'type' => 'textarea', 'l' => true, 'max' => 250],
            "h-{$r['id']}-button_text" => ['label' => 'Button text', 'type' => 'text', 'l' => true, 'max' => 60], "h-{$r['id']}-button_link" => ['label' => 'Button link', 'type' => 'link'], "h-{$r['id']}-image" => ['label' => 'Picture', 'type' => 'image']];
    }
    $contact = $top('contact', 'label title intro');
    $prayer = $top('prayer', 'label title intro');
    $online = $s('online_prayer_show', 'online_prayer_link', 'online_prayer_when') + $t(['online_title' => 'Heading', 'online_text' => 'Text', 'online_join' => 'Button']);
    $app = $top('app', 'label title intro') + $t(['app_install' => 'Install button', 'app_how' => 'Steps button']);
    $list = static fn(string $menu, array $main, array $more = []): array => ['Top of the page' => $t([$menu => 'Page title']) + $main] + ($more ? ['Other words' => $t($more)] : []);

    $pages = [
        'home' => ['Homepage', '', $slides + [
            'Next service' => $show('countdown') + $t(['next_service' => 'Before a service', 'live_now' => 'During a service', 'live_title' => 'Button']),
            'Welcome' => $show('welcome') + $top('welcome') + $s('pastor_photo', 'pastor_welcome') + $t(['about_pastor_link' => 'Button']),
            'Weekly timetable' => $show('timetable') + $top('timetable', 'label title intro') + $t(['timetable_full' => 'Button']),
            'Ministries' => $show('ministries') + $top('ministries', 'label title intro'),
            'Latest sermon' => $show('sermon') + $top('sermon') + $t(['sermon_all' => 'Button', 'sermon_channel' => 'YouTube link']),
            'News' => $show('news') + $top('news'),
            'Events' => $show('events') + $top('events'),
            'Scripture of the day' => $show('scripture') + $top('scripture', 'label') + $s('home_scripture_image'),
            'Books' => $show('books') + $top('books'),
            'Testimonies' => $show('testimonies') + $top('testimony'),
            'Prayer' => $show('prayer') + $prayer + $t(['prayer_send' => 'First button', 'appt_ask' => 'Second button']) + $s('home_prayer_image'),
            'Online prayer' => $online,
            'Install as an app' => $show('app') + $app,
            'Social media' => $show('social') + $top('social'),
            'Contact' => $show('contact') + $contact + $t(['f_send' => 'Button']),
            'Shared button' => $t(['view_all' => 'Button "View all"']),
        ], ['slides', 'timetable', 'special', 'ministries', 'sermons', 'news', 'events', 'scriptures', 'books', 'testimonies']],
        'about' => ['About us', 'about', [
            'Top of the page' => $t(['about_title' => 'Page title', 'about_label' => 'Small label']) + $p('history') + $t(['about_pastor_link' => 'Button']),
            'Vision and mission' => $t(['about_values_label' => 'Small label', 'about_values_title' => 'Heading']),
            'Vision' => $p('vision', false), 'Mission' => $p('mission', false),
            'What we believe' => $t(['about_beliefs_label' => 'Small label']) + $p('beliefs'),
            'Tanzania Assemblies of God' => $s('affiliation') + $p('tag'),
        ], ['pastor']],
        'pastor' => ['Pastor and leaders', 'pastor', [
            'Senior pastor' => $t(['leaders_title' => 'Page title']) + $s('pastor_photo', 'pastor_name', 'pastor_title', 'pastor_bio', 'pastor_welcome'),
            'Buttons' => $t(['nav_sermons' => 'First button', 'appt_ask' => 'Second button']),
            'Leaders' => $t(['leaders_label' => 'Small label', 'leaders_team' => 'Heading']),
        ], ['pastor', 'leaders']],
        'services' => ['Service times', 'services', [
            'Top of the page' => $t(['services_title' => 'Page title', 'services_label' => 'Small label', 'services_heading' => 'Heading', 'services_intro' => 'Text', 'timetable_intro' => 'Text about the time']),
            'Contact' => $contact + $t(['directions' => 'Button']),
        ], ['timetable', 'special']],
        'ministries' => ['Ministries', 'ministries', $list('nav_ministries', $top('ministries', 'label title intro')) + ['Zones (on the page of the zones)' => $top('zones', 'label title intro')], ['ministries', 'zones']],
        'sermons' => ['Sermons', 'sermons', $list('nav_sermons', $top('sermon', 'label') + $t(['sermon_all' => 'Heading']) + $s('live_image'), ['live_title' => 'Watch live, heading', 'live_text' => 'Watch live, text', 'sermon_channel' => 'YouTube button', 'filter' => 'Filter button']), ['sermons']],
        'news' => ['News', 'news', $list('nav_news', $top('news')), ['news', 'categories']],
        'articles' => ['Articles', 'articles', $list('nav_articles', $top('articles')), ['articles', 'categories']],
        'books' => ['Books', 'books', $list('nav_books', $top('books')), ['books']],
        'events' => ['Events', 'events', $list('nav_events', $top('events')), ['events']],
        'gallery' => ['Gallery', 'gallery', ['Top of the page' => $t(['gallery_title' => 'Page title', 'gallery_label' => 'Small label', 'gallery_heading' => 'Heading'])], ['gallery']],
        'prayer' => ['Prayer', 'prayer', [
            'Online prayer' => $online,
            'Top of the page' => $t(['nav_prayer' => 'Page title']) + $prayer + $t(['prayer_call' => 'Phone box']),
            'Form' => $t(['f_name' => 'Name', 'f_phone' => 'Phone', 'f_email_opt' => 'Email', 'prayer_request' => 'Request', 'prayer_confidential' => 'Confidential', 'prayer_send' => 'Button']),
        ], []],
        'appointment' => ['Appointments', 'appointment', [
            'Top of the page' => $t(['nav_appointment' => 'Page title']) + $top('appt', 'label title intro') + $t(['appt_urgent' => 'Phone box, heading', 'appt_urgent_text' => 'Phone box, text']),
            'Form' => $t(['appt_type' => 'Type', 'appt_choose' => 'Type, first line', 'appt_date' => 'Day', 'appt_part' => 'Time of day', 'f_name' => 'Name', 'f_phone' => 'Phone', 'f_email_opt' => 'Email', 'appt_reach' => 'How to answer', 'appt_area' => 'Where the visitor lives', 'appt_details' => 'More details', 'appt_private' => 'Privacy', 'appt_send' => 'Button']),
        ], ['apptypes']],
        'testimonies' => ['Testimonies', 'testimonies', $list('nav_testimonies', $t(['testimony_label' => 'Small label', 'testimony_title' => 'Heading', 'testimony_intro' => 'Text']), ['testimony_share' => 'Form, heading', 'testimony_review' => 'Form, text', 'testimony_yours' => 'Form, story', 'testimony_location' => 'Form, place']), ['testimonies']],
        'give' => ['Give', 'give', ['Giving' => $p('give') + $t(['give_ask' => 'Button']), 'Verse' => $t(['give_verse' => 'Verse', 'give_verse_ref' => 'Where it is written'])], []],
        'contact' => ['Contact', 'contact', [
            'Top of the page' => $t(['nav_contact' => 'Page title']) + $contact + $t(['directions' => 'First button', 'appt_ask' => 'Second button']),
            'Form' => $t(['contact_form_title' => 'Heading', 'f_name' => 'Name', 'f_phone' => 'Phone', 'f_email_opt' => 'Email', 'f_subject' => 'Subject', 'f_message' => 'Message', 'f_send' => 'Button']),
            'Contact boxes' => $t(['call_us' => 'Phone', 'whatsapp_us' => 'WhatsApp', 'visit_us' => 'Address']) + $s('phone', 'address'),
        ], []],
        'app' => ['Install the app', 'app', [
            'Top of the page' => $t(['nav_app' => 'Page title']) + $app,
            'Steps, one on each line' => $t(['app_steps_title' => 'Small label', 'app_android' => 'Android, heading', 'app_android_steps' => 'Android, steps', 'app_iphone' => 'iPhone, heading', 'app_iphone_steps' => 'iPhone, steps', 'app_computer' => 'Computer, heading', 'app_computer_steps' => 'Computer, steps', 'app_inside' => 'Note below']),
            'Sharing, also in the popup' => $t(['app_share_title' => 'Heading', 'app_share_text' => 'Text', 'app_copy' => 'Copy button', 'app_send' => 'WhatsApp button']),
            'Popup of the Install app button' => $t(['app_popup' => 'Text']),
        ], []],
        'common' => ['Menu and bottom of every page', '', [
            'Menu' => $t(['nav_home' => 'Home', 'nav_about' => 'About (opens a list)', 'nav_about_us' => 'About us', 'nav_pastor' => 'Pastor and leaders', 'nav_ministries' => 'Ministries', 'nav_testimonies' => 'Testimonies', 'nav_services' => 'Service times', 'nav_sermons' => 'Sermons', 'nav_events' => 'Events',
                'nav_more' => 'More (opens a list)', 'nav_news' => 'News', 'nav_articles' => 'Articles', 'nav_books' => 'Books', 'nav_gallery' => 'Gallery', 'nav_give' => 'Give', 'nav_appointment' => 'Appointments', 'nav_contact' => 'Contact', 'nav_app' => 'Install app, also the button at the top', 'nav_prayer' => 'Prayer button']),
            'Bottom of the page' => $t(['news_letter_title' => 'Newsletter, heading', 'news_letter_hint' => 'Newsletter, box']) + $s('footer_text') + $t(['footer_links' => 'First list', 'footer_connect' => 'Second list', 'footer_times' => 'Service times', 'footer_location' => 'Location', 'rights' => 'Last line']),
        ], []],
    ];
    // Leave out what this person may not change elsewhere either.
    foreach ($pages as &$page) {
        $page[2] = array_filter(array_map(static fn($g) => array_filter($g, static fn($f) => !isset($f['need']) || can($f['need'])), $page[2]));
        $page[3] = array_filter($page[3], 'can');
    }
    return $pages;
}

/** Every box of one page: name => field. */
function editor_fields(array $page): array { return array_merge(...array_values($page[2])); }

/** What is on the website now, by box name (with _en and _sw). */
function editor_values(array $fields): array
{
    $custom = array_column(rows('SELECT * FROM translations'), null, 'tkey');
    $texts = array_column(rows('SELECT * FROM pages'), null, 'slug');
    $slides = array_column(rows('SELECT * FROM hero_slides'), null, 'id');
    $now = [];
    foreach ($fields as $name => $f) {
        foreach (field_columns($name, $f) as $col => $langName) {
            [$from, $key, $x] = explode('-', $col, 3) + [2 => ''];
            $now[$col] = (string) match ($from) {
                't' => ($custom[substr($key, 0, -3)]['text_' . substr($key, -2)] ?? '') ?: lang_defaults(substr($key, -2))[substr($key, 0, -3)] ?? '',
                's' => settings_all()[$key] ?? '',
                'p' => $texts[$key][$x] ?? '',
                'h' => $slides[$key][$x] ?? '',
            };
        }
    }
    return $now;
}

/** Check what was typed. Only boxes of this page are read, everything else in $sent is ignored. Returns [parts, problems]. */
function editor_read(array $fields, array $sent): array
{
    $_POST = array_filter($sent, 'is_string'); // the usual form checks read from here
    $parts = ['labels' => [], 'settings' => [], 'pages' => [], 'hero_slides' => []];
    $bad = [];
    foreach ($fields as $name => $f) {
        foreach (field_columns($name, $f) as $col => $langName) {
            if (!isset($_POST[$col])) {
                continue;
            }
            $label = $f['label'] . ($langName ? " ($langName)" : '');
            try {
                $v = read_value($col, $f, null);
            } catch (UploadError $x) {
                $bad[] = "$label: " . $x->getMessage();
                continue;
            }
            if (!empty($f['required']) && $langName !== 'Kiswahili' && (string) $v === '') {
                $bad[] = "$label is needed.";
                continue;
            }
            [$from, $key, $x] = explode('-', $col, 3) + [2 => ''];
            if ($from === 't') { // wording that is the same as the original is not stored
                [$k, $l] = [substr($key, 0, -3), substr($key, -2)];
                $parts['labels'][$k]["text_$l"] = $v === (lang_defaults($l)[$k] ?? '') ? '' : $v;
            } elseif ($from === 's') {
                $parts['settings'][$key] = (string) $v;
            } else {
                $parts[$from === 'p' ? 'pages' : 'hero_slides'][$key][$x] = $v;
            }
        }
    }
    return [$parts, $bad];
}

function editor_save(array $parts): void
{
    db()->beginTransaction();
    foreach ($parts['labels'] as $k => $texts) {
        $new = $texts + (row('SELECT text_en, text_sw FROM translations WHERE tkey = ?', [$k]) ?? []) + ['text_en' => '', 'text_sw' => ''];
        q('DELETE FROM translations WHERE tkey = ?', [$k]);
        if ($new['text_en'] !== '' || $new['text_sw'] !== '') {
            q('INSERT INTO translations (tkey, text_en, text_sw) VALUES (?, ?, ?)', [$k, $new['text_en'], $new['text_sw']]);
        }
    }
    $old = settings_all();
    foreach ($parts['settings'] as $k => $v) {
        save_setting($k, $v);
    }
    if (isset($parts['settings']['pastor_photo'])) { // a new photo of the pastor also clears what belonged to the old one
        (require ROOT . '/tcadmin/modules/pastor.php')['after']($old, $parts['settings'] + $old);
    }
    foreach ($parts['pages'] as $slug => $data) {
        update('pages', $data, (int) val('SELECT id FROM pages WHERE slug = ?', [$slug]));
    }
    foreach ($parts['hero_slides'] as $id => $data) {
        update('hero_slides', $data, (int) $id);
    }
    db()->commit();
}
