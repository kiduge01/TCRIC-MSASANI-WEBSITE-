<?php
return ['kind' => 'inbox', 'title' => 'Subscribers', 'singular' => 'Subscriber', 'table' => 'subscribers', 'body' => '', 'status' => 'is_active',
    'intro' => 'When you email this list, include an unsubscribe link for each person: ' . abs_url('newsletter?unsubscribe=') . ' followed by the code in the last column of the export.',
    'tags' => ['1' => 'Subscribed', '0' => 'Unsubscribed'], 'actions' => ['0' => 'Unsubscribe'],
    'export' => ['email' => 'Email', 'lang' => 'Language', 'is_active' => 'Subscribed (1 = yes)', 'created_at' => 'Joined', 'token' => 'Unsubscribe code']];
