<?php
/** The church's bank account, and how to send the receipt. Bank, number and name come from Admin > Site settings > Giving. */
$number = preg_replace('/[^0-9A-Za-z]/', '', settings_all()['bank_account'] ?? '');
$groups = '<span>' . implode('</span><span>', array_map('e', str_split($number, 4))) . '</span>'; // easier to read; copying still gives the plain number
$receipt = t('give_receipt_msg', ['bank' => settings_all()['bank_name'] ?? '']);
?>
<section<?= part_tag('bank') ?> class="sec dark" id="bank"><div class="wrap givehere">
  <div class="bankcard">
    <h2><?= e(t('give_here')) ?></h2>
    <div class="bank"><?php if (setting('bank_logo') !== ''): ?><?= img(setting('bank_logo'), '', '96px') ?><?php endif ?><b><?= e(setting('bank_name')) ?></b></div>
    <dl><div><dt><?= e(t('give_account')) ?></dt><dd class="accno"><?= draft('marks') ? e(setting('bank_account')) : $groups ?></dd></div>
      <div><dt><?= e(t('give_holder')) ?></dt><dd><?= e(setting('bank_holder')) ?></dd></div></dl>
    <button type="button" class="btn" data-copy="<?= e($number) ?>" data-done="<?= e(t('give_copied')) ?>"><span><?= e(t('give_copy')) ?></span></button>
  </div>
  <div class="afterwards">
    <ol><li><?= e(t('give_step1')) ?></li><li><?= e(t('give_step2')) ?></li><li><?= e(t('give_step3')) ?></li></ol>
    <a class="sendit" href="<?= e(whatsapp_url($receipt)) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?><span><b><?= e(t('give_send_wa')) ?></b><?= e(setting('phone')) ?></span></a>
    <?php if (setting('email') !== ''): ?><a class="sendit" href="mailto:<?= e((settings_all()['email'] ?? '') . '?subject=' . rawurlencode(t('give_receipt_subject')) . '&body=' . rawurlencode($receipt)) ?>"><?= icon('mail') ?><span><b><?= e(t('give_send_mail')) ?></b><?= e(setting('email')) ?></span></a><?php endif ?>
  </div>
</div></section>
