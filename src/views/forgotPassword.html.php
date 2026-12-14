<?php
/**
 * "Forgot password" form, inside layouts/auth. Variables: $errors (form / email), $old (email), $success (?string).
 */
?>
<p class="auth-card__eyebrow">Password reset</p>
<h1 class="auth-card__title">Forgot your password?</h1>
<p class="auth-card__subtitle">Enter your account email and we'll send you a link to choose a new one.</p>

<?php if (!empty($success)): ?>
    <p class="alert alert--success" role="status"><?= e($success) ?></p>
<?php endif; ?>

<?php if (isset($errors['form'])): ?>
    <p class="alert alert--error" role="alert"><?= e($errors['form']) ?></p>
<?php endif; ?>

<form class="form" action="/forgot-password" method="post">
    <?= Csrf::field() ?>

    <div class="form__field">
        <label class="form__label" for="email">Email</label>
        <input class="form__input" type="email" id="email" name="email"
               value="<?= e($old['email'] ?? '') ?>" placeholder="jamie@acme.io"
               autocomplete="email" maxlength="254" required autofocus
               <?php if (isset($errors['email'])): ?>aria-invalid="true" aria-describedby="email-error"<?php endif; ?>>
        <?php if (isset($errors['email'])): ?>
            <p class="form__error" id="email-error"><?= e($errors['email']) ?></p>
        <?php endif; ?>
    </div>

    <button class="button" type="submit">
        <span class="icon icon--send" aria-hidden="true"></span>
        Send reset link
    </button>
</form>

<p class="auth-card__footnote">
    <a href="/login"><span class="icon icon--arrow-left" aria-hidden="true"></span> Back to sign in</a>
</p>
