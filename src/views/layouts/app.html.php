<?php
/**
 * Layout for signed-in pages. Rendered by AppController::renderApp().
 *
 * Variables: $content (the page's HTML), $user (User), $pageTitle,
 *            $activeNav ('overview' | 'incidents' | 'alert-settings' | 'admin-users' | 'account'), $breadcrumbs (list of labels),
 *            $flashSuccess, $flashError (one-time messages, may be null),
 *            $ongoingIncidentCount (shown next to "Incidents").
 */

$navItems = [
    ['key' => 'overview', 'href' => '/', 'label' => t('nav.overview'), 'icon' => 'layout-grid', 'count' => 0],
    ['key' => 'incidents', 'href' => '/incidents', 'label' => t('nav.incidents'), 'icon' => 'alert-circle', 'count' => $ongoingIncidentCount],
    ['key' => 'alert-settings', 'href' => '/alert-settings', 'label' => t('nav.alert_settings'), 'icon' => 'bell', 'count' => 0],
];

## ? Only a convenience: the page itself checks the role (AppController::requireAdmin())
if ($user->isAdmin())
    $navItems[] = ['key' => 'admin-users', 'href' => '/admin/users', 'label' => t('nav.users'), 'icon' => 'users', 'count' => 0];
?>
<!DOCTYPE html>
<html lang="<?= e(Translator::current()->locale()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/styles/base.css">
    <link rel="stylesheet" href="/styles/app.css">
    <script src="/scripts/theme-toggle.js"></script>
    <script type="module" src="/scripts/app.js"></script>
    <?= View::render('_scriptMessages') ?>
</head>
<body class="app-body">
    <a class="skip-link" href="#main"><?= e(t('nav.skip_to_content')) ?></a>

    <div class="app">
        <aside class="sidebar">
            <a class="brand" href="/">
                <span class="brand__mark"><span class="icon icon--activity" aria-hidden="true"></span></span>
                dictator
            </a>

            <nav class="nav" aria-label="<?= e(t('nav.main')) ?>">
                <p class="nav__label"><?= e(t('nav.workspace')) ?></p>
                <ul class="nav__list">
                    <?php foreach ($navItems as $item): ?>
                        <li>
                            <a class="nav__link" href="<?= e($item['href']) ?>"
                               <?= $item['key'] === $activeNav ? 'aria-current="page"' : '' ?>>
                                <span class="icon icon--<?= e($item['icon']) ?>" aria-hidden="true"></span>
                                <span><?= e($item['label']) ?></span>
                                <?php if ($item['count'] > 0): ?>
                                    <span class="nav__count" aria-label="<?= e(tn('nav.ongoing', $item['count'])) ?>"><?= $item['count'] ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </nav>

            <div class="user">
                <a class="user__profile" href="/account" title="<?= e(t('nav.account')) ?>"
                   <?= $activeNav === 'account' ? 'aria-current="page"' : '' ?>>
                    <?= View::render('_avatar', ['name' => $user->name, 'url' => $user->avatarUrl(), 'class' => 'user__avatar']) ?>
                    <span class="user__text">
                        <span class="user__name"><?= e($user->name) ?></span>
                        <span class="user__role"><?= e($user->isAdmin() ? $user->role->label() : t('nav.workspace_owner')) ?></span>
                    </span>
                </a>

                <?= View::render('_languageSwitch') ?>
                <?= View::render('_themeToggle', ['class' => 'sidebar-button']) ?>

                <form action="/logout" method="post">
                    <?= Csrf::field() ?>
                    <button class="sidebar-button" type="submit" aria-label="<?= e(t('nav.sign_out')) ?>" title="<?= e(t('nav.sign_out')) ?>">
                        <span class="icon icon--log-out" aria-hidden="true"></span>
                    </button>
                </form>
            </div>
        </aside>

        <div class="app__main">
            <header class="topbar">
                <nav class="breadcrumbs" aria-label="<?= e(t('nav.breadcrumb')) ?>">
                    <ol>
                        <li><?= e(t('nav.workspace')) ?></li>
                        <?php foreach ($breadcrumbs as $index => $label): ?>
                            <li<?= $index === array_key_last($breadcrumbs) ? ' aria-current="page"' : '' ?>><?= e($label) ?></li>
                        <?php endforeach; ?>
                    </ol>
                </nav>

                <div class="topbar__actions">
                    <?= View::render('_languageSwitch') ?>
                    <?= View::render('_themeToggle') ?>
                    <a class="icon-link" href="/incidents" aria-label="<?= e(t('nav.incidents')) ?>" title="<?= e(t('nav.incidents')) ?>">
                        <span class="icon icon--bell" aria-hidden="true"></span>
                    </a>
                </div>
            </header>

            <main class="page" id="main" tabindex="-1">
                <?php if (!empty($flashSuccess)): ?>
                    <p class="alert alert--success" role="status"><?= e($flashSuccess) ?></p>
                <?php endif; ?>
                <?php if (!empty($flashError)): ?>
                    <p class="alert alert--error" role="alert"><?= e($flashError) ?></p>
                <?php endif; ?>

                <?= $content ?>
            </main>
        </div>
    </div>
</body>
</html>
