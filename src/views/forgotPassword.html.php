<?php
/**
 * "Forgot password" form, inside layouts/auth. Variables: $errors (form / email), $old (email), $success (?string).
 */
?>
<p class="auth-card__eyebrow"><?= e(t('auth.forgot.eyebrow')) ?></p>
<h1 class="auth-card__title"><?= e(t('auth.forgot.title')) ?></h1>
<p class="auth-card__subtitle"><?= e(t('auth.forgot.subtitle')) ?></p>

<?php if (!empty($success)): ?>
    <p class="alert alert--success" role="status"><?= e($success) ?></p>
<?php endif; ?>

<?php if (isset($errors['form'])): ?>
    <p class="alert alert--error" role="alert"><?= e($errors['form']) ?></p>
<?php endif; ?>

<form class="form" action="/forgot-password" method="post" data-validate>
    <?= Csrf::field() ?>

    <div class="form__field">
        <label class="form__label" for="email"><?= e(t('auth.field.email')) ?></label>
        <input class="form__input" type="email" id="email" name="email"
               value="<?= e($old['email'] ?? '') ?>" placeholder="<?= e(t('auth.field.email_placeholder')) ?>"
               autocomplete="email" maxlength="254" required autofocus
               <?= errorMessages(['required' => t('auth.forgot.email_invalid'), 'invalid' => t('auth.forgot.email_invalid')]) ?>
               <?php if (isset($errors['email'])): ?>aria-invalid="true" aria-describedby="email-error"<?php endif; ?>>
        <?php if (isset($errors['email'])): ?>
            <p class="form__error" id="email-error"><?= e($errors['email']) ?></p>
        <?php endif; ?>
    </div>

    <button class="button" type="submit">
        <span class="icon icon--send" aria-hidden="true"></span>
        <?= e(t('auth.forgot.submit')) ?>
    </button>
</form>

<p class="auth-card__footnote">
    <a href="/login"><span class="icon icon--arrow-left" aria-hidden="true"></span> <?= e(t('auth.forgot.back')) ?></a>
</p>
