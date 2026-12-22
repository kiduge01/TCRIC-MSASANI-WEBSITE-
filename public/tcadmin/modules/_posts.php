<?php
/** News and Articles share almost everything. */
return static fn(string $table, string $type, string $title, string $one, array $extra = []): array => [
    'kind' => 'crud', 'title' => $title, 'singular' => $one, 'table' => $table, 'name' => 'title_en', 'order' => 'published_at DESC, id DESC', 'search' => ['title_en', 'title_sw', 'body_en', 'body_sw'],
    'view' => static fn($r) => $r['status'] === 'published' && $r['published_at'] <= date('Y-m-d H:i:s') ? "$table/{$r['slug']}" : '',
    'list' => ['cover_image' => ['', 'image'], 'title_en' => ['Title', 'link'], 'published_at' => ['Publish date', 'datetime'], 'is_featured' => ['Featured', 'yes'], 'status' => ['Status', 'status']],
    'fields' => [
        'title' => ['label' => 'Title', 'type' => 'text', 'l' => true, 'required' => true],
        'excerpt' => ['label' => 'Short summary', 'type' => 'textarea', 'l' => true, 'max' => 400],
        'body' => ['label' => 'Text', 'type' => 'rich', 'l' => true],
        'cover_image' => ['label' => 'Cover picture', 'type' => 'image'],
    ] + $extra + [
        'category_id' => ['label' => 'Category', 'type' => 'select', 'null' => true, 'half' => true,
            'options' => static fn() => ['' => 'No category'] + q('SELECT id, name_en FROM categories WHERE type = ? ORDER BY name_en', [$type])->fetchAll(PDO::FETCH_KEY_PAIR)],
        'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['published' => 'Published', 'draft' => 'Draft (hidden)'], 'default' => 'draft', 'half' => true],
        'published_at' => ['label' => 'Publish date', 'type' => 'datetime', 'required' => true, 'default' => date('Y-m-d H:i'), 'half' => true, 'help' => 'A future date keeps it hidden until then.'],
        'is_featured' => ['label' => 'Featured', 'type' => 'checkbox', 'half' => true],
        'slug' => ['label' => 'Web address', 'type' => 'slug', 'help' => 'Leave empty to make it from the title.'],
        'seo_title' => ['label' => 'Google title (optional)', 'type' => 'text'],
        'seo_description' => ['label' => 'Google description (optional)', 'type' => 'textarea', 'max' => 250, 'rows' => 2],
    ]];
