<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/styles/auth.css">
    <script src="/scripts/theme-toggle.js"></script>
</head>
<body>
    <!-- Placeholder until the real dashboard (servers, checks) is built. -->
    <div class="auth">
        <header class="auth__topbar">
            <button class="theme-toggle" type="button" data-theme-toggle
                    aria-pressed="false" aria-label="Switch to dark theme" hidden>
                <span class="icon icon--moon" aria-hidden="true"></span>
                <span class="icon icon--sun" aria-hidden="true"></span>
            </button>

            <form class="auth__topbar-cta" action="/logout" method="post">
                <?= Csrf::field() ?>
                <span><?= e($user->email) ?></span>
                <button class="auth__topbar-link link-button" type="submit">
                    Sign out
                    <span class="icon icon--arrow-up-right" aria-hidden="true"></span>
                </button>
            </form>
        </header>

        <main class="auth__main">
            <section class="auth-card">
                <p class="auth-card__eyebrow">Dashboard</p>
                <h1 class="auth-card__title">Hello, <?= e($user->name) ?>.</h1>
                <p class="auth-card__subtitle">You're signed in. Server monitoring is coming soon.</p>
            </section>
        </main>
    </div>
</body>
</html>
