<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/helpers.php';
require_once dirname(__DIR__) . '/models/User.php';

/**
 * Emails about the account itself (not alerts): welcome, account already exists,
 * password reset link and password changed. Written in the account's language (User::$locale),
 * also when someone else triggers them (e.g. a sign-up attempt with an existing address).
 */
final class AccountEmails
{
    public function __construct(private readonly string $appUrl) {}

    public static function fromEnvironment(): self
    {
        $url = getenv('APP_URL');

        return new self(rtrim(is_string($url) && $url !== '' ? $url : 'https://localhost:8443', '/'));
    }

    /**
     * @return array{subject: string, body: string}
     */
    public function welcome(User $user): array
    {
        return Translator::withLocale($user->locale, fn (): array => [
            'subject' => t('mail.welcome.subject'),
            'body' => $this->layout([
                t('mail.hi', ['name' => $user->name]),
                '',
                t('mail.welcome.ready', ['email' => $user->email]),
                $this->appUrl . '/login',
                '',
                t('mail.welcome.not_you'),
                t('mail.welcome.take_over', ['url' => $this->appUrl . '/forgot-password']),
            ]),
        ]);
    }

    /**
     * Sent instead of creating a second account, so the sign-up form doesn't reveal who is registered.
     *
     * @return array{subject: string, body: string}
     */
    public function accountExists(User $user): array
    {
        return Translator::withLocale($user->locale, fn (): array => [
            'subject' => t('mail.exists.subject'),
            'body' => $this->layout([
                t('mail.hi', ['name' => $user->name]),
                '',
                t('mail.exists.attempt', ['email' => $user->email]),
                t('mail.exists.nothing_changed'),
                '',
                t('mail.exists.sign_in', ['url' => $this->appUrl . '/login']),
                t('mail.exists.forgot', ['url' => $this->appUrl . '/forgot-password']),
                '',
                t('mail.exists.ignore'),
            ]),
        ]);
    }

    /**
     * @return array{subject: string, body: string}
     */
    public function passwordReset(User $user, #[\SensitiveParameter] string $token, int $validMinutes): array
    {
        return Translator::withLocale($user->locale, fn (): array => [
            'subject' => t('mail.reset.subject'),
            'body' => $this->layout([
                t('mail.hi', ['name' => $user->name]),
                '',
                t('mail.reset.requested', ['email' => $user->email]),
                '',
                t('mail.reset.choose', ['minutes' => $validMinutes]),
                $this->appUrl . '/reset-password?token=' . $token,
                '',
                t('mail.reset.ignore'),
            ]),
        ]);
    }

    /**
     * @return array{subject: string, body: string}
     */
    public function passwordChanged(User $user): array
    {
        return Translator::withLocale($user->locale, fn (): array => [
            'subject' => t('mail.changed.subject'),
            'body' => $this->layout([
                t('mail.hi', ['name' => $user->name]),
                '',
                t('mail.changed.changed', ['email' => $user->email]),
                t('mail.changed.signed_out'),
                '',
                t('mail.changed.not_you', ['url' => $this->appUrl . '/forgot-password']),
            ]),
        ]);
    }

    /**
     * @param list<string> $lines
     */
    private function layout(array $lines): string
    {
        return implode("\n", array_merge($lines, ['', '--', t('mail.signature')])) . "\n";
    }
}
