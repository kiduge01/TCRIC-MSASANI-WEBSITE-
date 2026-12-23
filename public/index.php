<?php
/** Home page. Sections can be hidden in Admin > Homepage. */
declare(strict_types=1);
require __DIR__ . '/includes/page.php';

$slides = with_draft('hero_slides', rows('SELECT * FROM hero_slides WHERE is_active = 1 ORDER BY sort_order, id'));
$show = static fn(string $k): bool => setting("home_show_$k") === '1';
$next = upcoming_services();
$sermon = row("SELECT * FROM sermons WHERE status = 'published' ORDER BY is_featured DESC, sermon_date DESC LIMIT 1");
$news = rows("SELECT * FROM news WHERE status = 'published' AND published_at <= NOW() ORDER BY is_featured DESC, published_at DESC LIMIT 3");
$events = rows("SELECT * FROM events WHERE status = 'published' AND COALESCE(ends_at, starts_at) >= NOW() ORDER BY starts_at LIMIT 3");
$books = rows('SELECT * FROM books WHERE is_active = 1 ORDER BY is_featured DESC, sort_order, id LIMIT 3');
$stories = rows("SELECT * FROM testimonies WHERE status = 'approved' ORDER BY created_at DESC LIMIT 9");
$ministries = with_draft('ministries', rows('SELECT * FROM ministries WHERE is_active = 1 ORDER BY sort_order LIMIT 3'));
$verse = scripture_today();
$meta = ['body_class' => 'home', 'image' => ''];
require __DIR__ . '/includes/header.php';
in_page(true);
tone('dark');
?>
<section<?= part_tag('hero') ?> class="hero dark" data-hero aria-roledescription="carousel" aria-label="<?= e(setting('church_name')) ?>">
  <div class="hero-bg" data-depth="-14">
    <?php foreach ($slides as $i => $s): ?><div class="hbg<?= $i ? '' : ' on' ?>"><?= $i ? str_replace(' src=', ' data-src=', str_replace(' srcset=', ' data-srcset=', img($s['image'], '', '100vw'))) : img($s['image'], '', '100vw', '', true) ?></div><?php endforeach ?>
  </div>
  <canvas class="rays" aria-hidden="true"></canvas>
  <div class="wrap hero-in">
    <div class="hero-logo" data-depth="26"><img src="<?= e(logo_url()) ?>" alt="" width="382" height="200"></div>
    <h1 data-depth="14"><?= e(setting('church_name')) ?></h1>
    <div class="hslides" aria-live="off">
      <?php foreach ($slides as $i => $s): ?>
      <div class="hslide<?= $i ? '' : ' on' ?>" role="group" aria-roledescription="slide" aria-label="<?= $i + 1 ?> / <?= count($slides) ?>"<?= $i ? ' aria-hidden="true" inert' : '' ?>>
        <p class="htitle"><?= e(l($s, 'title')) ?></p>
        <p class="hsub"><?= e(l($s, 'subtitle')) ?></p>
        <?php if (l($s, 'button_text') !== '' && ($href = safe_link($s['button_link'])) !== ''): ?><?= btn($href, l($s, 'button_text')) ?><?php endif ?>
      </div>
      <?php endforeach ?>
    </div>
    <?php if (count($slides) > 1): ?><div class="hnav"><button type="button" data-prev aria-label="<?= e(t('previous')) ?>"><?= icon('left') ?></button><?php foreach ($slides as $i => $s): ?><button type="button" class="dot<?= $i ? '' : ' on' ?>" data-go="<?= $i ?>" aria-label="<?= $i + 1 ?>"></button><?php endforeach ?><button type="button" data-next aria-label="<?= e(t('next')) ?>"><?= icon('right') ?></button></div><?php endif ?>
  </div>
</section>

