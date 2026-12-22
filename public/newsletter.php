<?php
/** Newsletter sign-up (footer form) and unsubscribe links. */
declare(strict_types=1);
require __DIR__ . '/includes/page.php';
require __DIR__ . '/includes/visitor-form.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $back = post('back', 500);
    if (!preg_match('~^/(?![/\\\\])[^\r\n]*$~', $back)) { $back = url(''); }
    if (post('website') === '') {
        $error = visitor_form_error('newsletter', ['email']);
        if ($error === '') {
            q('INSERT INTO subscribers (email, lang, token) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE is_active = 1, lang = VALUES(lang)', [mb_strtolower(post('email', 190)), lang(), bin2hex(random_bytes(16))]);
        }
        $_SESSION['nl_flash'] = $error === '' ? ['ok', t('news_letter_ok')] : ['bad', $error];
    }
    redirect($back . '#newsletter');
}
if (get('unsubscribe') !== '') {
    q('UPDATE subscribers SET is_active = 0 WHERE token = ?', [get('unsubscribe')]);
    $_SESSION['nl_flash'] = ['ok', t('news_letter_off')];
}
redirect(url('') . '#newsletter');
