<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';
require_once dirname(__DIR__) . '/core/Password.php';
require_once dirname(__DIR__) . '/repositories/UserRepository.php';
require_once dirname(__DIR__) . '/repositories/PasswordResetRepository.php';
require_once dirname(__DIR__) . '/repositories/NotificationRepository.php';
require_once dirname(__DIR__) . '/repositories/RememberTokenRepository.php';
require_once dirname(__DIR__) . '/repositories/LoginAttemptRepository.php';
require_once dirname(__DIR__) . '/mail/AccountEmails.php';
require_once dirname(__DIR__) . '/mail/SmtpMailer.php';

/**
 * "Forgot password":
 *   GET  /forgot-password          ask for the account email
 *   POST /forgot-password          email a reset link (same answer whether or not the account exists)
 *   GET  /reset-password?token=... choose a new password
 *   POST /reset-password           save it, end all other sign-ins, email a confirmation
 *
 * The link email goes through the notifications outbox and is sent by the worker, so the response
 * takes the same time with or without an account.
 */
final class PasswordResetController extends AppController
{
    private const MAX_REQUESTS_PER_EMAIL = 3;   ## ? per hour
    private const MAX_REQUESTS_PER_IP = 10;     ## ? per hour
    private const REQUEST_WINDOW_SECONDS = 3600;

    public function request(): void
    {
        $this->requireGuest();
        $this->renderRequestForm(success: Flash::pull('success'));
    }

    public function sendLink(): void
    {
        $this->requireGuest();

        $email = trim($this->postString('email'));
        $old = ['email' => $email];

        if (!$this->hasValidCsrfToken()) {
            $this->renderRequestForm(['form' => t('session.expired')], $old, 403);
            return;
        }

        if (!SmtpMailer::isValidAddress($email) || !mb_check_encoding($email, 'UTF-8')) {
            $this->renderRequestForm(['email' => t('auth.forgot.email_invalid')], $old, 422);
            return;
        }

        $resets = PasswordResetRepository::getInstance();
        $ip = $this->clientIp();
        $recent = $resets->recentRequests($email, $ip, self::REQUEST_WINDOW_SECONDS);

        if ($recent['email'] >= self::MAX_REQUESTS_PER_EMAIL || $recent['ip'] >= self::MAX_REQUESTS_PER_IP) {
            $this->renderRequestForm(['form' => t('auth.forgot.too_many')], $old, 429);
            return;
        }

        $resets->recordRequest($email, $ip);

        $user = UserRepository::getInstance()->findByEmail($email);

        if ($user !== null) {
            $message = AccountEmails::fromEnvironment()->passwordReset(
                $user,
                $resets->create($user->id),
                PasswordResetRepository::LINK_MINUTES,
            );
            NotificationRepository::getInstance()->enqueue($user->id, null, 'password_reset', $user->email, $message['subject'], $message['body']);
        }

        ## ? Same answer either way, so this form can't be used to find out who has an account
        Flash::set('success', t('auth.forgot.sent', ['email' => $email, 'minutes' => PasswordResetRepository::LINK_MINUTES]));
        $this->redirect('/forgot-password');
    }

    public function edit(): void
    {
        $this->noReferrer();

        $token = $this->queryString('token');

        if (PasswordResetRepository::getInstance()->findValid($token) === null) {
            $this->renderInvalidLink();
            return;
        }

        $this->renderResetForm($token);
    }

    public function update(): void
    {
        $this->noReferrer();

        $token = $this->postString('token');
        $password = $this->postString('password');

        if (!$this->hasValidCsrfToken()) {
            $this->renderResetForm($token, ['form' => t('session.expired')], 403);
            return;
        }

        $problem = Password::problem($password);

        if ($problem !== null) {
            $this->renderResetForm($token, ['password' => $problem], 422);
            return;
        }

        ## ? Repositories use this same shared connection, so their queries run inside the transaction
        $db = Database::connection();
        $resets = PasswordResetRepository::getInstance();
        $users = UserRepository::getInstance();

        $db->beginTransaction();

        try {
            $reset = $resets->findValid($token, lock: true); ## ? Locked: two submits can't both use the link
            $user = $reset !== null ? $users->findById($reset['userId']) : null;

            if ($reset === null || $user === null) {
                $db->rollBack();
                $this->renderInvalidLink();
                return;
            }

            $users->changePassword($user->id, Password::hash($password));
            $resets->consume($reset['id'], $user->id);
            RememberTokenRepository::getInstance()->deleteForUser($user->id);

            $message = AccountEmails::fromEnvironment()->passwordChanged($user);
            NotificationRepository::getInstance()->enqueue($user->id, null, 'password_changed', $user->email, $message['subject'], $message['body']);

            $db->commit();
        } catch (\Throwable $exception) {
            if ($db->inTransaction())
                $db->rollBack();
            throw $exception;
        }

        ## ? Failed sign-ins no longer count against the owner; this browser starts signed out
        LoginAttemptRepository::getInstance()->clear($user->email, $this->clientIp());

        if (Auth::check())
            Auth::logout();

        Flash::set('success', t('auth.reset.done'));
        $this->redirect('/login');
    }

    /**
     * Keeps the token in the address bar from being sent to other sites in the Referer header.
     */
    private function noReferrer(): void
    {
        header('Referrer-Policy: no-referrer');
    }

    private function renderRequestForm(array $errors = [], array $old = [], int $status = 200, ?string $success = null): void
    {
        $this->renderAuth('forgotPassword', [
            'pageTitle' => t('app.page_title', ['page' => t('auth.forgot.page')]),
            'topbarLink' => self::signInLink(),
            'errors' => $errors,
            'old' => $old,
            'success' => $success,
        ], $status);
    }

    private function renderResetForm(#[\SensitiveParameter] string $token, array $errors = [], int $status = 200): void
    {
        $this->renderAuth('resetPassword', [
            'pageTitle' => t('app.page_title', ['page' => t('auth.reset.page')]),
            'topbarLink' => self::signInLink(),
            'scripts' => ['password-toggle'],
            'noReferrer' => true,
            'token' => $token,
            'errors' => $errors,
        ], $status);
    }

    private function renderInvalidLink(): void
    {
        $this->renderAuth('resetPasswordInvalid', [
            'pageTitle' => t('app.page_title', ['page' => t('auth.reset_invalid.page')]),
            'topbarLink' => self::signInLink(),
            'noReferrer' => true,
            'minutes' => PasswordResetRepository::LINK_MINUTES,
        ], 410);
    }

    /**
     * @return array{question: string, label: string, href: string}
     */
    private static function signInLink(): array
    {
        return ['question' => t('auth.topbar.remembered'), 'label' => t('auth.topbar.sign_in'), 'href' => '/login'];
    }
}
