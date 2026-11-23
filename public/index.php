<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/core/ErrorHandler.php';

ErrorHandler::register(debug: filter_var(getenv('APP_DEBUG'), FILTER_VALIDATE_BOOLEAN));
ob_start(); ## ? Buffer the page, so an error halfway through can replace it with the error page

require_once dirname(__DIR__) . '/src/core/Session.php';
require_once dirname(__DIR__) . '/src/controllers/ErrorController.php';
require_once dirname(__DIR__) . '/src/controllers/AuthController.php';
require_once dirname(__DIR__) . '/src/controllers/DashboardController.php';
require_once dirname(__DIR__) . '/src/controllers/IncidentsController.php';
require_once dirname(__DIR__) . '/src/controllers/AlertSettingsController.php';
require_once dirname(__DIR__) . '/Routing.php';

Session::start();

$routing = new Routing();

$routing->get('/login', AuthController::class, 'login');
$routing->post('/login', AuthController::class, 'handleLogin');
$routing->post('/logout', AuthController::class, 'logout');
$routing->get('/register', AuthController::class, 'register');
$routing->post('/register', AuthController::class, 'handleRegister');

$routing->get('/', DashboardController::class, 'index');
$routing->get('/incidents', IncidentsController::class, 'index');
$routing->get('/alert-settings', AlertSettingsController::class, 'index');

$routeFound = $routing->dispatch(
    $_SERVER['REQUEST_METHOD'],
    $_SERVER['REQUEST_URI'],
);

if (!$routeFound) {
    (new ErrorController())->notFound();
}
?>