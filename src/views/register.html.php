<?php
/**
 * Registration form, inside layouts/auth. Variables: $errors (form / name / email / password / terms), $old.
 */

## ? The sentence is translated as a whole; the two links are put into its {terms} and {privacy} slots
$termsSentence = strtr(e(t('auth.register.terms')), [
    '{terms}' => '<a href="/terms">' . e(t('auth.register.terms_link')) . '</a>',
    '{privacy}' => '<a href="/privacy">' . e(t('auth.register.privacy_link')) . '</a>',
]);
?>
<p class="auth-card__eyebrow"><?= e(t('auth.register.eyebrow')) ?></p>
<h1 class="auth-card__title"><?= e(t('auth.register.title')) ?></h1>
<p class="auth-card__subtitle"><?= e(t('auth.register.subtitle')) ?></p>

<?php if (isset($errors['form'])): ?>
    <p class="alert alert--error" role="alert"><?= e($errors['form']) ?></p>
<?php endif; ?>

<form class="form" action="/register" method="post" data-validate>
    <?= Csrf::field() ?>

    <div class="form__field">
        <label class="form__label" for="name"><?= e(t('auth.field.name')) ?></label>
        <input class="form__input" type="text" id="name" name="name"
               value="<?= e($old['name'] ?? '') ?>"
               placeholder="<?= e(t('auth.field.name_placeholder')) ?>" autocomplete="name" maxlength="100" required
               <?= errorMessages(['required' => t('auth.register.name_required'), 'invalid' => t('auth.register.name_invalid')]) ?>
               <?php if (isset($errors['name'])): ?>aria-invalid="true" aria-describedby="name-error"<?php endif; ?>>
        <?php if (isset($errors['name'])): ?>
            <p class="form__error" id="name-error"><?= e($errors['name']) ?></p>
        <?php endif; ?>
    </div>

    <div class="form__field">
        <label class="form__label" for="email"><?= e(t('auth.field.email')) ?></label>
        <input class="form__input" type="email" id="email" name="email"
               value="<?= e($old['email'] ?? '') ?>"
               placeholder="<?= e(t('auth.field.email_placeholder')) ?>" autocomplete="email" maxlength="254" required
               <?= errorMessages(['required' => t('auth.register.email_required'), 'invalid' => t('auth.register.email_invalid')]) ?>
               <?php if (isset($errors['email'])): ?>aria-invalid="true" aria-describedby="email-error"<?php endif; ?>>
        <?php if (isset($errors['email'])): ?>
            <p class="form__error" id="email-error"><?= e($errors['email']) ?></p>
        <?php endif; ?>
    </div>

    <div class="form__field">
        <label class="form__label" for="password"><?= e(t('auth.field.password')) ?></label>
        <div class="form__password">
            <input class="form__input" type="password" id="password" name="password"
                   placeholder="<?= e(t('auth.field.new_password_placeholder')) ?>" autocomplete="new-password"
                   <?= Password::fieldAttributes() ?> required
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

    <div class="form__field">
        <div class="form__row">
            <label class="form__check">
                <input class="form__checkbox" type="checkbox" id="terms" name="terms" value="1" required
                       <?= errorMessages(['required' => t('auth.register.terms_required')]) ?>
                       <?= !empty($old['terms']) ? 'checked' : '' ?>
                       <?php if (isset($errors['terms'])): ?>aria-invalid="true" aria-describedby="terms-error"<?php endif; ?>>
                <span><?= $termsSentence ?></span>
            </label>
        </div>
        <?php if (isset($errors['terms'])): ?>
            <p class="form__error" id="terms-error"><?= e($errors['terms']) ?></p>
        <?php endif; ?>
    </div>

    <button class="button" type="submit">
        <span class="icon icon--arrow-right" aria-hidden="true"></span>
        <?= e(t('auth.register.submit')) ?>
    </button>
</form>
