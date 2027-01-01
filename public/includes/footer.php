<?php /** Bottom of every public page. */ declare(strict_types=1); in_page(false); $fl = $_SESSION['nl_flash'] ?? null; unset($_SESSION['nl_flash']);
require_once ROOT . '/includes/visits.php';
$count = visits_on() && http_response_code() < 400 && (!draft('marks') || page_name() === 'common'); ?>
</main>
<footer class="foot dark">
  <div class="wrap">
    <?php if (part('newsletter', 'common')): ?><div class="fnews" id="newsletter"<?= part_tag('newsletter', 'common') ?>>
      <div><h2><?= e(t('news_letter_title')) ?></h2><p><?= e(t('news_letter_text')) ?></p></div>
      <div>
        <form action="<?= e(url('newsletter')) ?>" method="post" class="pillform">
          <?= csrf_field() . honeypot() ?>
          <input type="hidden" name="back" value="<?= e(strtok($_SERVER['REQUEST_URI'] ?? '', '#')) ?>">
          <label class="sr" for="nl-email"><?= e(t('news_letter_hint')) ?></label>
          <input id="nl-email" type="email" name="email" required maxlength="190" autocomplete="email" placeholder="<?= e(t('news_letter_hint')) ?>">
          <button type="submit"><span><?= e(t('news_letter_button')) ?></span><?= icon('send') ?></button>
        </form>
        <?php if ($fl): ?><p class="notice <?= $fl[0] === 'ok' ? 'ok' : 'bad' ?>" role="status"><?= e($fl[1]) ?></p><?php endif ?>
      </div>
    </div><?php endif ?>
    <div class="fcols">
      <div class="fbrand">
        <a href="<?= e(url('')) ?>" class="flogo"><img src="<?= e(logo_url()) ?>" alt="<?= e(setting('church_short')) ?>" loading="lazy"><span><?= e(setting('church_name')) ?></span></a>
        <p><?= e(setting_l('footer_text')) ?></p>
        <?= social_links() ?>
        <p class="handle">@<?= e(setting('social_handle')) ?></p>
      </div>
      <div><h3><?= e(t('footer_links')) ?></h3><ul class="dots">
        <?php foreach (['about' => 'nav_about_us', 'pastor' => 'nav_pastor', 'ministries' => 'nav_ministries', 'sermons' => 'nav_sermons', 'news' => 'nav_news', 'articles' => 'nav_articles'] as $h => $k): if (!part("nav-$h", 'common')) { continue; } ?><li<?= part_tag("nav-$h", 'common') ?>><a href="<?= e(url($h)) ?>"><?= e(t($k)) ?></a></li><?php endforeach ?></ul></div>
      <div><h3><?= e(t('footer_connect')) ?></h3><ul class="dots">
        <?php foreach (['events' => 'nav_events', 'prayer' => 'nav_prayer', 'appointment' => 'nav_appointment', 'testimonies' => 'nav_testimonies', 'give' => 'nav_give', 'books' => 'nav_books', ...(has_albums() ? ['gallery' => 'nav_gallery'] : []), 'contact' => 'nav_contact', 'app' => 'nav_app'] as $h => $k): if (!part("nav-$h", 'common')) { continue; } ?><li<?= part_tag("nav-$h", 'common') ?>><a href="<?= e(url($h)) ?>"><?= e(t($k)) ?></a></li><?php endforeach ?></ul></div>
      <div><h3><?= e(t('footer_times')) ?></h3><ul class="ftimes">
        <?php foreach (services_week() as $d => [$day, $list]): foreach ($list as $s): if ($s['start_time'] && !$s['off']): ?><li><b><?= e(day_name($d) . ($s['special'] ? ' ' . format_date($day, false) : '')) ?></b> <?= e(service_time($s)) ?></li><?php endif; endforeach; endforeach ?>
        <li><a href="<?= e(url('services')) ?>"><?= e(t('timetable_full')) ?></a></li></ul>
        <h3><?= e(t('footer_location')) ?></h3><p><?= e(setting_l('address')) ?></p>
        <p><a href="<?= e(phone_href()) ?>"><?= e(setting('phone')) ?></a><?php if (setting('email')): ?><br><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a><?php endif ?></p></div>
    </div>
    <p class="copy">© <?= date('Y') ?> <?= e(setting('church_name') . ' (' . site_name() . ')') ?>. <?= e(t('rights')) ?><?php if ($count): ?> <button type="button" data-cookies><?= e(t('cookie_link')) ?></button><?php endif ?></p>
  </div>
</footer>
<a class="wafab" href="<?= e(whatsapp_url(t('contact_wa_msg'))) ?>" target="_blank" rel="noopener" aria-label="<?= e(t('whatsapp_us')) ?>"><?= icon('whatsapp') ?></a>
<?php if ($count) { require ROOT . '/includes/cookie-notice.php'; } ?>
<?php require ROOT . '/includes/app-popup.php' ?>
<script src="<?= e(asset('assets/js/main.js')) ?>" data-sw="<?= e(url('sw.js')) ?>"<?php if ($count && !draft('marks')): ?> data-count="<?= e(url('visit.php')) ?>" data-page="<?= e($path) ?>"<?php endif ?> defer></script>
</body>
</html>
