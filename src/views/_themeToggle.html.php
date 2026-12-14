<?php
/**
 * Light/dark theme button (theme-toggle.js shows it and keeps its label current).
 * Variables: $class (optional extra classes, e.g. "sidebar-button").
 */
$class ??= '';
?>
<button class="theme-toggle <?= e($class) ?>" type="button" data-theme-toggle
        data-label-dark="<?= e(t('theme.to_dark')) ?>" data-label-light="<?= e(t('theme.to_light')) ?>"
        aria-pressed="false" aria-label="<?= e(t('theme.to_dark')) ?>" hidden>
    <span class="icon icon--moon" aria-hidden="true"></span>
    <span class="icon icon--sun" aria-hidden="true"></span>
</button>
