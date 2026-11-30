<?php
/**
 * Top bar of the signed-out pages: theme switch on the left, a link on the right.
 * Variables: $question ("Remembered it?"), $linkLabel ("Sign in"), $linkHref ("/login").
 */
?>
<header class="auth__topbar">
    <button class="theme-toggle" type="button" data-theme-toggle
            aria-pressed="false" aria-label="Switch to dark theme" hidden>
        <span class="icon icon--moon" aria-hidden="true"></span>
        <span class="icon icon--sun" aria-hidden="true"></span>
    </button>

    <p class="auth__topbar-cta">
        <span><?= e($question) ?></span>
        <a class="auth__topbar-link" href="<?= e($linkHref) ?>">
            <?= e($linkLabel) ?>
            <span class="icon icon--arrow-up-right" aria-hidden="true"></span>
        </a>
    </p>
</header>
