<?php /** The "Install app" popup: steps for each device and a way to share. Opened by every link with data-app-open. */ ?>
<dialog class="appdlg" data-app-box aria-labelledby="appdlg-title">
  <header><img src="<?= e(url('site-icon-192.png')) ?>" alt="" width="60" height="60" loading="lazy"><div><p><?= e(setting('church_short')) ?></p><h2 id="appdlg-title"><?= e(t('app_install')) ?></h2></div>
    <button type="button" class="round" data-app-close aria-label="<?= e(t('close')) ?>"><?= icon('close') ?></button></header>
  <div class="appdlg-in">
    <p><?= e(t('app_popup')) ?></p>
    <div class="tabs" role="tablist" aria-label="<?= e(t('app_steps_title')) ?>"><?php foreach (APP_DEVICES as $d): ?><button type="button" role="tab" id="apptab-<?= $d ?>" aria-controls="appsteps-<?= $d ?>" data-tab="<?= $d ?>"><?= e(t("app_$d")) ?></button><?php endforeach ?></div>
    <?php foreach (APP_DEVICES as $d): ?><div role="tabpanel" id="appsteps-<?= $d ?>" aria-labelledby="apptab-<?= $d ?>"><?= app_steps($d) ?></div><?php endforeach ?>
    <?= app_share() ?>
  </div>
</dialog>
