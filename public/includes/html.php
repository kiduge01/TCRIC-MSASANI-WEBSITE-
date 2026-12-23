<?php
/** Safe rich text, icons and the building blocks shared by the public pages. */
declare(strict_types=1);

/** Keep only harmless formatting from the rich-text editor. Runs when content is saved. */
function clean_html(string $html): string
{
    if (trim(strip_tags($html, '<img>')) === '') {
        return '';
    }
    $allowed = ['p' => [], 'br' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [], 'h2' => [], 'h3' => [], 'h4' => [],
                'ul' => [], 'ol' => [], 'li' => [], 'blockquote' => [], 'a' => ['href'], 'img' => ['src', 'alt'], 'hr' => []];
    needs_dom();
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8"><div id="r">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $root = $doc->getElementById('r') ?? $doc->getElementsByTagName('div')->item(0);
    if (!$root) {
        return '';
    }
    $walk = static function (DOMNode $node) use (&$walk, $allowed, $doc): void {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMText) {
                continue;
            }
            if (!$child instanceof DOMElement || in_array(strtolower($child->nodeName), ['script', 'style', 'iframe', 'object', 'embed', 'form', 'svg', 'math', 'template', 'noscript'], true)) {
                $node->removeChild($child);
                continue;
            }
            $tag = strtolower($child->nodeName);
            // Quill marks bullet lists as <ol><li data-list="bullet">: turn them into real <ul> lists.
            if ($tag === 'ol' && $child->getElementsByTagName('li')->length && $child->getElementsByTagName('li')->item(0)->getAttribute('data-list') === 'bullet') {
                $ul = $doc->createElement('ul');
                while ($child->firstChild) {
                    $ul->appendChild($child->firstChild);
                }
                $node->replaceChild($ul, $child);
                $child = $ul;
                $tag = 'ul';
            }
            $walk($child);
            if (!isset($allowed[$tag])) {
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }
            foreach (iterator_to_array($child->attributes) as $attr) {
                $value = trim($attr->value);
                $isLink = in_array($attr->name, ['href', 'src'], true);
                if (!in_array($attr->name, $allowed[$tag], true)
                    || ($isLink && preg_match('~^[^/?#]*:~', $value) && !preg_match($attr->name === 'src' ? '~^https?://~i' : '~^(https?://|mailto:|tel:)~i', $value))) {
                    $child->removeAttribute($attr->name);
                }
            }
            if ($tag === 'a') {
                $child->setAttribute('rel', 'noopener');
            }
            if ($tag === 'img' && $child->getAttribute('src') === '') {
                $node->removeChild($child);
            }
        }
    };
    $walk($root);
    $out = '';
    foreach ($root->childNodes as $c) {
        $out .= $doc->saveHTML($c);
    }
    return trim(str_replace(['<p><br></p>', "\u{FEFF}"], '', $out));
}

/** Saved rich text, ready to print. Local images get the right folder in front and load lazily. */
function rich(string $html): string
{
    return preg_replace_callback('~<img([^>]*?)src="([^"]+)"~i', static fn($m) => '<img loading="lazy"' . $m[1] . 'src="' . e(media_url(html_entity_decode($m[2]))) . '"', $html);
}

/** Splits rich text at its first quotation: [before, quotation, source of the quotation, after]. The last of several quotation lines is the source. */
function split_quote(string $html): array
{
    if (!preg_match('~^(.*?)((?:<blockquote>.*?</blockquote>\s*)+)(.*)$~s', $html, $m)) {
        return [$html, '', '', ''];
    }
    preg_match_all('~<blockquote>(.*?)</blockquote>~s', $m[2], $q);
    $lines = array_values(array_filter(array_map(static fn($x) => trim(html_entity_decode(strip_tags($x), ENT_QUOTES | ENT_HTML5)), $q[1])));
    $source = count($lines) > 1 ? array_pop($lines) : '';
    return [$m[1], implode(' ', $lines), $source, $m[3]];
}

