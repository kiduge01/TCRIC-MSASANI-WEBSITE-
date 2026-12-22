<?php
$sections = ['countdown' => 'Next service countdown', 'welcome' => 'Welcome from the pastor', 'timetable' => 'Weekly timetable', 'ministries' => 'Ministries', 'sermon' => 'Latest sermon', 'news' => 'Latest news', 'events' => 'Upcoming events', 'scripture' => 'Scripture of the day',
    'books' => 'Books', 'testimonies' => 'Testimonies (once some are approved)', 'prayer' => 'Prayer invitation', 'app' => 'Install as an app', 'social' => 'Social media', 'contact' => 'Map and contact'];
$show = [];
foreach ($sections as $k => $label) {
    $show["home_show_$k"] = ['label' => $label, 'type' => 'checkbox', 'half' => true];
}
return ['kind' => 'settings', 'title' => 'Homepage', 'intro' => 'Headings and buttons are under Text and labels. The large pictures at the top are under Hero slides. The welcome message is under Pastor. Parts that are not ticked here still have their own page in the menu. Events and testimonies show by themselves once there are some.', 'groups' => [
    'show' => ['title' => 'Sections to show', 'fields' => $show],
    'pics' => ['title' => 'Pictures', 'fields' => [
        'home_scripture_image' => ['label' => 'Scripture background', 'type' => 'image', 'half' => true],
        'home_prayer_image' => ['label' => 'Prayer background', 'type' => 'image', 'half' => true],
        'live_image' => ['label' => 'Watch live background (Sermons page)', 'type' => 'image', 'half' => true],
    ]],
]];
