<?php
declare(strict_types=1);
require __DIR__ . '/includes/page.php';
$list = rows('SELECT * FROM books WHERE is_active = 1 ORDER BY sort_order, id');
$meta = ['title' => t('nav_books'), 'description' => excerpt(t('books_intro'))];
require __DIR__ . '/includes/header.php';
echo page_banner(t('nav_books'));
?>
<section<?= part_tag('main') ?> class="sec light"><div class="wrap"><?= section_head(t('books_label'), t('books_title'), t('books_intro')) ?><?php if ($list): ?><div class="grid3"><?php foreach ($list as $b) { echo book_card($b); } ?></div><?php else: ?><?= empty_note(t('books_none')) ?><?php endif ?></div></section>
<?php require __DIR__ . '/includes/footer.php';