/** Rich text where every Heading 3 becomes a point that opens and closes. Text without headings prints as usual. */
function fold(string $html): string
{
    $parts = preg_split('~<h3>(.*?)</h3>~s', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    $out = rich($parts[0]);
    for ($i = 1; $i < count($parts); $i += 2) {
        $out .= '<details' . ($i === 1 ? ' open' : '') . '><summary><h3>' . $parts[$i] . '</h3>' . icon('down') . '</summary><div>' . rich($parts[$i + 1]) . '</div></details>';
    }
    return $out;
}

function icon(string $name, string $class = ''): string
{
    static $p = [
        'phone' => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'pin' => '<path d="M12 21s7-6.3 7-11a7 7 0 1 0-14 0c0 4.700 7 11 7 11z"/><circle cx="12" cy="10" r="2.500"/>',
        'arrow' => '<path d="M7 17 17 7M8 7h9v9"/>', 'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>', 'close' => '<path d="M6 6l12 12M18 6 6 18"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>', 'send' => '<path d="M21 3 3 10l7 3 3 7zM10 13l4-4"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>', 'calendar' => '<rect x="4" y="5" width="16" height="16" rx="2"/><path d="M16 3v4M8 3v4M4 11h16"/>',
        'link' => '<path d="M10 14a4 4 0 0 0 6 0l3-3a4 4 0 0 0-6-6l-1 1M14 10a4 4 0 0 0-6 0l-3 3a4 4 0 0 0 6 6l1-1"/>', 'left' => '<path d="m15 6-6 6 6 6"/>', 'right' => '<path d="m9 6 6 6-6 6"/>', 'down' => '<path d="m6 9 6 6 6-6"/>',
        'heart' => '<path d="M12 20S4 15 4 9.500A4.500 4.500 0 0 1 12 7a4.500 4.500 0 0 1 8 2.500C20 15 12 20 12 20z"/>', 'users' => '<circle cx="9" cy="8" r="3.500"/><path d="M2.500 20a6.500 6.500 0 0 1 13 0M16 4.800a3.500 3.500 0 0 1 0 6.400M18 14.500a6.500 6.500 0 0 1 3.500 5.500"/>',
        'book' => '<path d="M12 6c-2-1.500-5-2-9-2v14c4 0 7 .5 9 2 2-1.500 5-2 9-2V4c-4 0-7 .5-9 2zM12 6v14"/>', 'music' => '<path d="M9 18V5l11-2v13"/><circle cx="6.500" cy="18" r="2.500"/><circle cx="17.500" cy="16" r="2.500"/>',
        'home' => '<path d="m3 11 9-7 9 7M6 9.500V20h12V9.500"/>', 'child' => '<circle cx="12" cy="6" r="3"/><path d="M5 11c4 2 10 2 14 0M12 12.500V16m0 0-3 5m3-5 3 5"/>', 'shield' => '<path d="M12 3l8 3v6c0 5-3.500 8-8 9-4.500-1-8-4-8-9V6z"/><path d="M12 8v7M9.500 10.500h5"/>',
        'pray' => '<path d="M12 4v9M12 13l-5 3-3 5M12 13l5 3 3 5M12 4c-2 1-3.500 4-4 8M12 4c2 1 3.500 4 4 8"/>', 'download' => '<path d="M12 4v11m0 0-4-4m4 4 4-4M5 20h14"/>', 'eye' => '<path d="M2.500 12S6 5.500 12 5.500 21.500 12 21.500 12 18 18.500 12 18.500 2.500 12 2.500 12z"/><circle cx="12" cy="12" r="3"/>', 'eye-off' => '<path d="M4 4l16 16M9.500 5.800A9.600 9.600 0 0 1 12 5.500c6 0 9.500 6.500 9.500 6.500a17 17 0 0 1-3 3.700M6 7.600A16.500 16.500 0 0 0 2.500 12S6 18.500 12 18.500a9.700 9.700 0 0 0 4-.9M10 10a3 3 0 0 0 4.100 4.200"/>', 'picture' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 17 5-5 4 4 3-3 4 4"/><circle cx="15.500" cy="9" r="1.200"/>', 'video' => '<rect x="3" y="6" width="12" height="12" rx="2.500"/><path d="m15 10.500 6-3.500v10l-6-3.500"/>', 'plus' => '<path d="M12 5v14M5 12h14"/>',
    ];
    static $solid = [
        'whatsapp' => 'M12 2a10 10 0 0 0-8.600 15L2 22l5.200-1.400A10 10 0 1 0 12 2zm0 18.200c-1.500 0-3-.4-4.200-1.200l-.3-.2-3.100.8.8-3-.2-.3A8.200 8.200 0 1 1 12 20.200zm4.500-6.100c-.2-.1-1.500-.7-1.700-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.700 6.700 0 0 1-3.300-2.900c-.3-.4.2-.4.7-1.300.1-.2 0-.3 0-.5l-.8-1.800c-.2-.5-.4-.4-.6-.4h-.5c-.2 0-.5.1-.7.300-.8.800-1 1.700-1 2.200 0 1.300 1 2.600 1.100 2.800.1.2 1.900 3 4.700 4.200 1.800.7 2.400.8 3.300.6.500-.1 1.500-.6 1.700-1.200.2-.6.2-1.100.2-1.200-.1-.1-.3-.2-.5-.3z',
        'facebook' => 'M14 8.500V6.800c0-.8.200-1.300 1.300-1.300H17V2.300C16.700 2.200 15.700 2 14.600 2 12.200 2 10.500 3.500 10.500 6.300v2.200H8V12h2.500v10H14V12h2.600l.4-3.500z',
        'youtube' => 'M22 7.500a2.700 2.700 0 0 0-1.900-1.900C18.400 5 12 5 12 5s-6.400 0-8.100.6A2.700 2.700 0 0 0 2 7.500 28 28 0 0 0 1.600 12 28 28 0 0 0 2 16.500a2.700 2.700 0 0 0 1.900 1.900C5.600 19 12 19 12 19s6.400 0 8.100-.6a2.700 2.700 0 0 0 1.900-1.900 28 28 0 0 0 .4-4.500 28 28 0 0 0-.4-4.500zM10 15V9l5.200 3z',
        'tiktok' => 'M16.500 2h-3.200v13.400a2.700 2.700 0 1 1-2.700-2.700c.3 0 .5 0 .8.1V9.500a6 6 0 1 0 5.100 5.900V8.600a7.500 7.500 0 0 0 4.300 1.400V6.800a4.300 4.300 0 0 1-4.300-4.300z',
        'instagram' => 'M12 7a5 5 0 1 0 0 10 5 5 0 0 0 0-10zm0 8.200a3.200 3.200 0 1 1 0-6.400 3.200 3.200 0 0 1 0 6.400zM17.300 5.500a1.200 1.200 0 1 0 0 2.400 1.200 1.200 0 0 0 0-2.400zM16.500 2h-9A5.500 5.500 0 0 0 2 7.500v9A5.500 5.500 0 0 0 7.500 22h9a5.500 5.500 0 0 0 5.500-5.500v-9A5.500 5.500 0 0 0 16.500 2zm3.700 14.500a3.700 3.700 0 0 1-3.700 3.700h-9a3.700 3.700 0 0 1-3.700-3.700v-9a3.700 3.700 0 0 1 3.700-3.700h9a3.700 3.700 0 0 1 3.700 3.700z',
        'x' => 'M17.700 3h3.100l-6.800 7.800L22 21h-6.300l-4.900-6.400L5.200 21H2.100l7.300-8.300L2 3h6.400l4.400 5.900zm-1.100 16.200h1.700L7.500 4.700H5.600z', 'play' => 'M8 5v14l11-7z',
    ];
    $cls = trim('ic ' . $class);
    if (isset($solid[$name])) {
        return '<svg class="' . $cls . '" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="' . $solid[$name] . '"/></svg>';
    }
    return '<svg class="' . $cls . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$name] ?? '') . '</svg>';
}

