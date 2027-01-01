<?php
/**
 * Top of every public page.
 * Set $meta before including: title, seo_title (for Google, when it differs), description, image, type, jsonld (array), body_class, noindex.
 */
declare(strict_types=1);

$meta = ($meta ?? []) + ['title' => '', 'seo_title' => '', 'description' => '', 'image' => '', 'type' => 'website', 'jsonld' => [], 'body_class' => '', 'noindex' => false];
$church = setting('church_name');
$pageTitle = $meta['seo_title'] ?: $meta['title'];
$docTitle = $pageTitle !== '' ? $pageTitle . (str_contains($pageTitle, $church) ? '' : ' | ' . site_name()) : (setting_l('seo_title') ?: $church);
$desc = $meta['description'] !== '' ? $meta['description'] : setting_l('seo_description');
if (mb_strlen($desc) < 60) { // too short for Google: add the general description
    $desc = mb_strimwidth(rtrim($desc, '.') . '. ' . setting_l('seo_description'), 0, 158, '…');
}
$path = ltrim(substr(strtok($_SERVER['REQUEST_URI'] ?? '/', '?'), strlen(base_path())), '/');
$path = preg_replace('/^index\.php$|\.php$/', '', $path);
$keep = array_intersect_key($_GET, ['page' => 1]);
$canon = lang_address($path, lang(), $keep);
$langUrl = static function (string $l) use ($path): string {
    $qs = array_diff_key($_GET, ['slug' => 1, 'lang' => 1]);
    return url($path) . '?' . http_build_query($qs + ['lang' => $l]);
};
$ogImage = abs_url($meta['image'] !== '' ? $meta['image'] : setting('og_image', 'assets/img/og-default.jpg'));
$here = explode('/', $path)[0];
$nav = [
    '' => t('nav_home'),
    'about' => [t('nav_about'), ['about' => t('nav_about_us'), 'pastor' => t('nav_pastor'), 'ministries' => t('nav_ministries'), 'testimonies' => t('nav_testimonies')]],
    'services' => t('nav_services'),
    'sermons' => t('nav_sermons'),
    'events' => t('nav_events'),
    'news' => [t('nav_more'), ['news' => t('nav_news'), 'articles' => t('nav_articles'), 'books' => t('nav_books'), ...(has_albums() ? ['gallery' => t('nav_gallery')] : []), 'give' => t('nav_give'), 'appointment' => t('nav_appointment')]],
    'contact' => t('nav_contact'),
    'app' => t('nav_app'),
];
foreach ($nav as $h => &$item) { // links taken out of the menu in the page editor
    if (is_array($item)) {
        $item[1] = array_filter($item[1], static fn($x) => part("nav-$x", 'common'), ARRAY_FILTER_USE_KEY);
    }
    if (is_array($item) ? !$item[1] : !part("nav-$h", 'common')) {
        unset($nav[$h]);
    }
}
unset($item);
$hex = static fn(string $k, string $d): string => preg_match('/^#[0-9a-f]{6}$/i', setting($k)) ? setting($k) : $d;
$tagName = in_array($here, ['', 'about'], true); // the TAG name belongs to the homepage and the About page, for search only
$churchLd = [
    '@context' => 'https://schema.org', '@type' => 'Church', '@id' => abs_url('') . '#church', 'name' => $church,
    'alternateName' => array_values(array_unique([setting('church_short'), site_name(), ...($tagName ? ['TAG Msasani'] : [])])), 'url' => abs_url(''),
    'logo' => abs_url(setting('site_logo_png') ?: setting('site_logo')), 'image' => abs_url(setting('og_image', 'assets/img/og-default.jpg')), 'telephone' => setting('phone'), 'email' => setting('email'),
    'address' => ['@type' => 'PostalAddress', 'streetAddress' => setting('address_en'), 'addressLocality' => 'Dar es Salaam', 'addressCountry' => 'TZ'],
    'hasMap' => setting('map_link'), 'geo' => church_position(), 'openingHours' => opening_hours(), 'description' => setting_l('seo_description'),
    'sameAs' => array_values(array_filter(array_map(static fn($k) => setting("social_$k"), ['youtube', 'instagram', 'tiktok', 'facebook']))),
];
if ($tagName) {
    $churchLd['parentOrganization'] = ['@type' => 'Organization', 'name' => 'Tanzania Assemblies of God', 'alternateName' => 'TAG'];
}
$churchLd = array_filter($churchLd);
$siteLd = $path === '' ? ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => site_name(), 'alternateName' => [setting('church_short'), $church], 'url' => abs_url(''), 'inLanguage' => ['en', 'sw'], 'publisher' => ['@id' => abs_url('') . '#church']] : [];
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="<?= lang() ?>">
<head>
<?php if (!draft('marks')): // the Google tag, exactly as Google gives it. Not in the page editor, so that editing is not counted ?>
<script async src="https://www.googletagmanager.com/gtm.js?id=GTM-KVS58HVJ"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
</script>
<?php endif ?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($docTitle) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<?php if ($meta['noindex']): ?><meta name="robots" content="noindex"><?php endif ?>
<link rel="canonical" href="<?= e($canon) ?>">
<link rel="alternate" hreflang="en" href="<?= e(lang_address($path, 'en', $keep)) ?>">
<link rel="alternate" hreflang="sw" href="<?= e(lang_address($path, 'sw', $keep)) ?>">
<meta property="og:type" content="<?= e($meta['type']) ?>">
<meta property="og:site_name" content="<?= e(site_name()) ?>">
<meta property="og:title" content="<?= e($pageTitle ?: $docTitle) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:url" content="<?= e($canon) ?>">
<meta property="og:image" content="<?= e($ogImage) ?>">
<meta property="og:locale" content="<?= lang() === 'sw' ? 'sw_TZ' : 'en_GB' ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($pageTitle ?: $docTitle) ?>">
<meta name="twitter:description" content="<?= e($desc) ?>">
<meta name="twitter:image" content="<?= e($ogImage) ?>">
<meta name="theme-color" content="<?= e($hex('color_dark', '#050304')) ?>">
<?= icon_links() ?><link rel="apple-touch-icon" href="<?= e(icon_url(180)) ?>">
<link rel="manifest" href="<?= e(url('manifest.webmanifest')) ?>">
<link rel="preload" href="<?= e(url('assets/fonts/antonio-700.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= e(url('assets/fonts/dm-sans.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<style>:root{--primary:<?= $hex('color_primary', '#c0142f') ?>;--accent:<?= $hex('color_accent', '#ff5a6a') ?>;--dark:<?= $hex('color_dark', '#050304') ?>;--light:<?= $hex('color_light', '#f3f3f3') ?>;--logo-h:<?= max(70, min(140, (int) setting('logo_header_px', '84'))) ?>px;--logo-hero:<?= max(120, min(300, (int) setting('logo_hero_px', '200'))) ?>px}</style>
<link rel="stylesheet" href="<?= e(asset('assets/css/style.css')) ?>">
<script>document.documentElement.classList.add('js');try{if(!sessionStorage.seen){sessionStorage.seen=1;document.documentElement.classList.add('first')}}catch(e){}</script>
<?php foreach (array_filter([$siteLd, $churchLd, $meta['jsonld']]) as $ld): ?>
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php endforeach ?>
</head>
<body class="<?= e($meta['body_class']) ?>">
<a class="skip" href="#main"><?= e(t('skip')) ?></a>
<div class="loader" aria-hidden="true"><img src="<?= e(logo_url()) ?>" alt=""></div>
<header class="site-head" id="top">
  <div class="wrap bar">
    <a class="brand" href="<?= e(url('')) ?>"><img src="<?= e(logo_url()) ?>" alt="<?= e(setting('church_short')) ?>"><span class="bname"><?= e(preg_replace('/ International Church$/', '', $church)) ?> <small><?= str_ends_with($church, ' International Church') ? 'International Church' : '' ?></small></span></a>
    <nav class="nav" id="nav" aria-label="<?= e(t('menu')) ?>">
      <ul>
      <?php foreach ($nav as $href => $item): ?>
        <?php if (is_array($item)): $on = isset($item[1][$here]); ?>
        <li class="has"><button type="button" aria-expanded="false"<?= $on ? ' class="on"' : '' ?>><?= e($item[0]) ?><?= icon('down') ?></button>
          <ul><?php foreach ($item[1] as $h => $label): ?><li<?= part_tag("nav-$h", 'common') ?>><a href="<?= e(url($h)) ?>"<?= $here === $h ? ' class="on" aria-current="page"' : '' ?>><?= e($label) ?></a></li><?php endforeach ?></ul></li>
        <?php else: ?>
        <li<?= $href === 'app' ? ' class="navapp" data-install' : '' ?><?= $href === '' ? '' : part_tag("nav-$href", 'common') ?>><a href="<?= e(url($href)) ?>"<?= $href === 'app' ? ' data-app-open' : '' ?><?= $here === $href && ($href !== '' || $path === '') ? ' class="on" aria-current="page"' : '' ?>><?= e($item) . ($href === 'app' ? icon('download') : '') ?></a></li>
        <?php endif ?>
      <?php endforeach ?>
      </ul>
      <?= btn(url('prayer'), t('nav_prayer'), 'navcta') ?>
    </nav>
    <div class="tools">
      <?php if (part('nav-app', 'common')): ?><a class="appbtn" href="<?= e(url('app')) ?>" data-app-open data-install><?= icon('download') ?><span><?= e(t('nav_app_button')) ?></span></a><?php endif ?>
      <a class="round" href="<?= e(url('search')) ?>" aria-label="<?= e(t('search')) ?>"><?= icon('search') ?></a>
      <div class="langs" role="group" aria-label="<?= e(t('language')) ?>"><a href="<?= e($langUrl('en')) ?>" hreflang="en" lang="en" aria-label="English"<?= lang() === 'en' ? ' aria-current="true"' : '' ?>>EN</a><a href="<?= e($langUrl('sw')) ?>" hreflang="sw" lang="sw" aria-label="Kiswahili"<?= lang() === 'sw' ? ' aria-current="true"' : '' ?>>SW</a></div>
      <?= btn(url('prayer'), t('nav_prayer'), 'topcta') ?>
      <button class="round burger" type="button" aria-expanded="false" aria-controls="nav" aria-label="<?= e(t('menu')) ?>"><?= icon('menu') . icon('close') ?></button>
    </div>
  </div>
</header>
<main id="main">
