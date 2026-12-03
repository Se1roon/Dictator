<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/helpers.php';
require_once dirname(__DIR__) . '/models/Incident.php';
require_once dirname(__DIR__) . '/models/AlertSettings.php';

/**
 * Subjects and plain-text bodies of the alert emails.
 */
final class AlertEmails
{
    public function __construct(private readonly string $appUrl) {}

    /**
     * Links point at APP_URL (e.g. https://localhost:8443).
     */
    public static function fromEnvironment(): self
    {
        $url = getenv('APP_URL');

        return new self(rtrim(is_string($url) && $url !== '' ? $url : 'https://localhost:8443', '/'));
    }

    /**
     * @return array{subject: string, body: string}
     */
    public function down(Incident $incident, AlertSettings $settings): array
    {
        $failures = $settings->failureThreshold === 1
            ? 'the first failed check'
            : $settings->failureThreshold . ' failed checks in a row';

        return [
            'subject' => '[Dictator] ' . $incident->serverName . ' is DOWN',
            'body' => $this->layout([
                $incident->serverName . ' is down.',
                '',
                'Endpoint:    ' . $incident->serverEndpoint,
                'Problem:     ' . $incident->title(),
                'Down since:  ' . $this->time($incident->startedAt) . ' (after ' . $failures . ')',
                '',
                'View the incident: ' . $this->appUrl . '/incidents#incident-' . $incident->id,
                '',
                "You'll get another email when it's back up.",
            ]),
        ];
    }

    /**
     * @return array{subject: string, body: string}
     */
    public function recovery(Incident $incident): array
    {
        return [
            'subject' => '[Dictator] ' . $incident->serverName . ' is back up',
            'body' => $this->layout([
                $incident->serverName . ' is responding again.',
                '',
                'Endpoint:    ' . $incident->serverEndpoint,
                'Problem was: ' . $incident->title(),
                'Down from:   ' . $this->time($incident->startedAt),
                'Back at:     ' . $this->time($incident->resolvedAt ?? new DateTimeImmutable()),
                'Downtime:    ' . formatDuration($incident->durationSeconds()),
                '',
                'View the incident: ' . $this->appUrl . '/incidents#incident-' . $incident->id,
            ]),
        ];
    }

    /**
     * @return array{subject: string, body: string}
     */
    public function test(AlertSettings $settings): array
    {
        return [
            'subject' => '[Dictator] Test email',
            'body' => $this->layout([
                'This is a test email from Dictator. Your alert emails will arrive here.',
                '',
                'Down alerts:      ' . ($settings->notifyDown ? 'on, after ' . lcfirst($settings->thresholdLabel()) : 'off'),
                'Recovery emails:  ' . ($settings->notifyRecovery ? 'on' : 'off'),
            ]),
        ];
    }

    /**
     * @param list<string> $lines
     */
    private function layout(array $lines): string
    {
        return implode("\n", array_merge($lines, [
            '',
            '--',
            'Dictator uptime monitor',
            'Change your alert settings: ' . $this->appUrl . '/alert-settings',
        ])) . "\n";
    }

    private function time(DateTimeInterface $time): string
    {
        return DateTimeImmutable::createFromInterface($time)
            ->setTimezone(new DateTimeZone('UTC'))
            ->format('M j, Y · H:i:s') . ' UTC';
    }
}