/** Image tag with alt text, lazy loading and smaller versions for phones. */
function img(?string $path, string $alt, string $sizes = '100vw', string $class = '', bool $eager = false): string
{
    $src = media_url($path);
    if ($src === '') {
        return '<span class="noimg ' . e($class) . '" role="img" aria-label="' . e($alt) . '">' . icon('shield') . '</span>';
    }
    $set = '';
    $full = $src;
    if (str_contains($src, 'images.unsplash.com')) {
        $size = static fn(int $w): string => preg_replace('/([?&])w=\d+/', '${1}w=' . $w, $src);
        $set = implode(', ', array_map(static fn($w) => $size($w) . " {$w}w", [480, 800, 1200, 1600]));
        $full = $size(1200);
    } elseif (str_starts_with((string) $path, 'uploads/') && ($small = thumb_path((string) $path)) && is_file(ROOT . '/' . $small)) {
        static $dims = [];
        $w = $dims[$path] ??= (int) val('SELECT width FROM media WHERE path = ?', [$path]);
        $set = $w > 640 ? url($small) . ' 640w, ' . $src . " {$w}w" : '';
    }
    return '<img src="' . e($full) . '"' . ($set ? ' srcset="' . e($set) . '" sizes="' . e($sizes) . '"' : '') . ' alt="' . e($alt) . '"'
        . ($class ? ' class="' . e($class) . '"' : '') . ($eager ? ' fetchpriority="high"' : ' loading="lazy"') . ' decoding="async">';
}

