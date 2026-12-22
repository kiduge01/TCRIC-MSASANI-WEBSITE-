<?php
return ['kind' => 'crud', 'title' => 'Books', 'singular' => 'Book', 'table' => 'books', 'name' => 'title_en', 'order' => 'sort_order, id', 'search' => ['title_en', 'title_sw', 'author'], 'view' => static fn($r) => 'books',
    'intro' => 'A book with a PDF or a link gets a button to open it. Any other book gets an order button for WhatsApp.',
    'list' => ['cover_image' => ['', 'image'], 'title_en' => ['Title', 'link'], 'author' => ['Author'], 'price_tzs' => ['Price', 'fn', static fn($r) => price_label($r['price_tzs'] === null ? null : (int) $r['price_tzs'])], 'is_active' => ['Showing', 'yes']],
    'fields' => [
        'title' => ['label' => 'Title', 'type' => 'text', 'l' => true, 'required' => true],
        'author' => ['label' => 'Author', 'type' => 'text', 'max' => 120],
        'description' => ['label' => 'Description', 'type' => 'textarea', 'l' => true, 'rows' => 4],
        'cover_image' => ['label' => 'Cover', 'type' => 'image', 'help' => 'Without a cover, the website makes a plain one with the title.'],
        'price_tzs' => ['label' => 'Price in TZS', 'type' => 'number', 'null' => true, 'help' => '0 means free. Leave it empty if people should ask for the price.'],
        'pdf_file' => ['label' => 'PDF file (up to 20 MB)', 'type' => 'pdf'],
        'external_url' => ['label' => 'Or a link to read or buy it', 'type' => 'link'],
        'sort_order' => ['label' => 'Order (1 comes first)', 'type' => 'number', 'half' => true],
        'is_featured' => ['label' => 'Feature on the homepage', 'type' => 'checkbox', 'half' => true],
        'is_active' => ['label' => 'Show on the website', 'type' => 'checkbox', 'default' => '1'],
    ]];
