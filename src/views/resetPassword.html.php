<?php
/**
 * Choose a new password, inside layouts/auth. Variables: $token, $errors (form / password).
 */
?>
<p class="auth-card__eyebrow"><?= e(t('auth.forgot.eyebrow')) ?></p>
<h1 class="auth-card__title"><?= e(t('auth.reset.title')) ?></h1>
<p class="auth-card__subtitle"><?= e(t('auth.reset.subtitle')) ?></p>

<?php if (isset($errors['form'])): ?>
    <p class="alert alert--error" role="alert"><?= e($errors['form']) ?></p>
<?php endif; ?>

<form class="form" action="/reset-password" method="post" data-validate>
    <?= Csrf::field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">

    <div class="form__field">
        <label class="form__label" for="password"><?= e(t('auth.field.new_password')) ?></label>
        <div class="form__password">
            <input class="form__input" type="password" id="password" name="password"
                   placeholder="<?= e(t('auth.field.new_password_placeholder')) ?>" autocomplete="new-password"
                   <?= Password::fieldAttributes() ?> required autofocus
                   <?php if (isset($errors['password'])): ?>
                       aria-invalid="true" aria-describedby="password-error password-hint"
                   <?php else: ?>
                       aria-describedby="password-hint"
                   <?php endif; ?>>
            <?= View::render('_passwordToggle', ['for' => 'password']) ?>
        </div>
        <?php if (isset($errors['password'])): ?>
            <p class="form__error" id="password-error"><?= e($errors['password']) ?></p>
        <?php endif; ?>
        <p class="form__hint" id="password-hint"><?= e(t('auth.field.password_hint')) ?></p>
    </div>

    <button class="button" type="submit">
        <span class="icon icon--arrow-right" aria-hidden="true"></span>
        <?= e(t('auth.reset.submit')) ?>
    </button>
</form>
