<?php
/** Special dates: Christmas, a seminar week, a cancelled service. The normal timetable returns by itself afterwards. */
try {
    val('SELECT COUNT(*) FROM special_services');
} catch (PDOException) {
    flash('Special dates need one more step: import update.sql in phpMyAdmin.', 'bad');
    redirect(url('tcadmin/'));
}
$days = [1 => 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
$kinds = ['extra' => 'Add a service, and keep the normal services of that day', 'instead' => 'Hold this instead of the normal services of that day', 'change' => 'Change the time of a normal service', 'cancel' => 'A normal service is not held'];
$normal = [];
foreach (rows('SELECT * FROM services_timetable ORDER BY day_of_week, start_time IS NULL, start_time, sort_order') as $s) {
    $normal[$s['id']] = $s;
}
$label = static fn(array $s): string => $days[(int) $s['day_of_week']] . ': ' . $s['name_en'] . ($s['start_time'] ? ', ' . substr($s['start_time'], 0, 5) : '');
$last = static fn(array $r): string => $r['date_to'] ?: $r['date_from'];

return ['kind' => 'crud', 'title' => 'Special dates', 'singular' => 'Special date', 'table' => 'special_services', 'name' => 'name_en', 'view' => static fn($r) => 'services',
    'order' => 'COALESCE(date_to, date_from) < CURDATE(), date_from, start_time IS NULL, start_time',
    'intro' => 'For Christmas, a seminar or any week that is different. The countdown, the homepage, the footer and the Service times page follow these dates, and the normal timetable comes back by itself afterwards. If a day has several special services, add one entry for each.',
    'list' => ['name_en' => ['Name', 'link'],
        'date_from' => ['Date', 'fn', static fn($r) => date('D j M Y', strtotime($r['date_from'])) . ($last($r) !== $r['date_from'] ? ' to ' . date('D j M Y', strtotime($last($r))) : '')],
        'kind' => ['What happens', 'fn', static fn($r) => match ($r['kind']) {
            'extra' => 'Added service', 'instead' => 'Instead of the normal services',
            'change' => 'New time for ' . ($normal[$r['service_id']]['name_en'] ?? ''),
            default => ($normal[$r['service_id']]['name_en'] ?? 'All services') . ' not held' }],
        'start_time' => ['Time', 'fn', static fn($r) => $r['kind'] === 'cancel' ? '' : ($r['start_time'] ? substr($r['start_time'], 0, 5) . ($r['end_time'] ? ' to ' . substr($r['end_time'], 0, 5) : '') : 'Not set')],
        'is_active' => ['Showing', 'fn', static fn($r) => $last($r) < date('Y-m-d') ? 'Past' : ($r['is_active'] ? 'Yes' : 'No')]],
    'check' => static function (array $d) use ($normal, $days): array {
        $bad = [];
        $end = $d['date_to'] ?: $d['date_from'];
        if ($d['date_from'] && $end < $d['date_from']) {
            $bad[] = 'The last day must be after the first day.';
        } elseif ($d['date_from'] && $d['service_id'] && in_array($d['kind'], ['change', 'cancel'], true)) {
            $day = (int) $normal[$d['service_id']]['day_of_week'];
            for ($x = new DateTimeImmutable($d['date_from']), $i = 0, $hit = false; $i < 7 && $x->format('Y-m-d') <= $end; $i++, $x = $x->modify('+1 day')) {
                $hit = $hit || (int) $x->format('N') === $day;
            }
            if (!$hit) {
                $bad[] = $normal[$d['service_id']]['name_en'] . ' is on ' . $days[$day] . ', and there is no ' . $days[$day] . ' in the dates you chose.';
            }
        }
        if ($d['kind'] === 'change' && !$d['service_id']) {
            $bad[] = 'Choose the service that gets a new time.';
        }
        if ($d['kind'] === 'change' && !$d['start_time']) {
            $bad[] = 'Enter the new start time.';
        }
        if ($d['kind'] !== 'cancel' && $d['end_time'] && (!$d['start_time'] || $d['start_time'] === $d['end_time'])) {
            $bad[] = 'Enter a start time and a different end time.';
        }
        return $bad;
    },
    'fields' => [
        'kind' => ['label' => 'What happens', 'type' => 'select', 'options' => $kinds, 'default' => 'extra'],
        'name' => ['label' => 'Name', 'type' => 'text', 'l' => true, 'required' => true, 'max' => 120, 'help' => 'For example: Christmas Service, Marriage Seminar. For a change or a cancelled service, write the reason.'],
        'date_from' => ['label' => 'Date', 'type' => 'date', 'required' => true, 'half' => true],
        'date_to' => ['label' => 'Last day', 'type' => 'date', 'half' => true, 'help' => 'Leave empty for one day.'],
        'service_id' => ['label' => 'Which normal service', 'type' => 'select', 'null' => true, 'options' => ['' => 'All services on these dates'] + array_map($label, $normal), 'when' => 'change cancel'],
        'start_time' => ['label' => 'Starts', 'type' => 'time', 'half' => true, 'when' => 'extra instead change'],
        'end_time' => ['label' => 'Ends', 'type' => 'time', 'half' => true, 'when' => 'extra instead change', 'help' => 'It may end after midnight, for example 22:00 to 01:00.'],
        'note' => ['label' => 'Note for visitors', 'type' => 'textarea', 'l' => true, 'max' => 500],
        'is_active' => ['label' => 'Show on the website', 'type' => 'checkbox', 'default' => '1'],
    ]];
