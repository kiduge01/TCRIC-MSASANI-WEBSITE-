<?php
return ['kind' => 'crud', 'title' => 'Sermons', 'singular' => 'Sermon', 'table' => 'sermons', 'name' => 'title_en', 'order' => 'sermon_date DESC, id DESC', 'search' => ['title_en', 'title_sw', 'preacher', 'series'],
    'intro' => 'Paste a YouTube link. The picture and the player are made for you.', 'view' => static fn($r) => $r['status'] === 'published' ? 'sermons/' . $r['slug'] : '',
    'list' => ['title_en' => ['Title', 'link'], 'preacher' => ['Preacher'], 'series' => ['Series'], 'sermon_date' => ['Date', 'date'], 'is_featured' => ['Featured', 'yes'], 'status' => ['Status', 'status']],
    'fields' => [
        'youtube_url' => ['label' => 'YouTube link', 'type' => 'youtube', 'required' => true],
        'title' => ['label' => 'Title', 'type' => 'text', 'l' => true, 'required' => true],
        'preacher' => ['label' => 'Preacher', 'type' => 'text', 'half' => true, 'max' => 120],
        'series' => ['label' => 'Series', 'type' => 'text', 'half' => true, 'max' => 120],
        'sermon_date' => ['label' => 'Date', 'type' => 'date', 'required' => true, 'default' => date('Y-m-d'), 'half' => true],
        'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['published' => 'Published', 'draft' => 'Draft (hidden)'], 'half' => true],
        'description' => ['label' => 'Description', 'type' => 'textarea', 'l' => true, 'rows' => 5],
        'slug' => ['label' => 'Web address', 'type' => 'slug', 'help' => 'Leave empty to make it from the title.'],
        'is_featured' => ['label' => 'Feature on the homepage', 'type' => 'checkbox'],
    ]];
