<?php
/** Change your own password. The default password must be changed here first. */
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/door.php';
$u = require_login();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = password_verify(typed('current'), $u['password_hash']) ? (password_verify(typed('password'), $u['password_hash']) ? 'Choose a password that is different from the current one.' : password_problem(typed('password'), typed('again'))) : 'Your current password is not correct.';
    if ($error === '') {
        $u['password_hash'] = password_hash(typed('password'), PASSWORD_DEFAULT);
        update('users', ['password_hash' => $u['password_hash'], 'must_change_password' => 0], (int) $u['id']);
        sign_in($u);
        log_activity('changed password');
        flash('Your new password is saved.');
        redirect(url('tcadmin/'));
    }
}
$first = $u['must_change_password'] ? '<p>Before you start, please replace the temporary password with your own. Use at least 10 characters, with letters and numbers.</p>' : '';
door('Change password', $first . '<form method="post">' . csrf_field() . door_input('current', 'Current password', 'password', 'current-password') . door_input('password', 'New password', 'password', 'new-password') . door_input('again', 'New password again', 'password', 'new-password') . '<button class="b">Save password</button></form>'
    . ($first ? '' : '<p><a href="' . e(url('tcadmin/')) . '">Back to the dashboard</a></p>'), $error);
