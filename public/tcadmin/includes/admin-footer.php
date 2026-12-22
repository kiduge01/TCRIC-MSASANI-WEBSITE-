</main></div>
<dialog id="ask"><form method="dialog"><p></p><div class="row"><button class="b" value="yes">Delete</button><button class="b ghost" value="no">Cancel</button></div></form></dialog>
<dialog id="picker" aria-label="Choose a picture"><div class="ph"><h2>Choose a picture</h2><input type="search" placeholder="Search by name" aria-label="Search pictures"><button type="button" class="b ghost" data-x>Close</button></div><div class="pg" aria-live="polite"></div></dialog>
<script src="<?= e(url('tcadmin/assets/vendor/quill.js')) ?>" defer></script>
<script src="<?= e(asset('tcadmin/assets/admin.js')) ?>" defer></script>
<?php if (!empty($wide)): ?><script src="<?= e(asset('tcadmin/assets/editor.js')) ?>" defer></script><?php endif ?>
</body></html>
