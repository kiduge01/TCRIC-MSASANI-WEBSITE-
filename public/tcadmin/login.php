<?php
/** Sign in. */
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/door.php';
if (user()) {
    redirect(url('tcadmin/'));
}
const WAIT = 'Too many wrong attempts. Please wait 15 minutes and try again.';
$error = first_admin();
$email = mb_strtolower(post('email', 190));
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
    if (!csrf_ok()) {
        $error = 'The page was open for too long. Please try again.';
    } elseif (login_blocked($email)) {
        $error = WAIT;
    } else {
        $u = row('SELECT * FROM users WHERE email = ? AND is_active = 1', [$email]);
        // Unknown emails are checked against a throwaway hash, so both cases take the same time.
        $right = password_verify(typed('password'), $u['password_hash'] ?? password_hash('x', PASSWORD_DEFAULT));
        if ($u && $right) {
            if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
                $u['password_hash'] = password_hash(typed('password'), PASSWORD_DEFAULT);
                update('users', ['password_hash' => $u['password_hash']], (int) $u['id']);
            }
            sign_in($u);
            q('DELETE FROM login_attempts WHERE email = ? OR created_at < NOW() - INTERVAL 1 DAY', [$email]);
            q('UPDATE users SET last_login_at = NOW() WHERE id = ?', [(int) $u['id']]);
            insert('activity_log', ['user_id' => (int) $u['id'], 'user_name' => $u['name'], 'action' => 'signed in']);
            redirect(url($u['must_change_password'] ? 'tcadmin/password.php' : 'tcadmin/'));
        }
        q('INSERT INTO login_attempts (email, ip_hash, created_at) VALUES (?, ?, NOW())', [$email, ip_hash()]);
        $error = login_blocked($email) ? WAIT : 'The email or password is not correct.';
    }
}
door('Sign in', '<form method="post">' . csrf_field() . door_input('email', 'Email', 'email', 'username', $email) . door_input('password', 'Password', 'password', 'current-password')
    . '<button class="b">Sign in</button></form><p><a href="' . e(url('tcadmin/forgot.php')) . '">Forgot your password?</a></p>', $error);
