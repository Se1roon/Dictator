<?php
/**
 * Reset link unknown, used or expired, inside layouts/auth. Variables: $minutes (how long links work).
 */
?>
<p class="auth-card__eyebrow"><?= e(t('auth.forgot.eyebrow')) ?></p>
<h1 class="auth-card__title"><?= e(t('auth.reset_invalid.title')) ?></h1>
<p class="auth-card__subtitle"><?= e(t('auth.reset_invalid.text', ['minutes' => (int) $minutes])) ?></p>

<a class="button" href="/forgot-password">
    <span class="icon icon--send" aria-hidden="true"></span>
    <?= e(t('auth.reset_invalid.button')) ?>
</a>