/** The pastor's photo, marked as temporary while it is a stock photo. */
function pastor_photo(string $sizes = '100vw', string $class = ''): string
{
    $temp = str_contains(setting('pastor_photo'), 'images.unsplash.com');
    return img(setting('pastor_photo'), setting_l('pastor_photo_text') ?: setting('pastor_name'), $sizes, $class)
        . ($temp ? '<span class="tempnote">' . e(t('temp_photo')) . '</span>' : '');
}

/** The online prayer room, or nothing while it is hidden or has no link. The times show only once they are written, one on each line. */
function online_prayer(): string
{
    $href = setting('online_prayer_link');
    if (!part('online') || setting('online_prayer_show') !== '1' || !preg_match('~^https://~i', $href)) {
        return '';
    }
    $when = array_filter(array_map('trim', explode("\n", setting_l('online_prayer_when'))));
    return '<div class="online glass"' . part_tag('online') . '><div class="oicon">' . icon('video') . '</div><div><h3>' . e(t('online_title')) . '</h3><p>' . e(t('online_text')) . '</p>' . ($when ? '<ul class="otimes">' . implode('', array_map(static fn($w) => '<li>' . icon('clock') . '<span>' . e($w) . '</span></li>', $when)) . '</ul><p class="ozone">' . e(t('timetable_intro')) . '</p>' : '')
        . '</div><a class="btn" href="' . e($href) . '" target="_blank" rel="noopener">' . icon('video') . '<span>' . e(t('online_join')) . '</span></a></div>';
}

function btn(string $href, string $label, string $class = ''): string
{
    if ($label === '') { // the words were taken off this page
        return '';
    }
    $ext = preg_match('~^https?://~i', $href) && !str_starts_with($href, abs_url(''));
    return '<a class="btn ' . e($class) . '" href="' . e($href) . '"' . ($ext ? ' target="_blank" rel="noopener"' : '') . '><span>' . e($label) . '</span>' . icon('arrow') . '</a>';
}

/** Alternates dark and light sections, so hiding a section never leaves two alike in a row. */
function tone(?string $set = null): string
{
    static $t = 'light';
    if ($set !== null) {
        return $t = $set;
    }
    return $t = $t === 'light' ? 'dark' : 'light';
}

