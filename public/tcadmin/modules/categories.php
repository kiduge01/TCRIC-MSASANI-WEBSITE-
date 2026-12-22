<?php
$types = ['news' => 'News', 'article' => 'Articles'];
return ['kind' => 'crud', 'title' => 'Categories', 'singular' => 'Category', 'table' => 'categories', 'name' => 'name_en', 'order' => 'type, name_en', 'slug_scope' => ['type'],
    'list' => ['name_en' => ['Name', 'link'], 'type' => ['Used for', 'fn', static fn($r) => $types[$r['type']]]],
    'fields' => [
        'type' => ['label' => 'Used for', 'type' => 'select', 'options' => $types],
        'name' => ['label' => 'Name', 'type' => 'text', 'l' => true, 'required' => true, 'max' => 80],
        'slug' => ['label' => 'Web address', 'type' => 'slug', 'help' => 'Leave empty to make it from the name.'],
    ]];
