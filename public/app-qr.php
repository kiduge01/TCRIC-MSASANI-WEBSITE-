<?php
/** app-qr.svg: a QR code with the address of the "Install app" page. Made here, so no other service learns about it. */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/qr.php';
header('Content-Type: image/svg+xml');
header('Cache-Control: public, max-age=3600');
echo qr_svg(abs_url('app'));