function section_head(string $label, string $title, string $intro = '', string $button = '', bool $center = false, string $tag = 'h2'): string
{
    $h = '<header class="shead' . ($center ? ' center' : '') . '"><div>' . ($label !== '' ? '<p class="pill">' . e($label) . '</p>' : '') . ($title !== '' ? "<$tag class=\"reveal-text\">" . e($title) . "</$tag>" : '') . '</div>';
    if ($intro !== '' || $button !== '') {
        $h .= '<div class="shead-side">' . ($intro !== '' ? '<p>' . e($intro) . '</p>' : '') . $button . '</div>';
    }
    return $h . '</header>';
}

function page_banner(string $title, array $crumbs = []): string
{
    $out = '<section class="banner dark"><div class="wrap"><h1>' . e($title) . '</h1><nav aria-label="Breadcrumb"><a href="' . e(url('')) . '">' . e(t('nav_home')) . '</a>';
    foreach ($crumbs as $label => $href) {
        $out .= ' <span aria-hidden="true">/</span> <a href="' . e($href) . '">' . e($label) . '</a>';
    }
    in_page(true); // from here on, texts taken off this page are left out
    return $out . ' <span aria-hidden="true">/</span> <span aria-current="page">' . e($title) . '</span></nav></div></section>';
}

/** Click-to-load YouTube player: only a picture is loaded until the visitor presses play. */
function video(array $sermon): string
{
    $id = youtube_id($sermon['youtube_url']);
    $title = l($sermon, 'title');
    return '<div class="video" data-yt="' . e($id) . '"><a href="' . e($sermon['youtube_url']) . '" target="_blank" rel="noopener" aria-label="' . e(t('play') . ': ' . $title) . '">'
        . '<img src="' . e(youtube_thumb($sermon['youtube_url'])) . '" alt="" loading="lazy" decoding="async"><span class="playbtn">' . icon('play') . '</span></a></div>';
}

function sermon_card(array $s): string
{
    $meta = array_filter([$s['preacher'], format_date($s['sermon_date'])]);
    return '<article class="vcard tilt">' . video($s) . '<div class="body"><h3><a href="' . e(url('sermons/' . $s['slug'])) . '">' . e(l($s, 'title')) . '</a></h3><p class="meta">'
        . e(implode(', ', $meta)) . '</p></div></article>';
}

/** News and article card: picture with the words over a dark fade, as in the reference style. */
function post_card(array $p, string $base): string
{
    return '<article class="pcard tilt"><a href="' . e(url($base . '/' . $p['slug'])) . '">' . img($p['cover_image'], l($p, 'title'), '(max-width:700px) 100vw, 400px')
        . '<div class="over"><p class="meta">' . e(format_date($p['published_at'])) . '</p><h3>' . e(l($p, 'title')) . '</h3><p>' . e(excerpt(l($p, 'excerpt') ?: l($p, 'body'), 110)) . '</p></div></a></article>';
}

function event_card(array $ev): string
{
    $d = new DateTimeImmutable($ev['starts_at']);
    return '<article class="ecard tilt"><a class="pic" href="' . e(url('events/' . $ev['slug'])) . '">' . img($ev['image'], l($ev, 'title'), '(max-width:700px) 100vw, 400px')
        . '<span class="date"><b>' . $d->format('j') . '</b>' . e(mb_substr(t('month_' . $d->format('n')), 0, 3)) . '</span></a><div class="body"><h3><a href="' . e(url('events/' . $ev['slug'])) . '">' . e(l($ev, 'title')) . '</a></h3>'
        . '<p class="meta">' . icon('clock') . e(format_time($d)) . '</p>' . ($ev['venue'] ? '<p class="meta">' . icon('pin') . e($ev['venue']) . '</p>' : '') . '</div></article>';
}

