<?php
/**
 * Shown by ErrorHandler. Uses as little app code as possible, since the error may have come from it:
 * texts are translated only if the translator works, otherwise the English fallback is shown.
 * Variables: $exception (Throwable), $debug (bool).
 */
$text = static function (string $key, string $fallback): string {
    try {
        $value = class_exists('Translator', false) ? Translator::current()->get($key) : $key;
    } catch (\Throwable) {
        $value = $key;
    }

    return htmlspecialchars($value !== $key ? $value : $fallback, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

try {
    $locale = class_exists('Translator', false) ? Translator::current()->locale() : 'en';
} catch (\Throwable) {
    $locale = 'en';
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $text('app.page_title_error', 'Dictator | Error') ?></title>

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
                    data-label-dark="<?= $text('theme.to_dark', 'Switch to dark theme') ?>"
                    data-label-light="<?= $text('theme.to_light', 'Switch to light theme') ?>"
                    aria-pressed="false" aria-label="<?= $text('theme.to_dark', 'Switch to dark theme') ?>" hidden>
                <span class="icon icon--moon" aria-hidden="true"></span>
                <span class="icon icon--sun" aria-hidden="true"></span>
            </button>
        </header>

        <main class="auth__main">
            <section class="auth-card">
                <p class="auth-card__eyebrow"><?= str_replace('{code}', '500', $text('errors.code', 'Error {code}')) ?></p>
                <h1 class="auth-card__title"><?= $text('errors.server.heading', 'Something went wrong.') ?></h1>
                <p class="auth-card__subtitle"><?= $text('errors.server.message', "We couldn't finish your request. Please try again in a moment.") ?></p>

                <a class="button" href="/">
                    <span class="icon icon--arrow-right" aria-hidden="true"></span>
                    <?= $text('errors.back', 'Back to Dictator') ?>
                </a>

                <?php if ($debug): ?>
                    <pre class="error-details"><?= htmlspecialchars(
                        get_class($exception) . ': ' . $exception->getMessage() . "\n"
                        . $exception->getFile() . ':' . $exception->getLine() . "\n\n"
                        . $exception->getTraceAsString(),
                        ENT_QUOTES | ENT_SUBSTITUTE,
                        'UTF-8',
                    ) ?></pre>
                <?php endif; ?>
            </section>
        </main>
    </div>
</body>
</html>
