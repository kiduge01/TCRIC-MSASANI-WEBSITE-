<?php
/** Opens one admin module: module.php?m=news. Each module is described by a file in /tcadmin/modules. */
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';
require_login();
$m = get('m', 30);
if (!preg_match('/^[a-z]+$/', $m) || !is_file(__DIR__ . "/modules/$m.php")) {
    flash('That page does not exist.', 'bad');
    redirect(url('tcadmin/'));
}
if (!can($m)) {
    flash('Your account does not have access to that page.', 'bad');
    redirect(url('tcadmin/'));
}
$mod = require __DIR__ . "/modules/$m.php";
$active = $m;
$act = get('a', 20) ?: 'list';
$id = (int) get('id');
require __DIR__ . '/includes/' . ['crud' => 'crud', 'settings' => 'settings-form', 'inbox' => 'inbox', 'custom' => 'custom'][$mod['kind']] . '.php';
