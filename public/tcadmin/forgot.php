<?php
/** Ask for a password-reset link. The answer is the same whether or not the email is known. */
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/door.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) {
    $u = row('SELECT * FROM users WHERE email = ? AND is_active = 1', [mb_strtolower(post('email', 190))]);
    if (!too_many('forgot', 5, 60) && $u) {
        if (BASE_URL === '') {
            error_log('[TCRIC] Password reset not sent: set BASE_URL in the .env file first.');
        } else {
            $token = bin2hex(random_bytes(32));
            q('DELETE FROM password_resets WHERE user_id = ?', [(int) $u['id']]);
            q('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, NOW() + INTERVAL 1 HOUR)', [(int) $u['id'], hash('sha256', $token)]);
            $sent = send_mail($u['email'], 'Reset your password', "Hello {$u['name']},\n\nOpen this link within one hour to choose a new password:\n" . abs_url("tcadmin/reset.php?token=$token") . "\n\nIf you did not ask for this, you can ignore this email.\n");
            if (!$sent) {
                error_log('[TCRIC] The password-reset email could not be sent. Check MAIL_FROM in the .env file.');
            }
        }
    }
    flash('If that email belongs to an account, a reset link is on its way. It works for one hour.');
    redirect(url('tcadmin/login.php'));
}
door('Forgot password', '<p>Enter your email and we will send you a link to choose a new password.</p><form method="post">' . csrf_field() . door_input('email', 'Email', 'email', 'username') . '<button class="b">Send reset link</button></form><p><a href="' . e(url('tcadmin/login.php')) . '">Back to sign in</a></p>');
