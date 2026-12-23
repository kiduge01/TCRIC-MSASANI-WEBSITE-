<?php
declare(strict_types=1);
require __DIR__ . '/includes/page.php';
require __DIR__ . '/includes/visitor-form.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('website') === '') {
        $error = visitor_form_error('testimony', ['name', 'body']);
        if ($error === '') {
            insert('testimonies', ['name' => post('name', 120), 'location' => post('location', 120), 'phone' => post('phone', 40), 'body' => post('body', 5000)]);
            notify_office('testimony', post('name', 120));
        }
    }
    if ($error === '') { flash(t('testimony_sent')); redirect(url('testimonies') . '#form'); }
}
$per = 9;
$page = max(1, (int) get('page'));
$total = (int) val("SELECT COUNT(*) FROM testimonies WHERE status = 'approved'");
$list = rows("SELECT * FROM testimonies WHERE status = 'approved' ORDER BY created_at DESC LIMIT ? OFFSET ?", [$per, ($page - 1) * $per]);
$meta = ['title' => t('nav_testimonies'), 'description' => t('testimony_intro')];
require __DIR__ . '/includes/header.php';
echo page_banner(t('nav_testimonies'));
?>
<?php if ($list && part('stories')): ?><section<?= part_tag('stories') ?> class="sec dark"><div class="wrap"><?= section_head(t('testimony_label'), t('testimony_title'), t('testimony_intro')) ?>
  <div class="tcols"><?php foreach ($list as $s): ?><figure class="tcard glass"><blockquote><?= nl2br(e($s['body'])) ?></blockquote><figcaption><b><?= e($s['name']) ?></b><span><?= e($s['location']) ?></span></figcaption></figure><?php endforeach ?></div><?= pagination($total, $per, $page) ?>
</div></section><?php endif ?>
<section<?= part_tag('main') ?> class="sec light"><div class="wrap split top"><div><?= section_head(t('testimony_label'), t('testimony_share')) ?><p class="lead"><?= e($list ? t('testimony_review') : t('testimony_intro')) ?></p><?php if (!$list): ?><p><?= e(t('testimony_review')) ?></p><?php endif ?></div>
  <form class="panel form" method="post" id="form" action="<?= e(url('testimonies')) ?>#form"><?= flash_html() ?><?php if ($error): ?><p class="notice bad" role="alert"><?= e($error) ?></p><?php endif ?>
    <?= csrf_field() . honeypot() . field('name', t('f_name'), 'text', true, 'maxlength="120" autocomplete="name"') . field('location', t('testimony_location'), 'text', false, 'maxlength="120"') . field('phone', t('f_phone_opt'), 'tel', false, 'maxlength="40" autocomplete="tel"') . field('body', t('testimony_yours'), 'textarea', true, 'maxlength="5000"') ?>
    <button class="btn" type="submit"><span><?= e(t('testimony_share')) ?></span><?= icon('send') ?></button></form>
</div></section>
<?php require __DIR__ . '/includes/footer.php';
