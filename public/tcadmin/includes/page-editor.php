<?php
/**
 * The page editor: which texts and pictures belong to which page, how they are read, previewed and saved.
 * A box is named by where its content is kept:
 *   t-KEY wording (Text and labels), s-KEY a setting, p-NAME-FIELD a text in the pages table,
 *   h-ID-FIELD a slide of the homepage, m-ID-FIELD a ministry, v-ID-FIELD a service, d-ID-FIELD a leader, x-parts what was taken off the page.
 */
declare(strict_types=1);

/** Every page that can be edited: name => [title, address, groups of boxes, other modules that feed the page, parts of the page, file and name for a page of one item]. */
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
    $contact = $top('contact', 'label title intro') + $t(['call_us' => 'Phone', 'whatsapp_us' => 'WhatsApp', 'visit_us' => 'Address']) + $s('phone', 'address');
    // Rows of a list that can be changed right on the page: one group of boxes for each row.
    $list_rows = static function (string $module, string $letter, string $names, string $where) : array {
        $mod = require ROOT . "/tcadmin/modules/$module.php";
        $o = [];
        foreach (rows("SELECT * FROM {$mod['table']} WHERE $where") as $r) {
            foreach (explode(' ', $names) as $x) {
                $f = $mod['fields'][$x];
                unset($f['help'], $f['half']);
                $o[$mod['singular'] . ': ' . ($r['name_en'] ?? $r['name'])]["$letter-{$r['id']}-$x"] = $f + ['need' => $module];
            }
        }
        return $o;
    };
    $services = $list_rows('timetable', 'v', 'name description', 'is_active = 1 ORDER BY day_of_week, start_time IS NULL, start_time, sort_order');
    $services_home = array_map(static fn($g) => array_filter($g, static fn($k) => str_ends_with($k, '-name'), ARRAY_FILTER_USE_KEY), $services);
    $one = static fn(string $table, string $order): string => (string) val("SELECT slug FROM $table WHERE " . ($table === 'ministries' ? 'is_active = 1' : "status = 'published'") . ($table === 'news' || $table === 'articles' ? ' AND published_at <= NOW()' : '') . " ORDER BY $order LIMIT 1");
    $slug = $one('ministries', "slug = 'zones', sort_order, id");
    $home_parts = [];
    foreach ((static fn() => require ROOT . '/tcadmin/modules/homepage.php')()['groups']['show']['fields'] as $k => $f) {
        $home_parts[substr($k, 10)] = $f['label'];
    }
    $contact_parts = ['cards' => 'Contact boxes', 'map' => 'Map'];
    $prayer = $top('prayer', 'label title intro');
    $online = $s('online_prayer_show', 'online_prayer_link', 'online_prayer_when') + $t(['online_title' => 'Heading', 'online_text' => 'Text', 'online_join' => 'Button']);
    $app = $top('app', 'label title intro') + $t(['app_install' => 'Install button', 'app_how' => 'Steps button']);
    $list = static fn(string $menu, array $main, array $more = []): array => ['Top of the page' => $t([$menu => 'Page title']) + $main] + ($more ? ['Other words' => $t($more)] : []);

    $pages = [
        'home' => ['Homepage', '', $slides + [
            'Next service' => $show('countdown') + $t(['next_service' => 'Before a service', 'live_now' => 'During a service', 'live_title' => 'Button']),
            'Welcome' => $show('welcome') + $top('welcome', 'label title') + $t(['welcome_text' => 'Text']) + $s('pastor_photo') + $t(['about_pastor_link' => 'Button']),
            'Weekly timetable' => $show('timetable') + $top('timetable', 'label title intro') + $t(['timetable_full' => 'Button']),
            'Ministries' => $show('ministries') + $top('ministries', 'label title intro'),
            'Latest sermon' => $show('sermon') + $top('sermon') + $t(['sermon_all' => 'Button', 'sermon_channel' => 'YouTube link']),
            'News' => $show('news') + $top('news'),
            'Events' => $show('events') + $top('events'),
            'Scripture of the day' => $show('scripture') + $top('scripture', 'label') + $s('home_scripture_image'),
            'Books' => $show('books') + $top('books'),
            'Testimonies' => $show('testimonies') + $top('testimony'),
            'Prayer' => $show('prayer') + $t(['prayer_label' => 'Small label', 'prayer_home_title' => 'Heading', 'prayer_home_text' => 'Text', 'prayer_share' => 'First button', 'appt_ask' => 'Second button']) + $s('home_prayer_image'),
            'Online prayer' => $online,
            'Install as an app' => $show('app') + $app,
            'Social media' => $show('social') + $top('social'),
            'Contact' => $show('contact') + $contact + $t(['f_send' => 'Button']),
            'Shared button' => $t(['view_all' => 'Button "View all"']),
        ] + $services_home + $list_rows('ministries', 'm', 'name summary image', 'is_active = 1 ORDER BY sort_order LIMIT 3'), ['slides', 'timetable', 'special', 'ministries', 'sermons', 'news', 'events', 'scriptures', 'books', 'testimonies'], ['hero' => '!Large pictures'] + $home_parts + ['online' => 'Online prayer'] + $contact_parts],
        'about' => ['About us', 'about', [
            'Top of the page' => $t(['about_title' => 'Page title', 'about_label' => 'Small label']) + $p('history') + $t(['about_pastor_link' => 'Button']),
            'Vision and mission' => $t(['about_values_label' => 'Small label', 'about_values_title' => 'Heading']),
            'Vision' => $p('vision', false), 'Mission' => $p('mission', false),
            'What we believe' => $t(['about_beliefs_label' => 'Small label']) + $p('beliefs'),
            'Tanzania Assemblies of God' => $s('affiliation') + $p('tag'),
            'On Google' => $t(['about_seo_title' => 'Title in search results', 'about_seo_text' => 'Text in search results']),
        ], ['pastor'], ['main' => '!Our history', 'values' => 'Vision and mission', 'vision' => 'Vision', 'mission' => 'Mission', 'beliefs' => 'What we believe', 'tag' => 'Tanzania Assemblies of God']],
        'pastor' => ['Pastor and leaders', 'pastor', [
            'Senior pastor' => $t(['leaders_title' => 'Page title']) + $s('pastor_photo', 'pastor_name', 'pastor_title', 'pastor_bio', 'pastor_welcome'),
            'Buttons' => $t(['nav_sermons' => 'First button', 'appt_ask' => 'Second button']),
            'Leaders' => $t(['leaders_label' => 'Small label', 'leaders_team' => 'Heading']),
        ] + $list_rows('leaders', 'd', 'name role bio photo', 'is_active = 1 ORDER BY sort_order, id'), ['pastor', 'leaders'], ['main' => '!Senior pastor', 'leaders' => 'Leaders']],
        'services' => ['Service times', 'services', [
            'Top of the page' => $t(['services_title' => 'Page title', 'services_label' => 'Small label', 'services_heading' => 'Heading', 'services_intro' => 'Text', 'timetable_intro' => 'Text about the time']),
            'Contact' => $t(['contact_label' => 'Small label', 'visit_us' => 'Heading', 'visit_text' => 'Text', 'call_us' => 'Phone', 'whatsapp_us' => 'WhatsApp']) + $s('phone', 'address') + $t(['directions' => 'Button']),
            'On Google' => $t(['services_seo_title' => 'Title in search results', 'services_seo_text' => 'Text in search results, after the Sunday times']),
        ] + $services, ['timetable', 'special'], ['main' => '!Service times', 'contact' => 'Contact'] + $contact_parts],
        'ministries' => ['Ministries', 'ministries', $list('nav_ministries', $top('ministries', 'label title intro')) + $list_rows('ministries', 'm', 'name summary image', 'is_active = 1 ORDER BY sort_order, id'), ['ministries'], ['main' => '!List of ministries']],
        'ministry-single' => ['The page of one ministry', 'ministries/' . $slug, ['Every ministry page' => $t(['ministries_label' => 'Small label', 'ministry_join' => 'Button', 'ministry_leader' => 'Leader', 'ministry_other' => 'Heading of the other ministries'])] + $list_rows('ministries', 'm', 'name summary body leader_name image', 'slug = ' . db()->quote($slug)),
            ['ministries'], ['main' => '!About the ministry', 'verse' => 'Quotation', 'more' => 'More about the ministry', 'others' => 'Other ministries'], ['ministry-single', $slug]],
        'zones' => ['Zones', 'ministries/zones', ['Zones' => $top('zones', 'label title intro') + $t(['zone_usher' => 'Word before a name', 'zone_office' => 'Button'])] + $list_rows('ministries', 'm', 'name summary body leader_name image', "slug = 'zones' AND is_active = 1"),
            ['ministries', 'zones'], ['main' => '!About the zones', 'verse' => 'Quotation', 'more' => 'More about the zones', 'zones' => '!List of zones', 'others' => 'Other ministries'], ['ministry-single', 'zones']],
        'sermons' => ['Sermons', 'sermons', $list('nav_sermons', $top('sermon', 'label title intro') + $s('live_image'), ['live_title' => 'Watch live, heading', 'live_text' => 'Watch live, text', 'sermon_channel' => 'YouTube button', 'filter' => 'Filter button']), ['sermons'], ['live' => 'Watch live', 'main' => '!List of sermons']],
        'sermon-single' => ['The page of one sermon', 'sermons/' . ($slug = $one('sermons', 'sermon_date DESC, id DESC')), ['Every sermon page' => $t(['sermon_preacher' => 'Preacher', 'sermon_series' => 'Series', 'share' => 'Sharing', 'nav_sermons' => 'Small label of the other sermons', 'sermon_more' => 'Heading of the other sermons'])], ['sermons'], ['more' => 'More sermons'], ['sermon-single', $slug]],
        'news' => ['News', 'news', $list('nav_news', $top('news', 'title intro') + $t(['news_label' => 'Small label', 'news_all' => 'First choice of the list'])), ['news', 'categories'], ['main' => '!List of news']],
        'news-single' => ['The page of one news story', 'news/' . ($slug = $one('news', 'published_at DESC')), ['Every news page' => $t(['share' => 'Sharing', 'news_label' => 'Small label of the other news', 'related' => 'Heading of the other news'])], ['news'], ['more' => 'More news'], ['news-single', $slug]],
        'articles' => ['Articles', 'articles', $list('nav_articles', $top('articles', 'title intro') + $t(['articles_label' => 'Small label', 'articles_all' => 'First choice of the list'])), ['articles', 'categories'], ['main' => '!List of articles']],
        'article-single' => ['The page of one article', 'articles/' . ($slug = $one('articles', 'published_at DESC')), ['Every article page' => $t(['written_by' => 'Before the name', 'share' => 'Sharing', 'articles_label' => 'Small label of the other articles', 'related' => 'Heading of the other articles', 'about_pastor_link' => 'Button'])], ['articles'], ['more' => 'More articles'], ['article-single', $slug]],
        'books' => ['Books', 'books', $list('nav_books', $top('books', 'label title intro')), ['books'], ['main' => '!List of books']],
        'events' => ['Events', 'events', $list('nav_events', $top('events', 'label title intro')) + ['Lists' => $t(['events_upcoming' => 'Small label of the coming events', 'events_past' => 'Heading of the past events', 'events_none' => 'While there are none'])], ['events', 'special'], ['main' => '!Coming events', 'past' => 'Past events']],
        'gallery' => ['Gallery', 'gallery', ['Top of the page' => $t(['gallery_title' => 'Page title', 'gallery_label' => 'Small label', 'gallery_heading' => 'Heading'])], ['gallery'], ['main' => '!Albums']],
        'prayer' => ['Prayer', 'prayer', [
            'Online prayer' => $online,
            'Top of the page' => $t(['nav_prayer' => 'Page title']) + $prayer + $t(['prayer_call' => 'Phone box']),
            'Form' => $t(['f_name' => 'Name', 'f_phone' => 'Phone', 'f_email_opt' => 'Email', 'prayer_request' => 'Request', 'prayer_confidential' => 'Confidential', 'prayer_private' => 'Privacy', 'prayer_send' => 'Button']),
            'On Google' => $t(['prayer_seo_title' => 'Title in search results', 'prayer_seo_text' => 'Text in search results']),
        ], [], ['online' => 'Online prayer', 'main' => '!Prayer request', 'phone' => 'Phone box']],
        'neno-la-leo' => ['Scripture of the day', 'neno-la-leo', ['Top of the page' => $t(['scripture_label' => 'Page title']) + $s('home_scripture_image') + $t(['prayer_share' => 'First button', 'nav_articles' => 'Second button']),
            'On Google' => $t(['word_seo_title' => 'Title in search results', 'word_seo_text' => 'Text in search results, before the verse'])], ['scriptures'], ['main' => '!Scripture']],
        'misingi-ya-imani' => ['What we believe', 'misingi-ya-imani', ['What we believe' => $p('beliefs') + $t(['about_beliefs_label' => 'Small label']),
            'On Google' => $t(['beliefs_seo_title' => 'Title in search results', 'beliefs_seo_text' => 'Text in search results'])], [], ['main' => '!What we believe']],
        'appointment' => ['Appointments', 'appointment', [
            'Top of the page' => $t(['nav_appointment' => 'Page title']) + $top('appt', 'label title intro') + $t(['appt_urgent' => 'Phone box, heading', 'appt_urgent_text' => 'Phone box, text']),
            'Form' => $t(['appt_type' => 'Type', 'appt_choose' => 'Type, first line', 'appt_date' => 'Day', 'appt_part' => 'Time of day', 'f_name' => 'Name', 'f_phone' => 'Phone', 'f_email_opt' => 'Email', 'appt_reach' => 'How to answer', 'appt_area' => 'Where the visitor lives', 'appt_details' => 'More details', 'appt_private' => 'Privacy', 'appt_send' => 'Button']),
        ], ['apptypes'], ['main' => '!Appointment', 'phone' => 'Phone box']],
        'testimonies' => ['Testimonies', 'testimonies', $list('nav_testimonies', $t(['testimony_label' => 'Small label', 'testimony_title' => 'Heading', 'testimony_intro' => 'Text']), ['testimony_share' => 'Form, heading', 'testimony_invite' => 'Form, text', 'testimony_review' => 'Form, note', 'testimony_yours' => 'Form, story', 'testimony_location' => 'Form, place']), ['testimonies'], ['stories' => 'Testimonies', 'main' => '!Form']],
        'give' => ['Give', 'give', [
            'Bank account' => $t(['give_here' => 'Heading']) + $s('bank_logo', 'bank_name', 'bank_account', 'bank_holder') + $t(['give_account' => 'Words above the number', 'give_holder' => 'Words above the name', 'give_copy' => 'Copy button', 'give_step1' => 'Step 1', 'give_step2' => 'Step 2', 'give_step3' => 'Step 3', 'give_send_wa' => 'WhatsApp button', 'give_send_mail' => 'Email button']),
            'Giving' => $p('give') + $t(['give_ask' => 'Button']), 'Verse' => $t(['give_verse' => 'Verse', 'give_verse_ref' => 'Where it is written'])], [], ['bank' => 'Bank account', 'main' => '!Giving', 'verse' => 'Verse']],
        'contact' => ['Contact', 'contact', [
            'Top of the page' => $t(['nav_contact' => 'Page title']) + $contact + $t(['visit_text' => 'Where we are', 'directions' => 'First button', 'appt_ask' => 'Second button']),
            'Form' => $t(['contact_form_title' => 'Heading', 'f_name' => 'Name', 'f_phone' => 'Phone', 'f_email_opt' => 'Email', 'f_subject' => 'Subject', 'f_message' => 'Message', 'f_send' => 'Button']),
            'Questions' => $t(['ask_label' => 'Small label', 'ask_title' => 'Heading', 'ask_where' => 'Question 1', 'ask_where_a' => 'Answer 1. {address} becomes the address', 'ask_sunday' => 'Question 2', 'ask_sunday_a' => 'Answer 2. {times} comes from the timetable', 'ask_week' => 'Question 3', 'ask_week_a' => 'Answer 3',
                'ask_book' => 'Question 4', 'ask_book_a' => 'Answer 4', 'ask_pastor' => 'Question 5', 'ask_pastor_a' => 'Answer 5', 'ask_prayer' => 'Question 6', 'ask_prayer_a' => 'Answer 6', 'ask_give' => 'Question 7', 'ask_give_a' => 'Answer 7']),
            'On Google' => $t(['contact_seo_title' => 'Title in search results', 'contact_seo_text' => 'Text in search results']),
        ], [], ['main' => '!Contact form', 'questions' => 'Questions'] + $contact_parts],
        'app' => ['Install the app', 'app', [
            'Top of the page' => $t(['nav_app' => 'Page title']) + $app,
            'Steps, one on each line' => $t(['app_steps_title' => 'Small label', 'app_android' => 'Android, heading', 'app_android_steps' => 'Android, steps', 'app_iphone' => 'iPhone, heading', 'app_iphone_steps' => 'iPhone, steps', 'app_computer' => 'Computer, heading', 'app_computer_steps' => 'Computer, steps', 'app_inside' => 'Note below']),
            'Sharing, also in the popup' => $t(['app_share_title' => 'Heading', 'app_share_text' => 'Text', 'app_copy' => 'Copy button', 'app_send' => 'WhatsApp button']),
            'Popup of the Install app button' => $t(['app_popup' => 'Text']),
        ], [], ['main' => '!Install', 'steps' => 'Steps', 'share' => 'Sharing']],
        'common' => ['Menu and bottom of every page', '', [
            'Menu' => $t(['nav_home' => 'Home', 'nav_about' => 'About (opens a list)', 'nav_about_us' => 'About us', 'nav_pastor' => 'Pastor and leaders', 'nav_ministries' => 'Ministries', 'nav_testimonies' => 'Testimonies', 'nav_services' => 'Service times', 'nav_sermons' => 'Sermons', 'nav_events' => 'Events',
                'nav_more' => 'More (opens a list)', 'nav_news' => 'News', 'nav_articles' => 'Articles', 'nav_books' => 'Books', 'nav_gallery' => 'Gallery', 'nav_give' => 'Give', 'nav_appointment' => 'Appointments', 'nav_contact' => 'Contact', 'nav_app' => 'Install app', 'nav_app_button' => 'Install button at the top', 'nav_prayer' => 'Prayer button']),
            'Bottom of the page' => $t(['news_letter_title' => 'Newsletter, heading', 'news_letter_text' => 'Newsletter, text', 'news_letter_hint' => 'Newsletter, box', 'news_letter_button' => 'Newsletter, button']) + $s('footer_text') + $t(['footer_links' => 'First list', 'footer_connect' => 'Second list', 'footer_times' => 'Service times', 'footer_location' => 'Location', 'rights' => 'Last line'])
                + (setting('visits_on') === '1' ? $t(['cookie_text' => 'Cookie bar, text', 'cookie_yes' => 'Cookie bar, accept button', 'cookie_no' => 'Cookie bar, decline', 'cookie_link' => 'Link that opens the cookie bar']) : []),
        ], [], ['newsletter' => 'Newsletter']],
    ];
    foreach ($pages['common'][2]['Menu'] as $k => $f) { // every link of the menu can be taken out, except Home, the two lists and the Prayer button
        $to = ['t-nav_about_us' => 'about', 't-nav_about' => '', 't-nav_home' => '', 't-nav_more' => '', 't-nav_prayer' => ''][$k] ?? substr($k, 6);
        if ($to !== '') {
            $pages['common'][4]["nav-$to"] = 'Menu link ' . trim(strtok(lang_defaults('en')[substr($k, 2)], '('));
        }
    }
    $pages = array_filter($pages, static fn($x) => !isset($x[5]) || $x[5][1] !== ''); // nothing published yet: no page to show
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
    $tables = [];
    foreach (array_diff(BOX_TABLES, ['p']) as $table => $letter) {
        $tables[$letter] = array_column(rows("SELECT * FROM $table"), null, 'id');
    }
    $now = [];
    foreach ($fields as $name => $f) {
        foreach (field_columns($name, $f) as $col => $langName) {
            [$from, $key, $x] = explode('-', $col, 3) + [2 => ''];
            $now[$col] = (string) match ($from) {
                't' => ($custom[substr($key, 0, -3)]['text_' . substr($key, -2)] ?? '') ?: lang_defaults(substr($key, -2))[substr($key, 0, -3)] ?? '',
                's' => settings_all()[$key] ?? '',
                'p' => $texts[$key][$x] ?? '',
                default => $tables[$from][$key][$x] ?? '',
            };
        }
    }
    return $now;
}

