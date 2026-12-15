<?php
/**
 * PL / EN switch. Posts to /language and comes back to the current page.
 *
 * The buttons show "EN" / "PL"; screen readers hear "EN English" / "PL Polski": the visible text
 * stays the start of the name, so voice control ("click EN") works too.
 */
$currentLocale = Translator::current()->locale();
?>
<form class="language-switch__form" action="/language" method="post">
    <?= Csrf::field() ?>
    <input type="hidden" name="return_to" value="<?= e($_SERVER['REQUEST_URI'] ?? '/') ?>">
    <div class="language-switch" role="group" aria-label="<?= e(t('language.label')) ?>">
        <?php foreach (Translator::LOCALES as $code => $name): ?>
            <button class="language-switch__option" type="submit" name="locale" value="<?= e($code) ?>" lang="<?= e($code) ?>"
                    aria-pressed="<?= $code === $currentLocale ? 'true' : 'false' ?>"><?= e(strtoupper($code)) ?><span class="visually-hidden"> <?= e($name) ?></span></button>
        <?php endforeach; ?>
    </div>
</form>
