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
require __DIR__ . '/includes/questions.php';
$questions = part('questions') ? visitor_questions() : [];
$meta = ['title' => t('nav_contact'), 'seo_title' => t('contact_seo_title'), 'description' => t('contact_seo_text') . ' ' . setting('phone'),
    'jsonld' => $questions ? ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(static fn($x) => ['@type' => 'Question', 'name' => $x[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $x[1]]], $questions)] : []];
require __DIR__ . '/includes/header.php';
echo page_banner(t('nav_contact'));
?>
<section<?= part_tag('main') ?> class="sec light"><div class="wrap"><div class="split top">
  <div><?= section_head(t('contact_label'), t('contact_title')) ?><p class="lead"><?= e(t('contact_intro')) ?></p><p><?= e(t('visit_text')) ?></p><p class="btns"><?= btn(safe_link(setting('map_link')), t('directions')) ?><?= btn(url('appointment'), t('appt_ask'), 'ghost') ?></p><?= social_links('social big') ?></div>
  <form class="panel form" method="post" id="form" action="<?= e(url('contact')) ?>#form"><h2><?= e(t('contact_form_title')) ?></h2><?= flash_html() ?><?php if ($error): ?><p class="notice bad" role="alert"><?= e($error) ?></p><?php endif ?>
    <?= csrf_field() . honeypot() . field('name', t('f_name'), 'text', true, 'maxlength="120" autocomplete="name"') ?><div class="two"><?= field('phone', t('f_phone'), 'tel', false, 'maxlength="40" autocomplete="tel"') . field('email', t('f_email_opt'), 'email', false, 'maxlength="190" autocomplete="email"') ?></div><?= field('subject', t('f_subject'), 'text', false, 'maxlength="190"') . field('message', t('f_message'), 'textarea', true, 'maxlength="5000"') ?>
    <button class="btn" type="submit"><span><?= e(t('f_send')) ?></span><?= icon('send') ?></button></form></div>
  <?php require __DIR__ . '/includes/contact-cards.php' ?>
</div></section>
<?php if ($questions): ?><section<?= part_tag('questions') ?> class="sec dark" id="questions"><div class="wrap split top">
  <div class="sticky"><?= section_head(t('ask_label'), t('ask_title')) ?></div>
  <div class="beliefs asks"><?php foreach ($questions as $n => [$q, $a, $link]): ?><details<?= $n < 2 ? ' open' : '' ?>><summary><h3><?= e($q) ?></h3><?= icon('down') ?></summary><div><p><?= e($a) ?></p><?= $link ?></div></details><?php endforeach ?></div>
</div></section><?php endif ?>
<?php require __DIR__ . '/includes/footer.php';
