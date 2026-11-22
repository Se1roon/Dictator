<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/core/Session.php';
require_once dirname(__DIR__) . '/src/controllers/ErrorController.php';
require_once dirname(__DIR__) . '/src/controllers/AuthController.php';
require_once dirname(__DIR__) . '/Routing.php';

Session::start();

$routing = new Routing();

$routing->get('/login', AuthController::class, 'login');
$routing->get('/register', AuthController::class, 'register');
$routing->post('/register', AuthController::class, 'handleRegister');

$routeFound = $routing->dispatch(
    $_SERVER['REQUEST_METHOD'],
    $_SERVER['REQUEST_URI'],
);

if (!$routeFound) {
    (new ErrorController())->notFound();
}
?>