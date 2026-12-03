<?php
/**
 * Error page for a bad request (404, 405). Variables: $pageTitle, $code, $heading, $message.
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/styles/base.css">
    <link rel="stylesheet" href="/styles/auth.css">
    <script src="/scripts/theme-toggle.js"></script>
</head>
<body>
    <div class="auth">
        <header class="auth__topbar">
            <button class="theme-toggle" type="button" data-theme-toggle
                    aria-pressed="false" aria-label="Switch to dark theme" hidden>
                <span class="icon icon--moon" aria-hidden="true"></span>
                <span class="icon icon--sun" aria-hidden="true"></span>
            </button>
        </header>

        <main class="auth__main">
            <section class="auth-card">
                <p class="auth-card__eyebrow">Error <?= (int) $code ?></p>
                <h1 class="auth-card__title"><?= e($heading) ?></h1>
                <p class="auth-card__subtitle"><?= e($message) ?></p>

                <a class="button" href="/">
                    <span class="icon icon--arrow-right" aria-hidden="true"></span>
                    Back to Dictator
                </a>
            </section>
        </main>
    </div>
</body>
</html>
