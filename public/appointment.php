<?php
/** Ask for an appointment. Requests are answered in Admin > Appointments. */
declare(strict_types=1);
require_once __DIR__ . '/includes/page.php';
require_once __DIR__ . '/includes/visitor-form.php';
require_once __DIR__ . '/includes/appointments.php';
$types = appointment_types();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $types) {
    $way = in_array(post('contact_by'), APPOINTMENT_WAYS, true) ? post('contact_by') : 'whatsapp';
    $part = in_array(post('prefer_part'), APPOINTMENT_PARTS, true) ? post('prefer_part') : 'any';
    $day = DateTimeImmutable::createFromFormat('!Y-m-d', post('prefer_date', 10));
    if (post('website') === '') {
        $error = match (true) {
            !isset($types[post('type')]) => t('err_fields'),
            !$day || $day < new DateTimeImmutable('today') || $day > new DateTimeImmutable('today +1 year') => t('err_date'),
            $way === 'email' && post('email') === '' => t('err_way_email'),
            default => visitor_form_error('appointment', ['name', 'phone']),
        };
        if ($error === '') {
            $type = $types[post('type')];
            insert('appointments', ['type_en' => $type['name_en'], 'type_sw' => $type['name_sw'] ?: $type['name_en'], 'name' => post('name', 120), 'phone' => post('phone', 40), 'email' => post('email', 190),
                'contact_by' => $way, 'prefer_date' => $day->format('Y-m-d'), 'prefer_part' => $part, 'area' => post('area', 190), 'details' => post('details', 3000), 'lang' => lang()]);
            notify_office('request for an appointment', 'Someone'); // these can be private matters, so the email has no name in it
        }
    }
    if ($error === '') {
        $_SESSION['appt_ok'] = [post('name', 120), $way, $way === 'email' ? post('email', 190) : post('phone', 40)];
        redirect(url('appointment') . '#form');
    }
}
$ok = $_SESSION['appt_ok'] ?? null;
unset($_SESSION['appt_ok']);
$options = static function (string $name, array $list, string $first = ''): string {
    $o = $first !== '' ? '<option value="">' . e($first) . '</option>' : '';
    foreach ($list as $k => $label) {
        $o .= '<option value="' . e($k) . '"' . (post($name) === (string) $k ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    return '<select id="f-' . $name . '" name="' . $name . '"' . ($first !== '' ? ' required' : '') . '>' . $o . '</select>';
};
$pick = static fn(string $name, string $label, string $select, bool $need = false): string => '<div class="field"><label for="f-' . $name . '">' . e($label) . ($need ? ' <span aria-hidden="true">*</span>' : '') . '</label>' . $select . '</div>';
$names = static fn(string $prefix, array $keys): array => array_combine($keys, array_map(static fn($k) => t($prefix . $k), $keys));
$meta = ['title' => t('nav_appointment'), 'description' => excerpt(t('appt_intro'))];
require __DIR__ . '/includes/header.php';
echo page_banner(t('nav_appointment'));
?>
<section<?= part_tag('main') ?> class="sec light"><div class="wrap split top">
  <div><?= section_head(t('appt_label'), t('appt_title')) ?><p class="lead"><?= e(t('appt_intro')) ?></p>
    <?php if (part('phone')): ?><div<?= part_tag('phone') ?> class="callbox"><h3><?= e(t('appt_urgent')) ?></h3><p class="bignum"><a href="<?= e(phone_href()) ?>"><?= e(setting('phone')) ?></a></p><p><?= e(t('appt_urgent_text')) ?></p><p class="btns"><a class="btn" href="<?= e(phone_href()) ?>"><?= icon('phone') ?><span><?= e(t('call_us')) ?></span></a><a class="btn ghost" href="<?= e(whatsapp_url(t('contact_wa_msg'))) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?><span>WhatsApp</span></a></p></div><?php endif ?></div>
<?php if ($ok): ?>
  <div class="panel thanks" id="form" role="status"><?= icon('calendar') ?><h2><?= e(t('appt_ok_title', ['name' => $ok[0]])) ?></h2><p><?= e(t('appt_ok_text', ['way' => t('appt_way_' . $ok[1]), 'contact' => $ok[2]])) ?></p><p><?= e(t('appt_ok_wait')) ?></p><p class="btns"><?= btn(url(''), t('nav_home')) ?></p></div>
<?php elseif ($types): ?>
  <form class="panel form" method="post" id="form" action="<?= e(url('appointment')) ?>#form"><?php if ($error): ?><p class="notice bad" role="alert"><?= e($error) ?></p><?php endif ?>
    <?= csrf_field() . honeypot() . $pick('type', t('appt_type'), $options('type', array_map(static fn($x) => l($x, 'name'), $types), t('appt_choose')), true) ?>
    <div class="two"><?= field('prefer_date', t('appt_date'), 'date', true, 'min="' . date('Y-m-d') . '" max="' . date('Y-m-d', strtotime('+1 year')) . '"') . $pick('prefer_part', t('appt_part'), $options('prefer_part', $names('appt_', APPOINTMENT_PARTS))) ?></div>
    <?= field('name', t('f_name'), 'text', true, 'maxlength="120" autocomplete="name"') ?>
    <div class="two"><?= field('phone', t('f_phone'), 'tel', true, 'maxlength="40" autocomplete="tel"') . field('email', t('f_email_opt'), 'email', false, 'maxlength="190" autocomplete="email"') ?></div>
    <?= $pick('contact_by', t('appt_reach'), $options('contact_by', $names('appt_way_', APPOINTMENT_WAYS))) . field('area', t('appt_area'), 'text', false, 'maxlength="190" autocomplete="address-level3"') . field('details', t('appt_details'), 'textarea', false, 'maxlength="3000"') ?>
    <p class="private"><?= icon('shield') ?><span><?= e(t('appt_private')) ?></span></p>
    <button class="btn" type="submit"><span><?= e(t('appt_send')) ?></span><?= icon('send') ?></button></form>
<?php endif ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php';
