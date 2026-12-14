<?php
/**
 * Eye button that shows/hides a password field (password-toggle.js).
 * Variables: $for (id of the password input).
 */
?>
<button class="form__toggle" type="button" data-password-toggle
        data-label-show="<?= e(t('password.show')) ?>" data-label-hide="<?= e(t('password.hide')) ?>"
        aria-controls="<?= e($for) ?>" aria-pressed="false" aria-label="<?= e(t('password.show')) ?>">
    <span class="icon icon--eye-off" aria-hidden="true"></span>
    <span class="icon icon--eye" aria-hidden="true"></span>
</button>
