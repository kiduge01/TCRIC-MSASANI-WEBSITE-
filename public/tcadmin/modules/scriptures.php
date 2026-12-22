<?php
return ['kind' => 'crud', 'title' => 'Scripture of the day', 'singular' => 'Scripture', 'table' => 'scriptures', 'name' => 'reference_en', 'order' => 'show_date IS NULL, show_date DESC, id', 'search' => ['reference_en', 'reference_sw', 'text_en', 'text_sw'],
    'intro' => 'The homepage moves to the next verse each day. Give a verse a date to show it on that exact day.',
    'list' => ['reference_en' => ['Reference', 'link'], 'text_en' => ['Text'], 'show_date' => ['Fixed date', 'date'], 'is_active' => ['Showing', 'yes']],
    'fields' => [
        'reference' => ['label' => 'Reference', 'type' => 'text', 'l' => true, 'required' => true, 'max' => 80],
        'text' => ['label' => 'Verse', 'type' => 'textarea', 'l' => true, 'required' => true],
        'show_date' => ['label' => 'Show on this date (optional)', 'type' => 'date', 'half' => true],
        'is_active' => ['label' => 'Show on the website', 'type' => 'checkbox', 'default' => '1', 'half' => true],
    ]];
