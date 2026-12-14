<?php
/**
 * Layout for pages outside the app: sign-in, registration, password reset and error pages.
 * Rendered by AppController::renderAuth().
 *
 * Variables: $content (the card's HTML), $pageTitle,
 *            $topbarLink (optional: question, label, href; e.g. "New to Dictator?" / "Create an account"),
 *            $scripts (optional: extra scripts from /scripts, e.g. ['password-toggle']),
 *            $noReferrer (optional: true on pages whose address holds a secret token).
 */
$topbarLink ??= null;
$scripts ??= [];
$noReferrer ??= false;
?>
<!DOCTYPE html>
<html lang="<?= e(Translator::current()->locale()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php if ($noReferrer): ?>
        <meta name="referrer" content="no-referrer">
    <?php endif; ?>
    <title><?= e($pageTitle) ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/styles/base.css">
    <link rel="stylesheet" href="/styles/auth.css">
    <script src="/scripts/theme-toggle.js"></script>
    <?php foreach ($scripts as $script): ?>
        <script src="/scripts/<?= e($script) ?>.js" defer></script>
    <?php endforeach; ?>
</head>
<body>
    <div class="auth">
        <?= View::render('_authTopbar', ['link' => $topbarLink]) ?>

        <main class="auth__main">
            <section class="auth-card">
                <?= $content ?>
            </section>
        </main>
    </div>
</body>
</html>
