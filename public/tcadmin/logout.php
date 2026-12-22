<?php
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && user() && csrf_ok()) {
    log_activity('signed out');
    $_SESSION = [];
    session_regenerate_id(true);
    flash('You are signed out.');
}
redirect(url('tcadmin/login.php'));
