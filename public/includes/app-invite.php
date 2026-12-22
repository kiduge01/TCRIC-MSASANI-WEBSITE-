<?php /** Invitation to install the website as an app. The button installs straight away where the browser allows it, and opens the steps where it does not. */ ?>
<div class="appbox"><div>
  <?= section_head(t('app_label'), t('app_title')) ?><p class="lead"><?= e(t('app_intro')) ?></p>
  <p class="btns"><button class="btn" type="button" data-install-now hidden><?= icon('download') ?><span><?= e(t('app_install')) ?></span></button><?= btn(url('app') . '#steps', t('app_how'), 'howto') ?></p></div>
  <div class="phone" aria-hidden="true"><div class="screen"><b><?= e(setting('church_short')) ?></b><div class="apps"><?= str_repeat('<i></i>', 5) ?><span><img src="<?= e(url('site-icon-192.png')) ?>" alt="" width="64" height="64" loading="lazy"><?= e(setting('church_short')) ?></span><?= str_repeat('<i></i>', 3) ?></div></div></div>
</div>
