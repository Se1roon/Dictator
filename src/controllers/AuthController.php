<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';

final class AuthController extends AppController
{
    public function login(): void
    {
        $this->render('login', [
            'pageTitle' => 'Dictator | Login'
        ]);
    }

    public function register(): void
    {
        $this->render('register', [
            'pageTitle' => 'Dictator | Register'
        ]);
    }
}