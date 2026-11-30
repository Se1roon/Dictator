<?php
/**
 * Choose a new password. Variables: $pageTitle, $token, $errors (form / password).
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">
    <title><?= e($pageTitle) ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/styles/base.css">
    <link rel="stylesheet" href="/styles/auth.css">
    <script src="/scripts/theme-toggle.js"></script>
    <script src="/scripts/password-toggle.js" defer></script>
</head>
<body>
    <div class="auth">
        <?= View::render('_authTopbar', ['question' => 'Remembered it?', 'linkLabel' => 'Sign in', 'linkHref' => '/login']) ?>

        <main class="auth__main">
            <section class="auth-card">
                <p class="auth-card__eyebrow">Password reset</p>
                <h1 class="auth-card__title">Choose a new password.</h1>
                <p class="auth-card__subtitle">After saving, you'll be signed out everywhere and can sign in with the new password.</p>

                <?php if (isset($errors['form'])): ?>
                    <p class="alert alert--error" role="alert"><?= e($errors['form']) ?></p>
                <?php endif; ?>

                <form class="form" action="/reset-password" method="post">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="token" value="<?= e($token) ?>">

                    <div class="form__field">
                        <label class="form__label" for="password">New password</label>
                        <div class="form__password">
                            <input class="form__input" type="password" id="password" name="password"
                                   placeholder="Create a strong password" autocomplete="new-password"
                                   minlength="12" maxlength="256" required autofocus
                                   <?php if (isset($errors['password'])): ?>
                                       aria-invalid="true" aria-describedby="password-error password-hint"
                                   <?php else: ?>
                                       aria-describedby="password-hint"
                                   <?php endif; ?>>
                            <button class="form__toggle" type="button" data-password-toggle
                                    aria-controls="password" aria-pressed="false" aria-label="Show password">
                                <span class="icon icon--eye-off" aria-hidden="true"></span>
                                <span class="icon icon--eye" aria-hidden="true"></span>
                            </button>
                        </div>
                        <?php if (isset($errors['password'])): ?>
                            <p class="form__error" id="password-error"><?= e($errors['password']) ?></p>
                        <?php endif; ?>
                        <p class="form__hint" id="password-hint">At least 12 characters, including a number and a symbol.</p>
                    </div>

                    <button class="button" type="submit">
                        <span class="icon icon--arrow-right" aria-hidden="true"></span>
                        Save new password
                    </button>
                </form>
            </section>
        </main>
    </div>
</body>
</html>
