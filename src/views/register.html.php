<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>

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
        <header class="auth__topbar">
            <button class="theme-toggle" type="button" data-theme-toggle
                    aria-pressed="false" aria-label="Switch to dark theme" hidden>
                <span class="icon icon--moon" aria-hidden="true"></span>
                <span class="icon icon--sun" aria-hidden="true"></span>
            </button>

            <p class="auth__topbar-cta">
                <span>Already have an account?</span>
                <a class="auth__topbar-link" href="/login">
                    Sign in
                    <span class="icon icon--arrow-up-right" aria-hidden="true"></span>
                </a>
            </p>
        </header>

        <main class="auth__main">
            <section class="auth-card">
                <p class="auth-card__eyebrow">Start monitoring in minutes</p>
                <h1 class="auth-card__title">Your watch starts here.</h1>
                <p class="auth-card__subtitle">Create your account. Add your first server. Breathe easier.</p>

                <?php if (isset($errors['form'])): ?>
                    <p class="alert alert--error" role="alert"><?= e($errors['form']) ?></p>
                <?php endif; ?>

                <form class="form" action="/register" method="post">
                    <?= Csrf::field() ?>

                    <div class="form__field">
                        <label class="form__label" for="name">Full name</label>
                        <input class="form__input" type="text" id="name" name="name"
                               value="<?= e($old['name'] ?? '') ?>"
                               placeholder="Jamie Lee" autocomplete="name" maxlength="100" required
                               <?php if (isset($errors['name'])): ?>aria-invalid="true" aria-describedby="name-error"<?php endif; ?>>
                        <?php if (isset($errors['name'])): ?>
                            <p class="form__error" id="name-error"><?= e($errors['name']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form__field">
                        <label class="form__label" for="email">Email</label>
                        <input class="form__input" type="email" id="email" name="email"
                               value="<?= e($old['email'] ?? '') ?>"
                               placeholder="jamie@acme.io" autocomplete="email" maxlength="254" required
                               <?php if (isset($errors['email'])): ?>aria-invalid="true" aria-describedby="email-error"<?php endif; ?>>
                        <?php if (isset($errors['email'])): ?>
                            <p class="form__error" id="email-error"><?= e($errors['email']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form__field">
                        <label class="form__label" for="password">Password</label>
                        <div class="form__password">
                            <input class="form__input" type="password" id="password" name="password"
                                   placeholder="Create a strong password" autocomplete="new-password"
                                   minlength="12" maxlength="256" required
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

                    <div class="form__field">
                        <div class="form__row">
                            <label class="form__check">
                                <input class="form__checkbox" type="checkbox" name="terms" value="1" required
                                       <?= !empty($old['terms']) ? 'checked' : '' ?>
                                       <?php if (isset($errors['terms'])): ?>aria-invalid="true" aria-describedby="terms-error"<?php endif; ?>>
                                <span>I agree to the <a href="/terms">Terms of service</a> and <a href="/privacy">Privacy policy</a>.</span>
                            </label>
                        </div>
                        <?php if (isset($errors['terms'])): ?>
                            <p class="form__error" id="terms-error"><?= e($errors['terms']) ?></p>
                        <?php endif; ?>
                    </div>

                    <button class="button" type="submit">
                        <span class="icon icon--arrow-right" aria-hidden="true"></span>
                        Create your account
                    </button>
                </form>
            </section>
        </main>
    </div>
</body>
</html>
