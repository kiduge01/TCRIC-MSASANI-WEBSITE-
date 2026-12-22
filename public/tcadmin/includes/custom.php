<?php
/** Modules with their own page: 'save' handles a submitted form, 'show' prints the page. */
declare(strict_types=1);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($mod['save'])) {
        $mod['save']();
    }
    redirect($_SERVER['REQUEST_URI']);
}
$pageTitle = $mod['title'];
$wide = !empty($mod['wide']);
require __DIR__ . '/admin-header.php';
$mod['show']();
require __DIR__ . '/admin-footer.php';
