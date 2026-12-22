<?php
return ['kind' => 'crud', 'title' => 'Hero slides', 'singular' => 'Slide', 'table' => 'hero_slides', 'name' => 'title_en', 'order' => 'sort_order, id',
    'intro' => 'The large pictures and messages at the top of the homepage.',
    'list' => ['image' => ['', 'image'], 'title_en' => ['Title', 'link'], 'sort_order' => ['Order'], 'is_active' => ['Showing', 'yes']],
    'fields' => [
        'image' => ['label' => 'Picture', 'type' => 'image', 'help' => 'Wide pictures work best, at least 1600 pixels across.'],
        'title' => ['label' => 'Title', 'type' => 'text', 'l' => true, 'required' => true],
        'subtitle' => ['label' => 'Short text', 'type' => 'textarea', 'l' => true, 'max' => 250],
        'button_text' => ['label' => 'Button text', 'type' => 'text', 'l' => true, 'max' => 60],
        'button_link' => ['label' => 'Button link', 'type' => 'link', 'help' => 'A page on this site, such as contact or events, or a full https:// address.'],
        'sort_order' => ['label' => 'Order (1 comes first)', 'type' => 'number', 'half' => true],
        'is_active' => ['label' => 'Show on the website', 'type' => 'checkbox', 'default' => '1', 'half' => true],
    ]];
