<?php
/**
 * Sign-in form, inside layouts/auth. Variables: $errors (form), $old (email, remember), $success (?string).
 */
?>
<p class="auth-card__eyebrow"><?= e(t('auth.login.eyebrow')) ?></p>
<h1 class="auth-card__title"><?= e(t('auth.login.title')) ?></h1>
<p class="auth-card__subtitle"><?= e(t('auth.login.subtitle')) ?></p>

<?php if (!empty($success)): ?>
    <p class="alert alert--success" role="status"><?= e($success) ?></p>
<?php endif; ?>

<?php if (isset($errors['form'])): ?>
    <p class="alert alert--error" id="login-error" role="alert"><?= e($errors['form']) ?></p>
<?php endif; ?>

<form class="form" action="/login" method="post" data-validate>
    <?= Csrf::field() ?>

    <div class="form__field">
        <label class="form__label" for="email"><?= e(t('auth.field.email')) ?></label>
        <input class="form__input" type="email" id="email" name="email"
               value="<?= e($old['email'] ?? '') ?>"
               placeholder="<?= e(t('auth.field.email_placeholder')) ?>" autocomplete="email" required
               <?= errorMessages(['required' => t('auth.login.missing'), 'invalid' => t('auth.register.email_invalid')]) ?>
               <?php if (isset($errors['form'])): ?>aria-invalid="true" aria-describedby="login-error"<?php endif; ?>>
    </div>

    <div class="form__field">
        <label class="form__label" for="password"><?= e(t('auth.field.password')) ?></label>
        <div class="form__password">
            <input class="form__input" type="password" id="password" name="password"
                   placeholder="<?= e(t('auth.field.password_placeholder')) ?>" autocomplete="current-password" required
                   <?= errorMessages(['required' => t('auth.login.missing')]) ?>
                   <?php if (isset($errors['form'])): ?>aria-invalid="true" aria-describedby="login-error"<?php endif; ?>>
            <?= View::render('_passwordToggle', ['for' => 'password']) ?>
        </div>
    </div>

    <div class="form__row">
        <label class="form__check">
            <input class="form__checkbox" type="checkbox" name="remember" value="1"
                   <?= !empty($old['remember']) ? 'checked' : '' ?>>
            <?= e(t('auth.login.remember')) ?>
        </label>
        <a class="form__link-strong" href="/forgot-password"><?= e(t('auth.login.forgot')) ?></a>
    </div>

    <button class="button" type="submit">
        <span class="icon icon--arrow-right" aria-hidden="true"></span>
        <?= e(t('auth.login.submit')) ?>
    </button>
</form>
