<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/styles/auth.css">
    <script src="/scripts/password-toggle.js" defer></script>
</head>
<body>
    <div class="auth">
        <header class="auth__topbar">
            <span>New to Dictator?</span>
            <a class="auth__topbar-link" href="/register">
                Create an account
                <img src="/assets/arrow-up-right.svg" alt="" width="12" height="12">
            </a>
        </header>

        <main class="auth__main">
            <section class="auth-card">
                <p class="auth-card__eyebrow">Welcome back</p>
                <h1 class="auth-card__title">Back in control.</h1>
                <p class="auth-card__subtitle">Sign in to keep an eye on what keeps you running.</p>

                <form class="form" action="/login" method="post">
                    <div class="form__field">
                        <label class="form__label" for="email">Email</label>
                        <input class="form__input" type="email" id="email" name="email"
                               placeholder="jamie@acme.io" autocomplete="email" required>
                    </div>

                    <div class="form__field">
                        <label class="form__label" for="password">Password</label>
                        <div class="form__password">
                            <input class="form__input" type="password" id="password" name="password"
                                   placeholder="Enter your password" autocomplete="current-password" required>
                            <button class="form__toggle" type="button" data-password-toggle
                                    aria-controls="password" aria-pressed="false" aria-label="Show password">
                                <img class="icon-eye-off" src="/assets/eye-off.svg" alt="" width="18" height="18">
                                <img class="icon-eye" src="/assets/eye.svg" alt="" width="18" height="18">
                            </button>
                        </div>
                    </div>

                    <div class="form__row">
                        <label class="form__check">
                            <input class="form__checkbox" type="checkbox" name="remember" value="1">
                            Keep me signed in
                        </label>
                        <a class="form__link-strong" href="/forgot-password">Forgot password?</a>
                    </div>

                    <button class="button" type="submit">
                        <img src="/assets/arrow-right.svg" alt="" width="14" height="14">
                        Sign in to Dictator
                    </button>
                </form>
            </section>
        </main>
    </div>
</body>
</html>
