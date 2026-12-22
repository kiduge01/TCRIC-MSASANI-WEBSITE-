<?php
return ['kind' => 'crud', 'title' => 'Ministries', 'singular' => 'Ministry', 'table' => 'ministries', 'name' => 'name_en', 'order' => 'sort_order, id',
    'intro' => 'Each ministry has its own page. The first ones in the order are also shown on the homepage.', 'view' => static fn($r) => $r['is_active'] ? 'ministries/' . $r['slug'] : '',
    'list' => ['image' => ['', 'image'], 'name_en' => ['Name', 'link'], 'leader_name' => ['Leader'], 'sort_order' => ['Order'], 'is_active' => ['Showing', 'yes']],
    'fields' => [
        'name' => ['label' => 'Name', 'type' => 'text', 'l' => true, 'required' => true, 'max' => 120],
        'summary' => ['label' => 'One-line summary', 'type' => 'text', 'l' => true, 'max' => 250],
        'body' => ['label' => 'Description', 'type' => 'rich', 'l' => true],
        'image' => ['label' => 'Picture', 'type' => 'image'],
        'leader_name' => ['label' => 'Leader', 'type' => 'text', 'max' => 120],
        'slug' => ['label' => 'Web address', 'type' => 'slug', 'help' => 'Leave empty to make it from the name.'],
        'sort_order' => ['label' => 'Order (1 comes first)', 'type' => 'number', 'half' => true],
        'is_active' => ['label' => 'Show on the website', 'type' => 'checkbox', 'default' => '1', 'half' => true],
    ]];
