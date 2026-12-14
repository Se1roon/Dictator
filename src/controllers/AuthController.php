<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';
require_once dirname(__DIR__) . '/core/Password.php';
require_once dirname(__DIR__) . '/core/LoginThrottle.php';
require_once dirname(__DIR__) . '/core/SecurityLog.php';
require_once dirname(__DIR__) . '/core/Language.php';
require_once dirname(__DIR__) . '/repositories/UserRepository.php';
require_once dirname(__DIR__) . '/repositories/NotificationRepository.php';
require_once dirname(__DIR__) . '/mail/AccountEmails.php';

final class AuthController extends AppController
{
    private const NAME_MAX_LENGTH = 100;
    private const EMAIL_MAX_LENGTH = 254;

    ## ? At most one "you already have an account" email per account in this time, so the sign-up
    ## ? form can't be used to flood someone's inbox
    private const ACCOUNT_EXISTS_EMAIL_EVERY_SECONDS = 3600;

    public function login(): void
    {
        $this->requireGuest();
        $this->renderLoginForm(success: Flash::pull('success'));
    }

    public function handleLogin(): void
    {
        $this->requireGuest();

        $email = trim($this->postString('email'));
        $password = $this->postString('password');
        $remember = $this->postString('remember') === '1';
        $old = ['email' => $email, 'remember' => $remember];

        if (!$this->hasValidCsrfToken()) {
            $this->renderLoginForm(['form' => t('auth.login.session_expired')], $old, 403);
            return;
        }

        if ($email === '' || $password === '') {
            $this->renderLoginForm(['form' => t('auth.login.missing')], $old, 422);
            return;
        }

        $ip = $this->clientIp();

        ## ? No account can have such an email; the database would also reject it
        if (!mb_check_encoding($email, 'UTF-8') || mb_strlen($email) > self::EMAIL_MAX_LENGTH) {
            SecurityLog::event('login_failed', ['reason' => 'invalid_email', 'email' => $email, 'ip' => $ip]);
            $this->renderLoginForm(['form' => t('auth.login.invalid')], $old, 422);
            return;
        }

        $throttle = new LoginThrottle();
        $waitSeconds = $throttle->secondsUntilAllowed($email, $ip);

        if ($waitSeconds > 0) {
            SecurityLog::event('login_blocked', ['email' => $email, 'ip' => $ip, 'retry_after' => $waitSeconds]);
            header('Retry-After: ' . $waitSeconds);
            $this->renderLoginForm(['form' => tn('auth.login.throttled', (int) ceil($waitSeconds / 60))], $old, 429);
            return;
        }

        $users = UserRepository::getInstance();
        ## ? Over-long passwords can't belong to anyone (registration caps them), so skip the lookup
        $passwordTooLong = mb_strlen($password) > Password::MAX_LENGTH;
        $credentials = $passwordTooLong ? null : $users->findCredentialsByEmail($email);

        ## ? Same message for an unknown email and a wrong password, so nobody can probe which emails exist
        if (!Password::verify($password, $credentials?->passwordHash)) {
            $throttle->recordFailure($email, $ip);

            ## ? The log (unlike the visitor) may tell the cases apart. Never the password itself.
            SecurityLog::event('login_failed', [
                'reason' => match (true) {
                    $passwordTooLong => 'password_too_long',
                    $credentials === null => 'unknown_email',
                    default => 'wrong_password',
                },
                'email' => $email,
                'ip' => $ip,
                'user_id' => $credentials?->user->id,
            ]);

            $this->renderLoginForm(['form' => t('auth.login.invalid')], $old, 422);
            return;
        }

        $throttle->clear($email, $ip);
        $user = $credentials->user;

        if (Password::needsRehash($credentials->passwordHash))
            $users->updatePasswordHash($user->id, Password::hash($password));

        $users->updateLastLogin($user->id);
        Auth::login($user, $remember);
        $this->syncLanguage($user);
        SecurityLog::event('login_succeeded', ['email' => $user->email, 'ip' => $ip, 'user_id' => $user->id, 'remember' => $remember]);

        $this->redirect('/');
    }

    public function logout(): void
    {
        ## ? Without a valid token another site could sign the user out; just ignore the request then
        if (!$this->hasValidCsrfToken())
            $this->redirect('/');

        Auth::logout();
        Flash::set('success', t('auth.logout.done'));

        $this->redirect('/login');
    }

    public function register(): void
    {
        $this->requireGuest();
        $this->renderRegisterForm();
    }

