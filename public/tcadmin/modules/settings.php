<?php
$text = static fn(string $label, array $x = []): array => ['label' => $label, 'type' => 'text'] + $x;
$link = static fn(string $label): array => ['label' => $label, 'type' => 'link', 'half' => true];
$color = static fn(string $label): array => ['label' => $label, 'type' => 'color', 'half' => true];
return ['kind' => 'settings', 'title' => 'Site settings', 'groups' => [
    'brand' => ['title' => 'Logo and icon', 'help' => 'Upload the church logo once and it changes everywhere: header, homepage, footer, loading screen, admin and sharing pictures.', 'fields' => [
        'site_logo' => ['label' => 'Church logo', 'type' => 'logo', 'required' => true, 'help' => 'PNG with a clear background, SVG or WebP.'],
        'logo_header_px' => ['label' => 'Logo height in the header', 'type' => 'range', 'min' => 70, 'maxv' => 130, 'target' => 'site_logo', 'half' => true],
        'logo_hero_px' => ['label' => 'Logo height on the homepage', 'type' => 'range', 'min' => 160, 'maxv' => 300, 'target' => 'site_logo', 'half' => true],
        'site_logo_light' => ['label' => 'Version for dark backgrounds (optional)', 'type' => 'logo', 'half' => true],
        'site_logo_dark' => ['label' => 'Version for light backgrounds (optional)', 'type' => 'logo', 'bg' => 'light', 'half' => true],
        'favicon' => ['label' => 'Icon of the app and the browser tab (optional)', 'type' => 'image', 'half' => true, 'help' => 'A square picture. Without one, both show the logo.'],
        'og_image' => ['label' => 'Picture shown when the site is shared', 'type' => 'image', 'half' => true, 'help' => '1200 × 630 pixels, JPG.'],
    ]],
    'church' => ['title' => 'Church', 'fields' => [
        'church_name' => $text('Church name', ['required' => true, 'half' => true]),
        'church_short' => $text('Short name', ['required' => true, 'max' => 30, 'half' => true]),
        'tagline' => $text('Tagline', ['l' => true]),
        'affiliation' => $text('Affiliation line', ['l' => true, 'help' => 'Shows on the About page only.']),
        'footer_text' => ['label' => 'Footer text', 'type' => 'textarea', 'l' => true, 'max' => 400],
        'default_lang' => ['label' => 'First language for new visitors', 'type' => 'select', 'options' => ['en' => 'English', 'sw' => 'Kiswahili']],
    ]],
    'contact' => ['title' => 'Contact and map', 'fields' => [
        'phone' => $text('Phone', ['required' => true, 'half' => true, 'max' => 40]),
        'whatsapp' => $text('WhatsApp number', ['required' => true, 'half' => true, 'max' => 40, 'help' => 'With the country code, for example 255718164850.']),
        'email' => ['label' => 'Church email shown on the website', 'type' => 'email', 'half' => true],
        'notify_email' => ['label' => 'Send new-message alerts to', 'type' => 'email', 'half' => true, 'help' => 'Leave empty for no alerts.'],
        'address' => $text('Address', ['l' => true]),
        'map_embed' => ['label' => 'Google Maps embed code', 'type' => 'textarea', 'help' => 'In Google Maps, find the church, choose Share, then Embed a map, and paste the code here.'],
        'map_link' => ['label' => 'Directions link', 'type' => 'link', 'max' => 500, 'help' => 'The link you get from Share in Google Maps.'],
    ]],
    'giving' => ['title' => 'Giving', 'help' => 'The bank account on the Give page. Check every digit: gifts are sent to this number. While the number is empty, the page shows no bank account.', 'fields' => [
        'bank_name' => $text('Bank', ['half' => true, 'max' => 80]),
        'bank_account' => $text('Account number', ['half' => true, 'max' => 40]),
        'bank_holder' => $text('Account name', ['max' => 120]),
        'bank_logo' => ['label' => 'Bank logo', 'type' => 'image'],
    ]],
    'social' => ['title' => 'Social media', 'fields' => ['social_handle' => $text('Name shown with the links', ['max' => 60]), 'social_youtube' => $link('YouTube'), 'social_instagram' => $link('Instagram'), 'social_tiktok' => $link('TikTok'), 'social_facebook' => $link('Facebook')]],
    'colors' => ['title' => 'Colours', 'fields' => ['color_primary' => $color('Main colour (buttons, glow)'), 'color_accent' => $color('Highlight on dark backgrounds'), 'color_dark' => $color('Dark background'), 'color_light' => $color('Light background')]],
    'online' => ['title' => 'Online prayer', 'help' => 'The button on the Prayer page and in the prayer part of the homepage. Anyone can see this link, so let the meeting host decide who may enter.', 'fields' => [
        'online_prayer_show' => ['label' => 'Show it on the website', 'type' => 'checkbox'],
        'online_prayer_link' => ['label' => 'Google Meet link', 'type' => 'link'],
        'online_prayer_when' => ['label' => 'Days and times', 'type' => 'textarea', 'l' => true, 'max' => 600, 'help' => 'One time on each line. Visitors see nothing here while it is empty.'],
    ]],
    'seo' => ['title' => 'Google and sharing', 'fields' => ['seo_site_name' => $text('Short name for search', ['max' => 60, 'help' => 'The name people type when they look for the church. While this is empty, the website uses the short name and the word Msasani.']), 'seo_title' => $text('Homepage title', ['l' => true]), 'seo_description' => ['label' => 'Default description', 'type' => 'textarea', 'l' => true, 'max' => 300]]],
],
    'after' => static function (array $old, array $new): void {
        if ($new['site_logo'] === ($old['site_logo'] ?? '')) {
            return;
        }
        // The light and dark versions belong to the old logo, unless new ones came with this save.
        foreach (['site_logo_light', 'site_logo_dark'] as $k) {
            if ($new[$k] === ($old[$k] ?? '')) {
                save_setting($k, '');
            }
        }
        settings_all(true);
        require_once ROOT . '/tcadmin/includes/branding.php';
        refresh_brand_files($new['site_logo'], is_string($_POST['site_logo__png'] ?? null) ? $_POST['site_logo__png'] : '');
    }];
