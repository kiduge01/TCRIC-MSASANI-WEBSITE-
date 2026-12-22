<?php
declare(strict_types=1);
if (!defined('ROOT')) {
    require __DIR__ . '/includes/page.php';
}
http_response_code(404);
$meta = ['title' => t('nf_title'), 'noindex' => true];
require __DIR__ . '/includes/header.php';
echo page_banner(t('nf_title'));
?>
<section class="sec light"><div class="wrap narrow nf"><img src="<?= e(logo_url('light')) ?>" alt="<?= e(setting('church_short')) ?>"><p class="big404" aria-hidden="true">404</p><p class="lead"><?= e(t('nf_text')) ?></p><p class="btns"><?= btn(url(''), t('nav_home')) . btn(url('services'), t('nav_services'), 'ghost') . btn(url('sermons'), t('nav_sermons'), 'ghost') . btn(url('contact'), t('nav_contact'), 'ghost') ?></p></div></section>
<?php require __DIR__ . '/includes/footer.php';
