<?php
declare(strict_types=1);
require __DIR__ . '/includes/page.php';
require __DIR__ . '/includes/visitor-form.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('website') === '') {
        $error = post('phone') === '' && post('email') === '' ? t('err_contact') : visitor_form_error('contact', ['name', 'message']);
        if ($error === '') {
            insert('contact_messages', ['name' => post('name', 120), 'phone' => post('phone', 40), 'email' => post('email', 190), 'subject' => post('subject', 190), 'message' => post('message', 5000)]);
            notify_office('message', post('name', 120));
        }
    }
    if ($error === '') { flash(t('contact_sent')); redirect(url('contact') . '#form'); }
}
$meta = ['title' => t('nav_contact'), 'description' => t('contact_intro') . ' ' . setting('phone')];
require __DIR__ . '/includes/header.php';
echo page_banner(t('nav_contact'));
?>
<section<?= part_tag('main') ?> class="sec light"><div class="wrap"><div class="split top">
  <div><?= section_head(t('contact_label'), t('contact_title')) ?><p class="lead"><?= e(t('contact_intro')) ?></p><?= btn(safe_link(setting('map_link')), t('directions')) ?> <?= btn(url('appointment'), t('appt_ask'), 'ghost') ?><?= social_links('social big') ?></div>
  <form class="panel form" method="post" id="form" action="<?= e(url('contact')) ?>#form"><h2><?= e(t('contact_form_title')) ?></h2><?= flash_html() ?><?php if ($error): ?><p class="notice bad" role="alert"><?= e($error) ?></p><?php endif ?>
    <?= csrf_field() . honeypot() . field('name', t('f_name'), 'text', true, 'maxlength="120" autocomplete="name"') ?><div class="two"><?= field('phone', t('f_phone'), 'tel', false, 'maxlength="40" autocomplete="tel"') . field('email', t('f_email_opt'), 'email', false, 'maxlength="190" autocomplete="email"') ?></div><?= field('subject', t('f_subject'), 'text', false, 'maxlength="190"') . field('message', t('f_message'), 'textarea', true, 'maxlength="5000"') ?>
    <button class="btn" type="submit"><span><?= e(t('f_send')) ?></span><?= icon('send') ?></button></form></div>
  <?php require __DIR__ . '/includes/contact-cards.php' ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php';
