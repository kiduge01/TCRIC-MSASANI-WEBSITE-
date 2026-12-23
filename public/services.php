<?php
declare(strict_types=1);
require __DIR__ . '/includes/page.php';
$meta = ['title' => t('services_title'), 'description' => t('services_intro') . ' ' . setting_l('address')];
require __DIR__ . '/includes/header.php';
echo page_banner(t('services_title'));
$full = true;
?>
<section<?= part_tag('main') ?> class="sec light"><div class="wrap"><?= section_head(t('services_label'), t('services_heading'), t('services_intro') . ' ' . t('timetable_intro')) ?><?php require __DIR__ . '/includes/special-dates.php'; require __DIR__ . '/includes/timetable.php' ?></div></section>
<?php if (part('contact')): ?><section<?= part_tag('contact') ?> class="sec dark"><div class="wrap"><?= section_head(t('contact_label'), t('contact_title'), t('contact_intro'), btn(safe_link(setting('map_link')), t('directions'))) ?><?php require __DIR__ . '/includes/contact-cards.php' ?></div></section><?php endif ?>
<?php require __DIR__ . '/includes/footer.php';
