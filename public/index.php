<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/core/ErrorHandler.php';

ErrorHandler::register(debug: filter_var(getenv('APP_DEBUG'), FILTER_VALIDATE_BOOLEAN));
ob_start(); ## ? Buffer the page, so an error halfway through can replace it with the error page

require_once dirname(__DIR__) . '/src/core/Session.php';
require_once dirname(__DIR__) . '/src/controllers/ErrorController.php';
require_once dirname(__DIR__) . '/src/controllers/AuthController.php';
require_once dirname(__DIR__) . '/src/controllers/PasswordResetController.php';
require_once dirname(__DIR__) . '/src/controllers/DashboardController.php';
require_once dirname(__DIR__) . '/src/controllers/ServersController.php';
require_once dirname(__DIR__) . '/src/controllers/IncidentsController.php';
require_once dirname(__DIR__) . '/src/controllers/AlertSettingsController.php';
require_once dirname(__DIR__) . '/src/controllers/AdminController.php';
require_once dirname(__DIR__) . '/src/controllers/AccountController.php';
require_once dirname(__DIR__) . '/src/controllers/LanguageController.php';
require_once dirname(__DIR__) . '/src/core/Language.php';
require_once dirname(__DIR__) . '/Routing.php';

Session::start();

## ? Language of this request: the visitor's choice, the account's saved language, or the browser's
Translator::setCurrent(Language::resolve(static fn (): ?string => Auth::user()?->locale));

$routing = new Routing();

$routing->post('/language', LanguageController::class, 'switch');

$routing->get('/login', AuthController::class, 'login');
$routing->post('/login', AuthController::class, 'handleLogin');
$routing->post('/logout', AuthController::class, 'logout');
$routing->get('/register', AuthController::class, 'register');
$routing->post('/register', AuthController::class, 'handleRegister');
$routing->get('/forgot-password', PasswordResetController::class, 'request');
$routing->post('/forgot-password', PasswordResetController::class, 'sendLink');
$routing->get('/reset-password', PasswordResetController::class, 'edit');
$routing->post('/reset-password', PasswordResetController::class, 'update');

$routing->get('/', DashboardController::class, 'index');
$routing->get('/servers/new', DashboardController::class, 'newServer');

$routing->post('/servers', ServersController::class, 'store');
$routing->get('/servers/{id}', ServersController::class, 'show');
$routing->get('/servers/{id}/edit', ServersController::class, 'edit');
$routing->get('/servers/{id}/incidents', ServersController::class, 'showIncidents');
$routing->get('/servers/{id}/checks', ServersController::class, 'showChecks');
$routing->get('/servers/{id}/status', ServersController::class, 'status'); ## ? JSON, for fetch()
$routing->post('/servers/{id}/alerts', ServersController::class, 'setAlerts');
$routing->post('/servers/{id}', ServersController::class, 'update');
$routing->post('/servers/{id}/pause', ServersController::class, 'pause');
$routing->post('/servers/{id}/resume', ServersController::class, 'resume');
$routing->post('/servers/{id}/delete', ServersController::class, 'destroy');

$routing->get('/incidents', IncidentsController::class, 'index');
$routing->get('/alert-settings', AlertSettingsController::class, 'index');
$routing->post('/alert-settings', AlertSettingsController::class, 'save');
$routing->post('/alert-settings/test', AlertSettingsController::class, 'sendTest');

$routing->get('/account', AccountController::class, 'show');
$routing->post('/account/avatar', AccountController::class, 'uploadAvatar');
$routing->post('/account/avatar/delete', AccountController::class, 'deleteAvatar');
## ? Profile pictures are not public files: only their owner and administrators get them
$routing->get('/avatars/{id}', AccountController::class, 'avatar');

## ? Administrators only (403 for everyone else, see AppController::requireAdmin())
$routing->get('/admin/users', AdminController::class, 'users');

$routeFound = $routing->dispatch(
    $_SERVER['REQUEST_METHOD'],
    $_SERVER['REQUEST_URI'],
);

if (!$routeFound) {
    $allowedMethods = $routing->allowedMethods($_SERVER['REQUEST_URI']);

    ## ? A known address with the wrong method is 405 (with the methods it does accept), not 404
    if ($allowedMethods !== [])
        (new ErrorController())->methodNotAllowed($allowedMethods);
    else
        (new ErrorController())->notFound();
}
?>