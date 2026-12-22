<?php
/** Checks every public form shares. Returns an error message, or '' when it is fine to save. */
declare(strict_types=1);
function visitor_form_error(string $action, array $required): string
{
    if (!csrf_ok()) { return t('err_session'); }
    foreach ($required as $f) { if (post($f, 5000) === '') { return t('err_fields'); } }
    if (post('email') !== '' && !filter_var(post('email'), FILTER_VALIDATE_EMAIL)) { return t('err_email'); }
    if (post('phone') !== '' && !valid_phone(post('phone'))) { return t('err_phone'); }
    return too_many($action, 5, 60) ? t('err_many') : '';
}
