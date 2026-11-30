<?php
/**
 * Reset link unknown, used or expired. Variables: $pageTitle, $minutes (how long links work).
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
</head>
<body>
    <div class="auth">
        <?= View::render('_authTopbar', ['question' => 'Remembered it?', 'linkLabel' => 'Sign in', 'linkHref' => '/login']) ?>

        <main class="auth__main">
            <section class="auth-card">
                <p class="auth-card__eyebrow">Password reset</p>
                <h1 class="auth-card__title">This link doesn't work anymore.</h1>
                <p class="auth-card__subtitle">
                    Reset links work once and expire after <?= $minutes ?> minutes. Requesting a new link also
                    cancels the previous one.
                </p>

                <a class="button" href="/forgot-password">
                    <span class="icon icon--send" aria-hidden="true"></span>
                    Request a new link
                </a>
            </section>
        </main>
    </div>
</body>
</html>
