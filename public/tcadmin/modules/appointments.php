<?php
/** Requests for an appointment: decide, then tell the visitor. These can be private matters, so only Super Admins open this page. */
declare(strict_types=1);
require_once ROOT . '/includes/appointments.php';
$tags = ['new' => 'New', 'confirmed' => 'Confirmed', 'declined' => 'Declined', 'done' => 'Finished'];
$ways = ['whatsapp' => 'WhatsApp', 'call' => 'Phone call', 'sms' => 'SMS', 'email' => 'Email'];
$parts = ['any' => 'any time', 'morning' => 'morning', 'afternoon' => 'afternoon', 'evening' => 'evening'];
$one = static fn(): ?array => row('SELECT * FROM appointments WHERE id = ?', [(int) get('id')]);
$when = static fn(?string $d): string => $d ? date('l j F Y, H:i', strtotime($d)) : '';

return ['kind' => 'custom', 'title' => 'Appointments',
    'save' => static function () use ($one): void {
        $a = $one();
        if (!$a) {
            flash('That request no longer exists.', 'bad');
            redirect(admin_url('appointments'));
        }
        $id = (int) $a['id'];
        switch (post('do')) {
            case 'confirm':
                $at = read_date(post('meet_at'), 'Y-m-d\TH:i', 'Y-m-d H:i:s');
                $place = post('place', 190);
                if (!$at || $place === '') {
                    flash('Choose the day, the time and the place.', 'bad');
                    return;
                }
                if ($at < date('Y-m-d H:i:s')) {
                    flash('That time has already passed. Choose a later one.', 'bad');
                    return;
                }
                $moved = $a['meet_at'] !== null && $a['status'] === 'confirmed' && $a['told_at'] !== null || ($a['moved'] && $a['status'] === 'confirmed');
                $same = $a['status'] === 'confirmed' && $a['meet_at'] === $at && $a['place'] === $place;
                update('appointments', ['status' => 'confirmed', 'meet_at' => $at, 'place' => $place, 'office_note' => post('office_note', 3000)] + ($same ? [] : ['moved' => $moved ? 1 : 0, 'told_at' => null]), $id);
                $clash = (int) val("SELECT COUNT(*) FROM appointments WHERE id <> ? AND status = 'confirmed' AND ABS(TIMESTAMPDIFF(MINUTE, meet_at, ?)) < 30", [$id, $at]);
                flash($clash ? 'Saved, but there is another appointment within 30 minutes of this time. Please check it.' : ($same ? 'Saved.' : 'Saved. Now tell the visitor, using the message below.'), $clash ? 'bad' : 'ok');
                log_activity('confirmed', 'appointments', $id);
                return;
            case 'decline':
                update('appointments', ['status' => 'declined', 'told_at' => null], $id);
                log_activity('declined', 'appointments', $id);
                flash('Declined. Now tell the visitor politely, using the message below.');
                return;
            case 'told':
                update('appointments', ['told_at' => date('Y-m-d H:i:s')], $id);
                log_activity('told the visitor about', 'appointments', $id);
                flash('Marked as told.');
                return;
            case 'done':
                update('appointments', ['status' => 'done'], $id);
                log_activity('finished', 'appointments', $id);
                flash('Marked as finished.');
                redirect(admin_url('appointments'));
            case 'delete':
                q('DELETE FROM appointments WHERE id = ?', [$id]);
                log_activity('deleted', 'appointments', $id);
                flash('Request deleted.');
                redirect(admin_url('appointments'));
        }
    },
    'show' => static function () use ($one, $tags, $ways, $parts, $when): void {
        try {
            $a = $one();
        } catch (PDOException) {
            echo '<p class="notice bad">The table for appointments is missing. Import update.sql in phpMyAdmin, then open this page again.</p>';
            return;
        }
        $btn = static fn(string $do, string $label, string $class = 'ghost', string $ask = '', string $yes = ''): string => '<form method="post"' . ($ask ? ' data-confirm="' . e($ask) . '" data-yes="' . e($yes) . '"' : '') . '>' . csrf_field() . '<input type="hidden" name="do" value="' . $do . '"><button class="b ' . $class . '">' . $label . '</button></form>';
        $told = static fn(array $r): string => in_array($r['status'], ['confirmed', 'declined'], true) && !$r['told_at'] ? ' <span class="tag new">Not told yet</span>' : '';
        if ($a) {
            $wants = date('l j F Y', strtotime($a['prefer_date'])) . ', ' . $parts[$a['prefer_part']];
            echo '<p class="crumb"><a href="' . e(admin_url('appointments')) . '">Back to appointments</a></p><div class="cols"><div><article class="card letter"><h2>' . e($a['name']) . '</h2><p class="meta">' . e(date('j F Y, H:i', strtotime($a['created_at']))) . '</p><p class="row"><span class="tag ' . ($a['status'] === 'new' ? 'new' : 'on') . '">' . $tags[$a['status']] . '</span>' . $told($a) . '</p>'
                . '<dl class="facts"><dt>Would like</dt><dd>' . e($a['type_en']) . '</dd><dt>Prefers</dt><dd>' . e($wants) . '</dd>' . ($a['area'] !== '' ? '<dt>Lives in</dt><dd>' . e($a['area']) . '</dd>' : '')
                . '<dt>Answer by</dt><dd>' . $ways[$a['contact_by']] . ', in ' . ($a['lang'] === 'sw' ? 'Kiswahili' : 'English') . '</dd><dt>Phone</dt><dd><a href="tel:' . e(preg_replace('/[^\d+]/', '', $a['phone'])) . '">' . e($a['phone']) . '</a></dd>' . ($a['email'] !== '' ? '<dt>Email</dt><dd>' . e($a['email']) . '</dd>' : '')
                . ($a['meet_at'] ? '<dt>Appointment</dt><dd><b>' . e($when($a['meet_at'])) . '</b><br>' . e($a['place']) . '</dd>' : '') . '</dl>'
                . ($a['details'] ? '<p class="body">' . nl2br(e($a['details'])) . '</p>' : '') . '<p class="help">Private. Please do not share this request.</p></article></div><div>';
            if (in_array($a['status'], ['confirmed', 'declined'], true)) {
                $subject = rawurlencode(setting('church_short') . ': ' . in_lang($a['lang'], static fn() => t('nav_appointment')));
                $links = ['whatsapp' => ['https://wa.me/' . wa_number($a['phone']) . '?text=', 'whatsapp', 'WhatsApp'], 'sms' => ['sms:' . preg_replace('/[^\d+]/', '', $a['phone']) . '?body=', 'send', 'SMS'], 'email' => ['mailto:' . rawurlencode($a['email']) . "?subject=$subject&body=", 'mail', 'Email']];
                echo '<section class="card fields" data-letter><h2>' . ($a['told_at'] ? 'You told the visitor on ' . e(date('j F, H:i', strtotime($a['told_at']))) : 'Tell ' . e($a['name'])) . '</h2><p class="help">The website does not send this by itself. Check the message, then choose how to send it. It opens ready to send from your phone or computer.</p><textarea rows="7" aria-label="Message">' . e(appointment_message($a)) . '</textarea><div class="row">';
                foreach ($links as $k => [$to, $ic, $label]) {
                    if ($k !== 'email' || $a['email'] !== '') {
                        echo '<a class="b' . ($k === $a['contact_by'] || ($a['contact_by'] === 'call' && $k === 'whatsapp') ? '' : ' ghost') . '" data-to="' . e($to) . '" href="' . e($to) . '" target="_blank" rel="noopener">' . icon($ic) . $label . '</a>';
                    }
                }
                echo '<a class="b ghost" href="tel:' . e(preg_replace('/[^\d+]/', '', $a['phone'])) . '">' . icon('phone') . 'Call</a><button type="button" class="b link" data-copytext>Copy the message</button></div></section>';
                echo $a['told_at'] ? '' : '<div class="card row">' . $btn('told', 'I have told them', '') . '<span>Press this after you send the message or call.</span></div>';
            }
            if ($a['status'] !== 'done') {
                $set = $a['status'] === 'confirmed';
                echo '<form method="post" class="card fields"><h2>' . ($set ? 'Move it, or change the place' : 'Give a time') . '</h2>' . csrf_field() . '<input type="hidden" name="do" value="confirm">'
                    . draw_field('meet_at', ['label' => 'Day and time', 'type' => 'datetime', 'required' => true], ['meet_at' => $a['meet_at'] ?? $a['prefer_date'] . ' ' . ['any' => '10:00', 'morning' => '10:00', 'afternoon' => '14:00', 'evening' => '17:00'][$a['prefer_part']]])
                    . draw_field('place', ['label' => 'Place', 'type' => 'text', 'required' => true, 'help' => 'The visitor reads this, for example: Pastor\'s office, TCRIC Msasani.'], ['place' => $a['place'] ?: setting('church_short') . ' Msasani'])
                    . draw_field('office_note', ['label' => 'Note for the office (the visitor never sees it)', 'type' => 'textarea', 'max' => 3000], $a) . '<div><button class="b">' . ($set ? 'Save the change' : 'Confirm the appointment') . '</button></div></form>';
            }
            echo '<div class="card row">' . ($a['status'] === 'confirmed' ? $btn('done', 'Mark as finished') : '') . (in_array($a['status'], ['new', 'confirmed'], true) ? $btn('decline', 'Decline', 'ghost', 'Decline this request? You can then send a polite message.', 'Decline') : '') . $btn('delete', 'Delete', 'link', 'Delete this request? It cannot be undone.', 'Delete') . '</div></div></div>';
            return;
        }
        $f = get('status', 20);
        $f = isset($tags[$f]) ? $f : '';
        $per = 25;
        $page = max(1, (int) get('page'));
        $where = $f !== '' ? 'WHERE status = ?' : '';
        $args = $f !== '' ? [$f] : [];
        // New requests first, then the coming appointments in the order they happen.
        $list = rows("SELECT * FROM appointments $where ORDER BY FIELD(status, 'new', 'confirmed', 'declined', 'done'), CASE WHEN status = 'confirmed' THEN meet_at END, created_at DESC LIMIT ? OFFSET ?", [...$args, $per, ($page - 1) * $per]);
        echo '<p class="intro">Requests from the Appointments page of the website. Only Super Admins can open this page. The website does not send messages by itself: it prepares one, and you send it from your own WhatsApp, SMS or email.</p><div class="bar"><nav class="tabs" aria-label="Filter"><a href="' . e(admin_url('appointments')) . '"' . ($f === '' ? ' aria-current="true"' : '') . '>All</a>';
        foreach ($tags as $k => $label) {
            echo '<a href="' . e(admin_url('appointments', ['status' => $k])) . '"' . ($f === $k ? ' aria-current="true"' : '') . '>' . $label . '</a>';
        }
        echo '</nav><a class="b ghost" href="' . e(admin_url('apptypes')) . '">Appointment types</a></div>';
        if (!$list) {
            echo '<p class="card">Nothing here yet.</p>';
            return;
        }
        echo '<div class="card table"><table><thead><tr><th>From</th><th>Would like</th><th>When</th><th>Status</th><th><span class="sr">Actions</span></th></tr></thead><tbody>';
        foreach ($list as $r) {
            $open = e(admin_url('appointments', ['id' => $r['id']]));
            echo '<tr><td data-l="From"><a href="' . $open . '"><b>' . e($r['name']) . '</b></a></td><td data-l="Would like">' . e($r['type_en']) . '</td><td data-l="When">' . e($r['meet_at'] ? date('D j M, H:i', strtotime($r['meet_at'])) : 'Prefers ' . date('D j M', strtotime($r['prefer_date'])) . ', ' . $parts[$r['prefer_part']])
                . '</td><td data-l="Status"><span><span class="tag ' . ($r['status'] === 'new' ? 'new' : 'on') . '">' . $tags[$r['status']] . '</span>' . $told($r) . '</span></td><td class="acts"><a class="b ghost sm" href="' . $open . '">Open</a></td></tr>';
        }
        echo '</tbody></table></div>' . pagination((int) val("SELECT COUNT(*) FROM appointments $where", $args), $per, $page);
    }];
