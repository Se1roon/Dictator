<?php
/**
 * PL / EN switch. Posts to /language and comes back to the current page.
 */
$currentLocale = Translator::current()->locale();
?>
<form class="language-switch" action="/language" method="post" role="group" aria-label="<?= e(t('language.label')) ?>">
    <?= Csrf::field() ?>
    <input type="hidden" name="return_to" value="<?= e($_SERVER['REQUEST_URI'] ?? '/') ?>">
    <?php foreach (Translator::LOCALES as $code => $name): ?>
        <button class="language-switch__option" type="submit" name="locale" value="<?= e($code) ?>"
                lang="<?= e($code) ?>" aria-label="<?= e($name) ?>"
                aria-pressed="<?= $code === $currentLocale ? 'true' : 'false' ?>"><?= e(strtoupper($code)) ?></button>
    <?php endforeach; ?>
</form>
