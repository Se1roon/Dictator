<?php
/**
 * Reset link unknown, used or expired, inside layouts/auth. Variables: $minutes (how long links work).
 */
?>
<p class="auth-card__eyebrow">Password reset</p>
<h1 class="auth-card__title">This link doesn't work anymore.</h1>
<p class="auth-card__subtitle">
    Reset links work once and expire after <?= (int) $minutes ?> minutes. Requesting a new link also
    cancels the previous one.
</p>

<a class="button" href="/forgot-password">
    <span class="icon icon--send" aria-hidden="true"></span>
    Request a new link
</a>
