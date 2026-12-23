<?php
/** The question about the visit cookie. main.js shows it until it is answered, and again from the link at the bottom of the page. */
$shown = draft('marks') !== []; // in the page editor it stands still at the bottom, so that its words can be changed
?>
<aside class="ask<?= $shown ? ' still' : '' ?>" id="cookies" aria-label="<?= e(t('cookie_link')) ?>"<?= $shown ? '' : ' hidden' ?><?= visit_choice() === '' ? ' data-open' : '' ?>>
  <p><?= e(t('cookie_text')) ?></p>
  <div><button type="button" class="btn" data-cookie="yes"><span><?= e(t('cookie_yes')) ?></span></button><button type="button" class="btn ghost" data-cookie="no"><span><?= e(t('cookie_no')) ?></span></button></div>
</aside>