<?php if ($show('countdown')): ?>
<section<?= part_tag('countdown') ?> class="count" aria-label="<?= e(t('next_service')) ?>">
  <div class="wrap">
  <?php if ($next): $n = $next[0]; $live = $n['start'] <= new DateTimeImmutable(); ?>
    <div class="cd glass" data-countdown='<?= e(json_encode(array_map(static fn($x) => ['s' => $x['start']->getTimestamp(), 'e' => $x['end']->getTimestamp(), 'n' => l($x['service'], 'name'), 'w' => $x['when']], $next), JSON_UNESCAPED_UNICODE)) ?>' data-now="<?= time() ?>">
      <div class="cd-what"><p class="cd-label" data-label data-next="<?= e(t('next_service')) ?>" data-live="<?= e(t('live_now')) ?>"><?= e(t($live ? 'live_now' : 'next_service')) ?></p><h2 data-name><?= e(l($n['service'], 'name')) ?></h2><p data-when><?= e($n['when']) ?></p></div>
      <?php $left = max(0, $n['start']->getTimestamp() - time()); ?>
      <div class="cd-nums" role="timer"><?php foreach (['days' => intdiv($left, 86400), 'hours' => intdiv($left, 3600) % 24, 'minutes' => intdiv($left, 60) % 60, 'seconds' => $left % 60] as $u => $v): ?><div><b data-u="<?= $u ?>"><?= sprintf('%02d', $v) ?></b><span><?= e(t($u)) ?></span></div><?php endforeach ?></div>
      <?= btn(safe_link(setting('social_youtube')) ?: url('sermons'), t('live_title'), 'cd-btn') ?>
    </div>
  <?php else: ?><p class="cd glass"><?= e(t('no_service_time')) ?> <a href="<?= e(phone_href()) ?>"><?= e(setting('phone')) ?></a></p><?php endif ?>
  </div>
</section>
<?php endif ?>

<?php if ($show('welcome')): ?>
<section<?= part_tag('welcome') ?> class="sec <?= tone() ?>"><div class="wrap split">
  <div class="portrait arch tilt"><?= pastor_photo('(max-width:900px) 90vw, 520px') ?></div>
  <div>
    <?= section_head(t('welcome_label'), t('welcome_title')) ?>
    <p class="lead"><?= e(strtok(setting_l('pastor_welcome'), "\n")) ?></p>
    <div class="sign"><?= btn(url('pastor'), t('about_pastor_link')) ?><div class="who"><div><b><?= e(setting('pastor_name')) ?></b><span><?= e(setting_l('pastor_title')) ?></span></div></div></div>
  </div>
</div></section>
<?php endif ?>

<?php if ($show('timetable')): ?>
<section<?= part_tag('timetable') ?> class="sec <?= tone() ?>"><div class="wrap">
  <?= section_head(t('timetable_label'), t('timetable_title'), t('timetable_intro'), btn(url('services'), t('timetable_full'))) ?>
  <?php $after = 7; $ahead = 21; require __DIR__ . '/includes/special-dates.php'; require __DIR__ . '/includes/timetable.php' ?>
</div></section>
<?php endif ?>

<?php if ($show('sermon') && $sermon): ?>
<section<?= part_tag('sermon') ?> class="sec <?= tone() ?>"><div class="wrap">
  <?= section_head(t('sermon_label'), t('sermon_title'), '', btn(url('sermons'), t('sermon_all'))) ?>
  <div class="feature"><?= video($sermon) ?><div class="fbody"><p class="meta"><?= e(format_date($sermon['sermon_date'])) ?></p><h3><a href="<?= e(url('sermons/' . $sermon['slug'])) ?>"><?= e(l($sermon, 'title')) ?></a></h3><p><?= e(excerpt(l($sermon, 'description'), 220)) ?></p><a class="tlink" href="<?= e(safe_link(setting('social_youtube'))) ?>" target="_blank" rel="noopener"><?= icon('youtube') . e(t('sermon_channel')) ?></a></div></div>
</div></section>
<?php endif ?>

<?php if ($show('scripture') && $verse): tone('dark'); ?>
<section<?= part_tag('scripture') ?> class="verse dark"><div class="vbg"><?= img(setting('home_scripture_image'), '', '100vw') ?></div><div class="wrap">
  <p class="pill"><?= e(t('scripture_label')) ?></p>
  <blockquote><p><?= e(l($verse, 'text')) ?></p><cite><?= e(l($verse, 'reference')) ?></cite></blockquote>
</div></section>
<?php endif ?>

