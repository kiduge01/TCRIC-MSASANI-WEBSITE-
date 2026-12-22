<?php
/** Shown by the installed app when the phone has no internet. Kept on the phone by sw.js, so it carries everything it needs. */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex');
$dark = preg_match('/^#[0-9a-f]{6}$/i', setting('color_dark')) ? setting('color_dark') : '#050304';
$main = preg_match('/^#[0-9a-f]{6}$/i', setting('color_primary')) ? setting('color_primary') : '#c0142f';
$times = static function (): string {
    $o = '';
    foreach (timetable() as $s) {
        $o .= $s['start_time'] ? '<li><b>' . e(day_name((int) $s['day_of_week'])) . '</b> ' . e(l($s, 'name') . ', ' . service_time($s)) . '</li>' : '';
    }
    return $o ? "<ul>$o</ul>" : '';
};
?>
<!DOCTYPE html>
<html lang="sw"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e(setting('church_short')) ?></title>
<style>body{margin:0;min-height:100vh;display:grid;place-items:center;font:17px/1.6 system-ui,sans-serif;color:#fff;background:<?= $dark ?>}main{width:min(560px,100% - 48px);padding:40px 0}h1{font-size:1.7rem;line-height:1.2;margin:0 0 8px}p{margin:0 0 16px;color:#d9cfd0}section+section{margin-top:28px;padding-top:28px;border-top:1px solid #3a2f31}ul{padding:0;list-style:none}li{padding:3px 0}a,button{display:inline-block;padding:13px 24px;border:0;border-radius:99px;background:<?= $main ?>;color:#fff;font:600 1rem system-ui,sans-serif;text-decoration:none;margin:0 8px 10px 0}</style></head>
<body><main>
<?php foreach (['sw' => ['Hakuna intaneti', 'Washa data au Wi-Fi, kisha jaribu tena.', 'Jaribu tena'], 'en' => ['You are offline', 'Turn on mobile data or Wi-Fi, then try again.', 'Try again']] as $l => [$title, $text, $again]): ?>
<section lang="<?= $l ?>"><h1><?= $title ?></h1><p><?= $text ?></p><?= in_lang($l, $times) ?><button onclick="location.reload()"><?= $again ?></button><a href="<?= e(phone_href()) ?>"><?= e(setting('phone')) ?></a></section>
<?php endforeach ?>
</main></body></html>
