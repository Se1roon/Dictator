<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/repositories/LoginAttemptRepository.php';

/**
 * Limits failed sign-ins to slow down password guessing.
 *
 * - Per email + IP: stops guessing one account's password. Keyed by IP too, so nobody
 *   can lock a user out of their own account just by failing logins with their email.
 * - Per IP (any email): stops one client trying a common password against many accounts.
 */
final class LoginThrottle
{
    private const MAX_PER_EMAIL_AND_IP = 5;
    private const MAX_PER_IP = 20;
    private const WINDOW_SECONDS = 15 * 60;

    private readonly LoginAttemptRepository $attempts;

    public function __construct(?LoginAttemptRepository $attempts = null)
    {
        $this->attempts = $attempts ?? LoginAttemptRepository::getInstance();
    }

    /**
     * 0 when a sign-in attempt is allowed now, otherwise how many seconds to wait.
     */
    public function secondsUntilAllowed(string $email, string $ip): int
    {
        return max(
            $this->attempts->secondsUntilBelowLimitForEmail($email, $ip, self::MAX_PER_EMAIL_AND_IP, self::WINDOW_SECONDS),
            $this->attempts->secondsUntilBelowLimitForIp($ip, self::MAX_PER_IP, self::WINDOW_SECONDS),
        );
    }

    public function recordFailure(string $email, string $ip): void
    {
        $this->attempts->record($email, $ip);
    }

    /**
     * After a successful sign-in, earlier failures for that email from that IP no longer count.
     */
    public function clear(string $email, string $ip): void
    {
        $this->attempts->clear($email, $ip);
    }
}
