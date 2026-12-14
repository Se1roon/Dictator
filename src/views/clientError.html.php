<?php
/**
 * Error page for a bad request (403, 404, 405), inside layouts/auth.
 * Variables: $code, $heading, $message (already translated).
 */
?>
<p class="auth-card__eyebrow"><?= e(t('errors.code', ['code' => (int) $code])) ?></p>
<h1 class="auth-card__title"><?= e($heading) ?></h1>
<p class="auth-card__subtitle"><?= e($message) ?></p>

<a class="button" href="/">
    <span class="icon icon--arrow-right" aria-hidden="true"></span>
    <?= e(t('errors.back')) ?>
</a>
