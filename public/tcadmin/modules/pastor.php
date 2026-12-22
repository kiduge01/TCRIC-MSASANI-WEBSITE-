<?php
return ['kind' => 'settings', 'title' => 'Pastor', 'intro' => 'The photo here is used everywhere the senior pastor appears.', 'groups' => ['pastor' => ['title' => 'Senior pastor', 'fields' => [
    'pastor_photo' => ['label' => 'Photo', 'type' => 'image', 'required' => true, 'help' => 'An upright photo with some space above the head works best.'],
    'pastor_photo_text' => ['label' => 'Who is in the photo (not shown)', 'type' => 'text', 'l' => true, 'help' => 'Read aloud to blind visitors and used by Google. It does not appear on the page.'],
    'pastor_name' => ['label' => 'Name', 'type' => 'text', 'required' => true],
    'pastor_title' => ['label' => 'Title', 'type' => 'text', 'l' => true],
    'pastor_welcome' => ['label' => 'Welcome message', 'type' => 'textarea', 'l' => true, 'rows' => 8, 'help' => 'Start a new line for a new paragraph.'],
    'pastor_bio' => ['label' => 'Profile', 'type' => 'rich', 'l' => true],
]]],
    'after' => static function (array $old, array $new): void {
        if ($new['pastor_photo'] === ($old['pastor_photo'] ?? '')) {
            return;
        }
        // The names belong to the old photo, unless new ones came with this save.
        foreach (['pastor_photo_text_en', 'pastor_photo_text_sw'] as $k) {
            if ($new[$k] === ($old[$k] ?? '')) {
                save_setting($k, '');
            }
        }
    }];
