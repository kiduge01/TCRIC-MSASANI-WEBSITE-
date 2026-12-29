<?php
/** Short answers to what visitors ask first. The facts come from the timetable and the settings, so they change together with them. */
declare(strict_types=1);

/** @return array<int, array{0: string, 1: string, 2: string}> question, answer, link */
function visitor_questions(): array
{
    $line = static fn(array $s): string => l($s, 'name') . ', ' . service_time($s);
    $sunday = $week = [];
    foreach (timetable() as $s) {
        if ((int) $s['day_of_week'] === 7) {
            $sunday[] = $line($s);
        } else {
            $week[] = day_name((int) $s['day_of_week']) . ': ' . $line($s);
        }
    }
    $list = [['where', ['address' => setting_l('address')], btn(safe_link(setting('map_link')), t('directions'), 'ghost')]];
    if ($sunday) {
        $list[] = ['sunday', ['times' => implode('; ', $sunday)], btn(url('services'), t('timetable_full'), 'ghost')];
    }
    if ($week) {
        $list[] = ['week', ['times' => implode('; ', $week)], ''];
    }
    $list[] = ['book', [], btn(url('appointment'), t('appt_ask'), 'ghost')];
    $list[] = ['pastor', ['name' => setting('pastor_name'), 'title' => setting_l('pastor_title')], btn(url('pastor'), t('about_pastor_link'), 'ghost')];
    $list[] = ['prayer', ['phone' => setting('phone')], btn(url('prayer'), t('prayer_send'), 'ghost')];
    $list[] = [setting('bank_account') !== '' ? 'give' : 'give_only', ['phone' => setting('phone')], btn(url('give'), t('nav_give'), 'ghost')];
    $out = [];
    foreach ($list as [$key, $vars, $link]) {
        $q = t('ask_' . str_replace('_only', '', $key));
        $a = t("ask_{$key}_a", $vars);
        if ($q !== '' && $a !== '') { // a text taken off in the page editor takes its question away
            $out[] = [$q, $a, $link];
        }
    }
    return $out;
}
