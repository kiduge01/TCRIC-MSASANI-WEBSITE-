<?php
return ['kind' => 'crud', 'title' => 'Leaders', 'singular' => 'Leader', 'table' => 'leaders', 'name' => 'name', 'order' => 'sort_order, id',
    'intro' => 'The team shown on the Pastor and Leadership page. The senior pastor has a separate page in this menu.', 'view' => static fn($r) => 'pastor',
    'list' => ['photo' => ['', 'image'], 'name' => ['Name', 'link'], 'role_en' => ['Role'], 'sort_order' => ['Order'], 'is_active' => ['Showing', 'yes']],
    'fields' => [
        'name' => ['label' => 'Name', 'type' => 'text', 'required' => true, 'max' => 120],
        'photo' => ['label' => 'Photo', 'type' => 'image'],
        'role' => ['label' => 'Role', 'type' => 'text', 'l' => true, 'max' => 120],
        'bio' => ['label' => 'About this person', 'type' => 'textarea', 'l' => true, 'rows' => 5],
        'sort_order' => ['label' => 'Order (1 comes first)', 'type' => 'number', 'half' => true],
        'is_active' => ['label' => 'Show on the website', 'type' => 'checkbox', 'default' => '1', 'half' => true],
    ]];
