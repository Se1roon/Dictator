<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/User.php';

/**
 * Emails about the account itself (not alerts): welcome, account already exists,
 * password reset link and password changed.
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
        return [
            'subject' => '[Dictator] Your account is ready',
            'body' => $this->layout([
                'Hi ' . $user->name . ',',
                '',
                'Your Dictator account (' . $user->email . ') is ready. Sign in here:',
                $this->appUrl . '/login',
                '',
                "If you didn't sign up, someone else used your email address. You can take the account over",
                'by choosing a new password: ' . $this->appUrl . '/forgot-password',
            ]),
        ];
    }

    /**
     * Sent instead of creating a second account, so the sign-up form doesn't reveal who is registered.
     *
     * @return array{subject: string, body: string}
     */
    public function accountExists(User $user): array
    {
        return [
            'subject' => '[Dictator] You already have an account',
            'body' => $this->layout([
                'Hi ' . $user->name . ',',
                '',
                'Someone, hopefully you, tried to sign up for Dictator with ' . $user->email . '.',
                'This address already has an account, so nothing was created or changed.',
                '',
                'Sign in: ' . $this->appUrl . '/login',
                'Forgot your password? ' . $this->appUrl . '/forgot-password',
                '',
                "If this wasn't you, you can ignore this email. Your account and password stay the same.",
            ]),
        ];
    }

    /**
     * @return array{subject: string, body: string}
     */
    public function passwordReset(User $user, #[\SensitiveParameter] string $token, int $validMinutes): array
    {
        return [
            'subject' => '[Dictator] Reset your password',
            'body' => $this->layout([
                'Hi ' . $user->name . ',',
                '',
                'Someone, hopefully you, asked to reset the password of your Dictator account (' . $user->email . ').',
                '',
                'Choose a new password here. The link works once and expires in ' . $validMinutes . ' minutes:',
                $this->appUrl . '/reset-password?token=' . $token,
                '',
                "If you didn't ask for this, you can ignore this email. Your password stays the same.",
            ]),
        ];
    }

    /**
     * @return array{subject: string, body: string}
     */
    public function passwordChanged(User $user): array
    {
        return [
            'subject' => '[Dictator] Your password was changed',
            'body' => $this->layout([
                'Hi ' . $user->name . ',',
                '',
                'The password of your Dictator account (' . $user->email . ') was just changed,',
                'and every other sign-in to the account was ended.',
                '',
                "If this wasn't you, reset your password right away: " . $this->appUrl . '/forgot-password',
            ]),
        ];
    }

    /**
     * @param list<string> $lines
     */
    private function layout(array $lines): string
    {
        return implode("\n", array_merge($lines, ['', '--', 'Dictator uptime monitor'])) . "\n";
    }
}