function book_card(array $b): string
{
    $title = l($b, 'title');
    $free = $b['price_tzs'] !== null && (int) $b['price_tzs'] === 0;
    $file = $b['pdf_file'] ? media_url($b['pdf_file']) : safe_link($b['external_url']);
    $cover = $b['cover_image'] ? img($b['cover_image'], $title, '280px') : '<span class="madecover" aria-hidden="true"><b>' . e($title) . '</b><i>' . e($b['author']) . '</i></span>';
    $action = $file ? btn($file, t($b['pdf_file'] ? 'book_download' : 'book_read')) : btn(whatsapp_url(t('book_order_msg', ['title' => $title])), t('book_order'));
    return '<article class="bcard tilt" id="book-' . (int) $b['id'] . '"><div class="cover">' . $cover . '</div><div class="body"><h3>' . e($title) . '</h3><p class="meta">' . e($b['author']) . '</p><p>' . e(l($b, 'description'))
        . '</p><p class="price' . ($free ? ' free' : '') . '">' . e(price_label($b['price_tzs'] === null ? null : (int) $b['price_tzs'])) . '</p>' . $action . '</div></article>';
}

function pagination(int $total, int $per, int $page): string
{
    $pages = (int) ceil($total / $per);
    if ($pages < 2) {
        return '';
    }
    $link = static function (int $n): string {
        $qs = array_diff_key($_GET, ['page' => 1, 'lang' => 1, 'slug' => 1]);
        return '?' . e(http_build_query($n > 1 ? $qs + ['page' => $n] : $qs));
    };
    $out = '<nav class="pages" aria-label="' . e(t('pages')) . '">';
    for ($i = 1; $i <= $pages; $i++) {
        if ($i === 1 || $i === $pages || abs($i - $page) < 3) {
            $out .= '<a href="' . $link($i) . '"' . ($i === $page ? ' aria-current="page"' : '') . '>' . $i . '</a>';
        } elseif (abs($i - $page) === 3) {
            $out .= '<span>…</span>';
        }
    }
    return $out . '</nav>';
}

function share_buttons(string $title, string $link): string
{
    $u = rawurlencode($link);
    $x = rawurlencode($title);
    $a = static fn($href, $icon, $label) => '<a href="' . e($href) . '" target="_blank" rel="noopener" aria-label="' . e(t('share_on') . ' ' . $label) . '">' . icon($icon) . '</a>';
    return '<div class="share"><span>' . e(t('share')) . '</span>' . $a("https://wa.me/?text=$x%20$u", 'whatsapp', 'WhatsApp') . $a("https://www.facebook.com/sharer/sharer.php?u=$u", 'facebook', 'Facebook')
        . $a("https://twitter.com/intent/tweet?text=$x&url=$u", 'x', 'X') . '<button type="button" data-copy="' . e($link) . '" data-done="' . e(t('copied')) . '" aria-label="' . e(t('copy_link')) . '">' . icon('link') . '</button></div>';
}

function social_links(string $class = 'social'): string
{
    $out = '<ul class="' . $class . '">';
    foreach (['youtube' => 'YouTube', 'instagram' => 'Instagram', 'tiktok' => 'TikTok', 'facebook' => 'Facebook'] as $k => $n) {
        if ($href = safe_link(setting("social_$k"))) {
            $out .= '<li><a href="' . e($href) . '" target="_blank" rel="noopener" aria-label="' . $n . '">' . icon($k) . '<span>' . $n . '</span></a></li>';
        }
    }
    return $out . '</ul>';
}

function empty_note(string $text): string { return '<p class="empty">' . e($text) . '</p>'; }

function flash_html(): string
{
    $f = flash();
    return $f ? '<p class="notice ' . ($f[0] === 'ok' ? 'ok' : 'bad') . '" role="status">' . e($f[1]) . '</p>' : '';
}

