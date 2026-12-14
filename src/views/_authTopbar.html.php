<?php
/**
 * Top bar of the pages outside the app: theme switch on the left, an optional link on the right.
 * Variables: $link (null, or question, label, href: "Remembered it?" / "Sign in" / "/login").
 */
?>
<header class="auth__topbar">
    <button class="theme-toggle" type="button" data-theme-toggle
            aria-pressed="false" aria-label="Switch to dark theme" hidden>
        <span class="icon icon--moon" aria-hidden="true"></span>
        <span class="icon icon--sun" aria-hidden="true"></span>
    </button>

    <?php if ($link !== null): ?>
        <p class="auth__topbar-cta">
            <span><?= e($link['question']) ?></span>
            <a class="auth__topbar-link" href="<?= e($link['href']) ?>">
                <?= e($link['label']) ?>
                <span class="icon icon--arrow-up-right" aria-hidden="true"></span>
            </a>
        </p>
    <?php endif; ?>
</header>