    public function handleRegister(): void
    {
        $this->requireGuest();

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
                ['form' => t('auth.register.session_expired')],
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

        $users = UserRepository::getInstance();
        $emails = AccountEmails::fromEnvironment();

        ## ? Hashed before we know whether the email is taken, so both cases take the same time
        $passwordHash = Password::hash($input['password']);

        try {
            $user = $users->create($input['name'], $input['email'], $passwordHash, Translator::current()->locale());
            $this->sendAccountEmail($user, 'welcome', $emails->welcome($user));
        } catch (EmailAlreadyTakenException) {
            ## ? Nothing is created or changed; only the owner of the address learns about the attempt
            $owner = $users->findByEmail($input['email']);
            if ($owner !== null && $this->mayEmailAccountExists($owner))
                $this->sendAccountEmail($owner, 'account_exists', $emails->accountExists($owner));
        }

        ## ? Same answer either way, so this form can't be used to find out who has an account
        Flash::set('success', t('auth.register.done', ['email' => $input['email']]));
        $this->redirect('/login');
    }

    /**
     * The language chosen on this device (e.g. on the sign-in page) wins and is saved to the account;
     * without a choice, the account's saved language is used from now on in this browser.
     */
    private function syncLanguage(User $user): void
    {
        $chosen = Language::chosen();

        if ($chosen === null) {
            Language::remember($user->locale);
            Translator::setCurrent($user->locale);
        } elseif ($chosen !== $user->locale) {
            UserRepository::getInstance()->setLocale($user->id, $chosen);
        }
    }

    /**
     * Queues the email; the worker sends it, so the response doesn't wait for (or reveal) it.
     *
     * @param array{subject: string, body: string} $message
     */
    private function sendAccountEmail(User $user, string $kind, array $message): void
    {
        NotificationRepository::getInstance()->enqueue($user->id, null, $kind, $user->email, $message['subject'], $message['body']);
    }

    private function mayEmailAccountExists(User $owner): bool
    {
        $last = NotificationRepository::getInstance()->lastCreatedAt($owner->id, 'account_exists');

        return $last === null || time() - $last->getTimestamp() >= self::ACCOUNT_EXISTS_EMAIL_EVERY_SECONDS;
    }

    /**
     * @return array<string, string> error message per field; empty when the input is valid
     */
    private function validateRegistration(#[\SensitiveParameter] array $input): array
    {
        $errors = [];

        $name = $input['name'];
        if ($name === '')
            $errors['name'] = t('auth.register.name_required');
        elseif (!mb_check_encoding($name, 'UTF-8'))
            $errors['name'] = t('auth.register.name_invalid');
        elseif (mb_strlen($name) > self::NAME_MAX_LENGTH)
            $errors['name'] = t('auth.register.name_too_long', ['max' => self::NAME_MAX_LENGTH]);

        $email = $input['email'];
        if ($email === '')
            $errors['email'] = t('auth.register.email_required');
        elseif (strlen($email) > self::EMAIL_MAX_LENGTH || filter_var($email, FILTER_VALIDATE_EMAIL) === false)
            $errors['email'] = t('auth.register.email_invalid');

        $passwordProblem = Password::problem($input['password']);
        if ($passwordProblem !== null)
            $errors['password'] = $passwordProblem;

        if (!$input['terms'])
            $errors['terms'] = t('auth.register.terms_required');

        return $errors;
    }

    private function renderLoginForm(
        array $errors = [],
        array $old = [],
        int $status = 200,
        ?string $success = null,
    ): void {
        $this->renderAuth('login', [
            'pageTitle' => t('app.page_title', ['page' => t('auth.login.page')]),
            'topbarLink' => ['question' => t('auth.topbar.new_here'), 'label' => t('auth.topbar.create_account'), 'href' => '/register'],
            'scripts' => ['password-toggle'],
            'errors' => $errors,
            'old' => $old,
            'success' => $success,
        ], $status);
    }

    private function renderRegisterForm(array $errors = [], array $old = [], int $status = 200): void
    {
        $this->renderAuth('register', [
            'pageTitle' => t('app.page_title', ['page' => t('auth.register.page')]),
            'topbarLink' => ['question' => t('auth.topbar.have_account'), 'label' => t('auth.topbar.sign_in'), 'href' => '/login'],
            'scripts' => ['password-toggle'],
            'errors' => $errors,
            'old' => $old,
        ], $status);
    }
}