/** Labelled form control. */
function field(string $name, string $label, string $type = 'text', bool $required = false, string $extra = ''): string
{
    $id = 'f-' . $name;
    $v = e(is_string($_POST[$name] ?? null) ? $_POST[$name] : '');
    $req = $required ? ' required' : '';
    $lab = '<label for="' . $id . '">' . e($label) . ($required ? ' <span aria-hidden="true">*</span>' : '') . '</label>';
    return '<div class="field">' . $lab . ($type === 'textarea'
        ? "<textarea id=\"$id\" name=\"$name\" rows=\"6\"$req $extra>$v</textarea>"
        : "<input id=\"$id\" type=\"$type\" name=\"$name\" value=\"$v\"$req $extra>") . '</div>';
}

/** False while there are no photo albums: the menu then leaves the gallery out. */
function has_albums(): bool
{
    static $n = null;
    return $n ??= (bool) val('SELECT COUNT(*) FROM gallery_albums WHERE is_active = 1');
}

const APP_DEVICES = ['computer', 'android', 'iphone'];

/** How to install on one kind of device. Words in "quotes" are what the visitor sees on the screen, so they are bold. */
function app_steps(string $device): string
{
    $steps = array_filter(array_map('trim', explode("\n", t("app_{$device}_steps"))));
    return '<ol class="steps">' . implode('', array_map(static fn($s) => '<li><span>' . preg_replace('/&quot;(.+?)&quot;/', '<b>$1</b>', e($s)) . '</span></li>', $steps)) . '</ol>';
}

/** QR code and link, to pass the app on to other people. */
function app_share(): string
{
    $link = abs_url('app');
    return '<div class="appshare"><img src="' . e(url('app-qr.svg')) . '" alt="' . e(t('app_qr')) . '" width="132" height="132" loading="lazy"><div><h3>' . e(t('app_share_title')) . '</h3><p>' . e(t('app_share_text')) . '</p><p class="applinks">'
        . '<button type="button" data-copy="' . e($link) . '" data-done="' . e(t('copied')) . '">' . icon('link') . '<span>' . e(t('app_copy')) . '</span></button>'
        . '<a href="https://wa.me/?text=' . rawurlencode(setting('church_name') . ' ' . $link) . '" target="_blank" rel="noopener">' . icon('whatsapp') . '<span>' . e(t('app_send')) . '</span></a></p></div></div>';
}

/**
 * The picture an icon is made from, and how much of the square it fills. A favicon from the admin is always used whole.
 * Otherwise an uploaded logo is used, or the supplied logo: complete on phones, and redrawn with simpler, taller letters for the browser tab.
 * $safe leaves room for phones that cut icons into a circle.
 */
function icon_source(int $size, bool $safe = false): array
{
    $ours = str_starts_with(setting('site_logo'), 'assets/');
    $drawn = $size < 100 ? "tab-icon-$size.png" : ($safe ? 'app-icon-safe.png' : 'app-icon.png');
    foreach ([[setting('favicon'), $safe ? 0.74 : 1.0], [$ours ? "assets/img/$drawn" : '', 1.0], [setting('site_logo_png'), $safe ? 0.64 : 0.86], ['assets/img/logo-512.png', $safe ? 0.64 : 0.86]] as [$file, $fill]) {
        if ($file !== '' && preg_match('~^(uploads|assets/img)/[\w/.\-]+\.(png|jpe?g|webp)$~', $file) && !str_contains($file, '..') && is_file(ROOT . "/$file")) {
            break;
        }
    }
    return [$file, $fill];
}

/** Address of an icon. It changes when the picture changes, because installed apps keep an icon until its address is new. */
function icon_url(int $size, bool $safe = false): string
{
    [$file] = icon_source($size, $safe);
    $v = hash('crc32b', $file . filesize(ROOT . "/$file") . setting('color_dark'));
    return url($safe ? "site-icon.php?size=$size&safe=1&v=$v" : "site-icon-$size.png?v=$v");
}

/** The browser tab icon in the three sizes that browsers and Google ask for. */
function icon_links(): string
{
    return implode('', array_map(static fn($s) => '<link rel="icon" href="' . e(icon_url($s)) . "\" sizes=\"{$s}x{$s}\" type=\"image/png\">\n", [16, 32, 48]));
}
