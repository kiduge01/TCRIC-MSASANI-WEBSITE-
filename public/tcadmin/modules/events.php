<?php
return ['kind' => 'crud', 'title' => 'Events', 'singular' => 'Event', 'table' => 'events', 'name' => 'title_en', 'order' => 'starts_at DESC', 'search' => ['title_en', 'title_sw', 'venue'],
    'intro' => 'Events move to past events by themselves when they end.', 'view' => static fn($r) => $r['status'] === 'published' ? 'events/' . $r['slug'] : '',
    'list' => ['image' => ['', 'image'], 'title_en' => ['Title', 'link'], 'starts_at' => ['Starts', 'datetime'], 'venue' => ['Venue'], 'status' => ['Status', 'status']],
    'check' => static fn($d) => $d['starts_at'] && $d['ends_at'] && $d['ends_at'] <= $d['starts_at'] ? ['The event must end after it starts.'] : [],
    'fields' => [
        'title' => ['label' => 'Title', 'type' => 'text', 'l' => true, 'required' => true],
        'starts_at' => ['label' => 'Starts', 'type' => 'datetime', 'required' => true, 'half' => true],
        'ends_at' => ['label' => 'Ends', 'type' => 'datetime', 'half' => true],
        'venue' => ['label' => 'Venue', 'type' => 'text'],
        'description' => ['label' => 'Description', 'type' => 'rich', 'l' => true],
        'image' => ['label' => 'Picture', 'type' => 'image'],
        'slug' => ['label' => 'Web address', 'type' => 'slug', 'help' => 'Leave empty to make it from the title.'],
        'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['published' => 'Published', 'draft' => 'Draft (hidden)'], 'half' => true],
        'is_featured' => ['label' => 'Featured', 'type' => 'checkbox', 'half' => true],
    ]];
