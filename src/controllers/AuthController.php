<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';
require_once dirname(__DIR__) . '/core/Password.php';
require_once dirname(__DIR__) . '/repositories/UserRepository.php';

final class AuthController extends AppController
{
    private const NAME_MAX_LENGTH = 100;
    private const EMAIL_MAX_LENGTH = 254;
    private const PASSWORD_MIN_LENGTH = 12;
    private const PASSWORD_MAX_LENGTH = 256; ## ? Stops huge inputs from making hashing slow

    public function login(): void
    {
        $this->render('login', [
            'pageTitle' => 'Dictator | Login',
            'success' => Flash::pull('success'),
        ]);
    }

    public function register(): void
    {
        $this->renderRegisterForm();
    }

    public function handleRegister(): void
    {
        $input = [
            'name' => trim($this->postString('name')),
            'email' => trim($this->postString('email')),
            'password' => $this->postString('password'), ## ? Not trimmed: spaces may be intended
            'terms' => $this->postString('terms') === '1',
        ];

        ## ? Sent back to the form so the user doesn't retype everything. Never the password.
        $old = [
            'name' => $input['name'],
            'email' => $input['email'],
            'terms' => $input['terms'],
        ];

        if (!$this->hasValidCsrfToken()) {
            $this->renderRegisterForm(
                ['form' => 'Your session has expired. Please submit the form again.'],
                $old,
                403,
            );
            return;
        }

        $errors = $this->validateRegistration($input);

        if ($errors !== []) {
            $this->renderRegisterForm($errors, $old, 422);
            return;
        }

        try {
            (new UserRepository())->create(
                $input['name'],
                $input['email'],
                Password::hash($input['password']),
            );
        } catch (EmailAlreadyTakenException) {
            $this->renderRegisterForm(
                ['email' => 'An account with this email already exists.'],
                $old,
                422,
            );
            return;
        }

        Flash::set('success', 'Your account has been created. You can sign in now.');
        $this->redirect('/login');
    }

    /**
     * @return array<string, string> error message per field; empty when the input is valid
     */
    private function validateRegistration(array $input): array
    {
        $errors = [];

        $name = $input['name'];
        if ($name === '')
            $errors['name'] = 'Enter your name.';
        elseif (!mb_check_encoding($name, 'UTF-8'))
            $errors['name'] = 'Enter a valid name.';
        elseif (mb_strlen($name) > self::NAME_MAX_LENGTH)
            $errors['name'] = 'Name can be at most ' . self::NAME_MAX_LENGTH . ' characters.';

        $email = $input['email'];
        if ($email === '')
            $errors['email'] = 'Enter your email.';
        elseif (strlen($email) > self::EMAIL_MAX_LENGTH || filter_var($email, FILTER_VALIDATE_EMAIL) === false)
            $errors['email'] = 'Enter a valid email address.';

        $password = $input['password'];
        $length = mb_strlen($password);
        if ($length < self::PASSWORD_MIN_LENGTH)
            $errors['password'] = 'Password must be at least ' . self::PASSWORD_MIN_LENGTH . ' characters.';
        elseif ($length > self::PASSWORD_MAX_LENGTH)
            $errors['password'] = 'Password can be at most ' . self::PASSWORD_MAX_LENGTH . ' characters.';
        elseif (!preg_match('/\d/u', $password) || !preg_match('/[^\p{L}\p{N}\s]/u', $password))
            $errors['password'] = 'Password must include a number and a symbol.';

        if (!$input['terms'])
            $errors['terms'] = 'Accept the terms to create an account.';

        return $errors;
    }

    private function renderRegisterForm(array $errors = [], array $old = [], int $status = 200): void
    {
        $this->render('register', [
            'pageTitle' => 'Dictator | Register',
            'errors' => $errors,
            'old' => $old,
        ], $status);
    }
}