/** Check what was typed. Only boxes of this page are read, everything else in $sent is ignored. Returns [parts, problems]. */
function editor_read(array $fields, array $sent): array
{
    $_POST = array_filter($sent, 'is_string'); // the usual form checks read from here
    $parts = ['labels' => [], 'settings' => []] + array_fill_keys(array_keys(BOX_TABLES), []);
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
                $parts[array_search($from, BOX_TABLES, true)][$key][$x] = $v;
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
    foreach (array_diff(array_keys(BOX_TABLES), ['pages']) as $table) {
        foreach ($parts[$table] as $id => $data) {
            update($table, $data, (int) $id);
        }
    }
    db()->commit();
}

/** Boxes whose words can be typed in the preview: name => [number, is it formatted text]. */
function editor_marks(array $fields): array
{
    $o = [];
    foreach ($fields as $name => $f) {
        if (in_array($f['type'], ['text', 'textarea', 'rich'], true)) {
            $o[$name] = [count($o), $f['type'] === 'rich'];
        }
    }
    return $o;
}

/** What was taken off the page, checked: name => hidden or deleted. A part whose title starts with "!" always stays. */
function editor_parts(array $page, mixed $sent): array
{
    $may = array_filter($page[4], static fn($x) => $x[0] !== '!') + array_filter(editor_fields($page), static fn($k) => (bool) preg_match('/^[tp]-/', $k), ARRAY_FILTER_USE_KEY);
    return array_filter(array_intersect_key(is_array($sent) ? $sent : [], $may), static fn($x) => $x === 'hidden' || $x === 'deleted');
}

function editor_save_parts(string $name, array $off): void
{
    $all = json_decode(setting('page_parts'), true) ?: [];
    $all[$name] = $off;
    save_setting('page_parts', json_encode(array_filter($all), JSON_UNESCAPED_UNICODE));
}
