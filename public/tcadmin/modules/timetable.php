<?php
// These columns are added by update.sql: until then the form leaves them out.
$words = (bool) rows("SHOW COLUMNS FROM services_timetable LIKE 'time_text_en'");
$days = [1 => 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
return ['kind' => 'crud', 'title' => 'Service times', 'singular' => 'Service', 'table' => 'services_timetable', 'name' => 'name_en', 'order' => 'day_of_week, start_time IS NULL, start_time, sort_order', 'view' => static fn($r) => 'services',
    'intro' => 'The normal week, in Dar es Salaam time. For Christmas, a seminar or a cancelled service, use Special dates instead. A service without a start time shows its time in words, or "Call us for the time", and is left out of the countdown.',
    'list' => ['day_of_week' => ['Day', 'fn', static fn($r) => $days[(int) $r['day_of_week']]], 'name_en' => ['Service', 'link'],
        'start_time' => ['Time', 'fn', static fn($r) => $r['start_time'] ? substr($r['start_time'], 0, 5) . ($r['end_time'] ? ' to ' . substr($r['end_time'], 0, 5) : '') : (($r['time_text_en'] ?? '') ?: 'Not set')], 'is_active' => ['Showing', 'yes']],
    'check' => static fn($d) => $d['start_time'] && $d['end_time'] && $d['end_time'] <= $d['start_time'] ? ['The end time must be after the start time.'] : [],
    'fields' => [
        'day_of_week' => ['label' => 'Day', 'type' => 'select', 'options' => $days],
        'name' => ['label' => 'Service name', 'type' => 'text', 'l' => true, 'required' => true, 'max' => 120],
        'start_time' => ['label' => 'Starts', 'type' => 'time', 'half' => true],
        'end_time' => ['label' => 'Ends', 'type' => 'time', 'half' => true],
        ...($words ? ['time_text' => ['label' => 'Time in words, when there is no clock time', 'type' => 'text', 'l' => true, 'max' => 120, 'help' => 'For example "After the Prayer Service". Used only while Starts is empty.'],
            'link' => ['label' => 'Link on the time (optional)', 'type' => 'link', 'help' => 'For example ministries/zones#zones']] : []),
        'description' => ['label' => 'Short description', 'type' => 'textarea', 'l' => true, 'max' => 250],
        'sort_order' => ['label' => 'Order', 'type' => 'number', 'half' => true],
        'is_active' => ['label' => 'Show on the website', 'type' => 'checkbox', 'default' => '1', 'half' => true],
    ]];
