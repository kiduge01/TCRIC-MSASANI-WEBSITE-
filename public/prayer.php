<?php
declare(strict_types=1);
require __DIR__ . '/includes/page.php';
require_once __DIR__ . '/includes/visitor-form.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('website') === '') {
        $error = visitor_form_error('prayer', ['name', 'phone', 'request']);
        if ($error === '') {
            insert('prayer_requests', ['name' => post('name', 120), 'phone' => post('phone', 40), 'email' => post('email', 190), 'request' => post('request', 5000), 'is_confidential' => isset($_POST['is_confidential']) ? 1 : 0]);
            notify_office('prayer request', isset($_POST['is_confidential']) ? 'Someone' : post('name', 120));
        }
    }
    if ($error === '') { flash(t('prayer_sent')); redirect(url('prayer') . '#form'); }
}
$meta = ['title' => t('nav_prayer'), 'seo_title' => t('prayer_seo_title'), 'description' => t('prayer_seo_text')];
require __DIR__ . '/includes/header.php';
echo page_banner(t('nav_prayer'));
?>
<?php if ($online = online_prayer()): ?><section class="sec dark tight"><div class="wrap"><?= $online ?></div></section><?php endif ?>
<section<?= part_tag('main') ?> class="sec light"><div class="wrap split top">
  <div><?= section_head(t('prayer_label'), t('prayer_title')) ?><p class="lead"><?= e(t('prayer_intro')) ?></p>
    <?php if (part('phone')): ?><div<?= part_tag('phone') ?> class="callbox"><h3><?= e(t('prayer_call')) ?></h3><p class="bignum"><a href="<?= e(phone_href()) ?>"><?= e(setting('phone')) ?></a></p><p class="btns"><a class="btn" href="<?= e(phone_href()) ?>"><?= icon('phone') ?><span><?= e(t('call_us')) ?></span></a><a class="btn ghost" href="<?= e(whatsapp_url(t('prayer_wa_msg'))) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?><span>WhatsApp</span></a></p></div><?php endif ?></div>
  <form class="panel form" method="post" id="form" action="<?= e(url('prayer')) ?>#form"><?= flash_html() ?><?php if ($error): ?><p class="notice bad" role="alert"><?= e($error) ?></p><?php endif ?>
    <?= csrf_field() . honeypot() . field('name', t('f_name'), 'text', true, 'maxlength="120" autocomplete="name"') . field('phone', t('f_phone'), 'tel', true, 'maxlength="40" autocomplete="tel"') . field('email', t('f_email_opt'), 'email', false, 'maxlength="190" autocomplete="email"') . field('request', t('prayer_request'), 'textarea', true, 'maxlength="5000"') ?>
    <label class="check"><input type="checkbox" name="is_confidential" value="1"<?= isset($_POST['is_confidential']) ? ' checked' : '' ?>><span><?= e(t('prayer_confidential')) ?></span></label>
    <p class="private"><?= icon('shield') ?><span><?= e(t('prayer_private')) ?></span></p>
    <button class="btn" type="submit"><span><?= e(t('prayer_send')) ?></span><?= icon('send') ?></button></form>
</div></section>
<?php require __DIR__ . '/includes/footer.php';
