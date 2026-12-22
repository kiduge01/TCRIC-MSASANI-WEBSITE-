<?php
/** Shared by the appointment form and Admin > Appointments. */
declare(strict_types=1);

const APPOINTMENT_WAYS = ['whatsapp', 'call', 'sms', 'email'];
const APPOINTMENT_PARTS = ['any', 'morning', 'afternoon', 'evening'];

/** The kinds of appointment visitors can choose, by id. Empty until update.sql has added the tables. */
function appointment_types(): array
{
    try {
        return array_column(rows('SELECT * FROM appointment_types WHERE is_active = 1 ORDER BY sort_order, id'), null, 'id');
    } catch (PDOException) {
        return [];
    }
}

/** How many requests still wait for an answer. */
function appointments_waiting(): int
{
    try {
        return (int) val("SELECT COUNT(*) FROM appointments WHERE status = 'new' OR (told_at IS NULL AND status IN ('confirmed', 'declined'))");
    } catch (PDOException) {
        return 0;
    }
}

/** The message that tells a visitor what was decided, in the language they used on the website. */
function appointment_message(array $a): string
{
    return in_lang($a['lang'], static function () use ($a): string {
        $at = $a['meet_at'] ? new DateTimeImmutable($a['meet_at']) : null;
        return t(match (true) {
            $a['status'] === 'declined' => 'appt_msg_decline',
            (bool) $a['moved'] => 'appt_msg_move',
            default => 'appt_msg_confirm',
        }, ['name' => $a['name'], 'church' => setting('church_short'), 'type' => l($a, 'type'), 'place' => $a['place'],
            'when' => $at ? day_name((int) $at->format('N')) . ', ' . format_date($at) . ', ' . format_time($at) : '']);
    });
}
