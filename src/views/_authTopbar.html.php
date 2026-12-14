<?php
/**
 * Top bar of the pages outside the app: theme and language switches on the left, an optional link on the right.
 * Variables: $link (null, or question, label, href: "Remembered it?" / "Sign in" / "/login").
 */
?>
<header class="auth__topbar">
    <div class="auth__topbar-controls">
        <?= View::render('_themeToggle') ?>
        <?= View::render('_languageSwitch') ?>
    </div>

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
