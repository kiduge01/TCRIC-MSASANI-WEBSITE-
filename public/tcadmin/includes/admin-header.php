<?php
/** Top of every signed-in admin page. Set $pageTitle and $active first. */
declare(strict_types=1);
$me = user();
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1<?= empty($wide) ? '' : ', interactive-widget=resizes-content' ?>"><meta name="robots" content="noindex">
<title><?= e($pageTitle) ?> | <?= e(setting('church_short')) ?> Admin</title>
<?= icon_links() ?>
<link rel="stylesheet" href="<?= e(url('tcadmin/assets/vendor/quill.snow.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('tcadmin/assets/admin.css')) ?>">
<style>:root{--primary:<?= preg_match('/^#[0-9a-f]{6}$/i', setting('color_primary')) ? setting('color_primary') : '#c0142f' ?>}</style>
</head>
<body<?= empty($wide) ? '' : ' class="wide"' ?> data-base="<?= e(url('')) ?>" data-api="<?= e(url('tcadmin/media-api.php')) ?>" data-csrf="<?= e(csrf_token()) ?>">
<?php require __DIR__ . '/admin-sidebar.php' ?>
<div class="page">
<header class="head">
  <button class="b ghost menu" type="button" aria-controls="side" aria-expanded="false"><?= icon('menu') ?><span class="sr">Menu</span></button>
  <h1><?= e($pageTitle) ?></h1>
  <div class="me"><a href="<?= e(url('')) ?>" target="_blank" rel="noopener">View website</a><a href="<?= e(url('tcadmin/password.php')) ?>" title="Change password"><?= e($me['name']) ?></a>
    <form method="post" action="<?= e(url('tcadmin/logout.php')) ?>"><?= csrf_field() ?><button class="b ghost">Sign out</button></form></div>
</header>
<main>
<?= flash_html() ?>
