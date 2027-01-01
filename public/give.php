<?php
declare(strict_types=1);
require __DIR__ . '/includes/page.php';
$p = page_texts()['give'] ?? not_found();
$meta = ['title' => l($p, 'title'), 'description' => excerpt(preg_replace('~<h3>.*?</h3>~s', '', l($p, 'body'))), 'image' => $p['image']];
require __DIR__ . '/includes/header.php';
echo page_banner(l($p, 'title'));
if (part('bank') && setting('bank_account') !== '') {
    require __DIR__ . '/includes/bank-card.php';
}
?>
<section<?= part_tag('main') ?> class="sec light"><div class="wrap split top">
  <div><div class="prose"><?= rich(l($p, 'body')) ?></div><p class="btns"><?= btn(whatsapp_url(t('give_wa_msg')), t('give_ask')) ?></p></div>
  <div class="portrait arch tilt"><?= img($p['image'], '', '(max-width:900px) 90vw, 480px') ?></div>
</div></section>
<?php if (part('verse')): ?><section<?= part_tag('verse') ?> class="sec dark tight"><div class="wrap narrow versetext"><blockquote><p><?= e(t('give_verse')) ?></p><cite><?= e(t('give_verse_ref')) ?></cite></blockquote></div></section><?php endif ?>
<?php require __DIR__ . '/includes/footer.php';
