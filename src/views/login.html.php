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
                <span>New to Dictator?</span>
                <a class="auth__topbar-link" href="/register">
                    Create an account
                    <span class="icon icon--arrow-up-right" aria-hidden="true"></span>
                </a>
            </p>
        </header>

        <main class="auth__main">
            <section class="auth-card">
                <p class="auth-card__eyebrow">Welcome back</p>
                <h1 class="auth-card__title">Back in control.</h1>
                <p class="auth-card__subtitle">Sign in to keep an eye on what keeps you running.</p>

                <?php if (!empty($success)): ?>
                    <p class="alert alert--success" role="status"><?= e($success) ?></p>
                <?php endif; ?>

                <?php if (isset($errors['form'])): ?>
                    <p class="alert alert--error" id="login-error" role="alert"><?= e($errors['form']) ?></p>
                <?php endif; ?>

                <form class="form" action="/login" method="post">
                    <?= Csrf::field() ?>

                    <div class="form__field">
                        <label class="form__label" for="email">Email</label>
                        <input class="form__input" type="email" id="email" name="email"
                               value="<?= e($old['email'] ?? '') ?>"
                               placeholder="jamie@acme.io" autocomplete="email" required
                               <?php if (isset($errors['form'])): ?>aria-invalid="true" aria-describedby="login-error"<?php endif; ?>>
                    </div>

                    <div class="form__field">
                        <label class="form__label" for="password">Password</label>
                        <div class="form__password">
                            <input class="form__input" type="password" id="password" name="password"
                                   placeholder="Enter your password" autocomplete="current-password" required
                                   <?php if (isset($errors['form'])): ?>aria-invalid="true" aria-describedby="login-error"<?php endif; ?>>
                            <button class="form__toggle" type="button" data-password-toggle
                                    aria-controls="password" aria-pressed="false" aria-label="Show password">
                                <span class="icon icon--eye-off" aria-hidden="true"></span>
                                <span class="icon icon--eye" aria-hidden="true"></span>
                            </button>
                        </div>
                    </div>

                    <div class="form__row">
                        <label class="form__check">
                            <input class="form__checkbox" type="checkbox" name="remember" value="1"
                                   <?= !empty($old['remember']) ? 'checked' : '' ?>>
                            Keep me signed in
                        </label>
                        <a class="form__link-strong" href="/forgot-password">Forgot password?</a>
                    </div>

                    <button class="button" type="submit">
                        <span class="icon icon--arrow-right" aria-hidden="true"></span>
                        Sign in to Dictator
                    </button>
                </form>
            </section>
        </main>
    </div>
</body>
</html>
