<?php
/** Choose a new password from an emailed link. */
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/door.php';
header('Referrer-Policy: no-referrer');
$token = typed('token') ?: get('token');
$r = row('SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()', [hash('sha256', $token)]);
if (!$r) {
    flash('That reset link has expired or was already used. Please ask for a new one.', 'bad');
    redirect(url('tcadmin/login.php'));
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = csrf_ok() ? password_problem(typed('password'), typed('again')) : 'Please try again.';
    if ($error === '') {
        update('users', ['password_hash' => password_hash(typed('password'), PASSWORD_DEFAULT), 'must_change_password' => 0], (int) $r['user_id']);
        q('UPDATE password_resets SET used_at = NOW() WHERE id = ?', [(int) $r['id']]);
        insert('activity_log', ['user_id' => (int) $r['user_id'], 'action' => 'reset password']);
        flash('Your new password is saved. You can sign in now.');
        redirect(url('tcadmin/login.php'));
    }
}
door('Choose a new password', '<form method="post">' . csrf_field() . '<input type="hidden" name="token" value="' . e($token) . '">' . door_input('password', 'New password', 'password', 'new-password') . door_input('again', 'New password again', 'password', 'new-password') . '<button class="b">Save password</button></form>', $error);
