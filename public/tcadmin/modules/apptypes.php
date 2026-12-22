<?php
return ['kind' => 'crud', 'title' => 'Appointment types', 'singular' => 'Type', 'table' => 'appointment_types', 'name' => 'name_en', 'order' => 'sort_order, id',
    'intro' => 'What visitors can choose when they ask for an appointment. Hide every type to close the form: visitors then see only the phone number.',
    'list' => ['name_en' => ['English', 'link'], 'name_sw' => ['Kiswahili'], 'sort_order' => ['Order'], 'is_active' => ['Showing', 'yes']],
    'fields' => [
        'name' => ['label' => 'Name', 'type' => 'text', 'l' => true, 'required' => true, 'max' => 120],
        'sort_order' => ['label' => 'Order (1 comes first)', 'type' => 'number', 'half' => true],
        'is_active' => ['label' => 'Show on the website', 'type' => 'checkbox', 'default' => '1', 'half' => true],
    ]];