<?php if ($show('ministries') && $ministries): ?>
<section<?= part_tag('ministries') ?> class="sec <?= tone() ?>"><div class="wrap">
  <?= section_head(t('ministries_label'), t('ministries_title'), t('ministries_intro'), btn(url('ministries'), t('view_all'))) ?>
  <div class="arches"><?php foreach ($ministries as $i => $m): ?>
    <a class="apair<?= $i % 2 ? ' flip' : '' ?>" href="<?= e(url('ministries/' . $m['slug'])) ?>"><span class="atext"><?= icon(['heart', 'users', 'shield'][$i] ?? 'heart') ?><b><?= e(l($m, 'name')) ?></b><span><?= e(l($m, 'summary')) ?></span></span><span class="apic"><?= img($m['image'], '', '(max-width:700px) 90vw, 400px') ?></span></a>
  <?php endforeach ?></div>
</div></section>
<?php endif ?>

<?php if ($show('events') && $events): ?>
<section<?= part_tag('events') ?> class="sec <?= tone() ?>"><div class="wrap">
  <?= section_head(t('events_label'), t('events_title'), '', btn(url('events'), t('view_all'))) ?>
  <div class="grid3"><?php foreach ($events as $x) { echo event_card($x); } ?></div>
</div></section>
<?php endif ?>

<?php if ($show('news') && $news): ?>
<section<?= part_tag('news') ?> class="sec <?= tone() ?>"><div class="wrap">
  <?= section_head(t('news_label'), t('news_title'), '', '', true) ?>
  <div class="grid3"><?php foreach ($news as $p) { echo post_card($p, 'news'); } ?></div>
  <p class="after"><?= btn(url('news'), t('view_all')) ?></p>
</div></section>
<?php endif ?>

<?php if ($show('books') && $books): ?>
<section<?= part_tag('books') ?> class="sec <?= tone() ?>"><div class="wrap">
  <?= section_head(t('books_label'), t('books_title'), '', btn(url('books'), t('view_all'))) ?>
  <div class="grid3"><?php foreach ($books as $b) { echo book_card($b); } ?></div>
</div></section>
<?php endif ?>

<?php if ($show('testimonies') && $stories): ?>
<section<?= part_tag('testimonies') ?> class="sec <?= tone() ?>"><div class="wrap">
  <?= section_head(t('testimony_label'), t('testimony_title'), '', '', true) ?>
  <div class="slider" data-slider><div class="track" tabindex="0"><?php foreach ($stories as $s): ?><figure class="tcard glass"><blockquote><?= e(excerpt($s['body'], 260)) ?></blockquote><figcaption><b><?= e($s['name']) ?></b><span><?= e($s['location']) ?></span></figcaption></figure><?php endforeach ?></div></div>
  <p class="after"><?= btn(url('testimonies'), t('view_all')) ?></p>
</div></section>
<?php endif ?>

<?php if ($show('prayer')): tone('dark'); ?>
<section<?= part_tag('prayer') ?> class="cta dark"><div class="vbg"><?= img(setting('home_prayer_image'), '', '100vw') ?></div><div class="wrap">
  <?= section_head(t('prayer_label'), t('prayer_title')) ?>
  <p class="lead"><?= e(t('prayer_intro')) ?></p>
  <p class="btns"><?= btn(url('prayer'), t('prayer_send')) . btn(url('appointment'), t('appt_ask'), 'ghost') ?><a class="btn ghost" href="<?= e(phone_href()) ?>"><?= icon('phone') ?><span><?= e(setting('phone')) ?></span></a></p>
  <?= online_prayer() ?>
</div></section>
<?php endif ?>

<?php if ($show('app')): ?>
<section<?= part_tag('app') ?> class="sec <?= tone() ?>" data-install><div class="wrap"><?php require __DIR__ . '/includes/app-invite.php' ?></div></section>
<?php endif ?>

<?php if ($show('social')): ?>
<section<?= part_tag('social') ?> class="sec tight <?= tone() ?>"><div class="wrap">
  <?= section_head(t('social_label'), t('social_title')) ?>
  <?= social_links('socialcards') ?>
</div></section>
<?php endif ?>

<?php if ($show('contact')): ?>
<section<?= part_tag('contact') ?> class="sec <?= tone() ?>"><div class="wrap">
  <?= section_head(t('contact_label'), t('contact_title'), t('contact_intro'), btn(url('contact'), t('f_send'))) ?>
  <?php require __DIR__ . '/includes/contact-cards.php' ?>
</div></section>
<?php endif ?>
<?php require __DIR__ . '/includes/footer.php';
