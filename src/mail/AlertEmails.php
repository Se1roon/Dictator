<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/helpers.php';
require_once dirname(__DIR__) . '/models/Incident.php';
require_once dirname(__DIR__) . '/models/AlertSettings.php';

/**
 * Subjects and plain-text bodies of the alert emails, in the language of the account they go to
 * (AlertSettings::$locale). The worker writes them without a browser, so the language can't come
 * from a request.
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
        return Translator::withLocale($settings->locale, fn (): array => [
            'subject' => t('mail.down.subject', ['name' => $incident->serverName]),
            'body' => $this->layout([
                t('mail.down.intro', ['name' => $incident->serverName]),
                '',
                ...self::rows([
                    'mail.label.endpoint' => $incident->serverEndpoint,
                    'mail.label.problem' => $incident->title(),
                    'mail.label.down_since' => t('mail.down.since', [
                        'time' => self::time($incident->startedAt),
                        'failures' => tn('mail.down.failures', $settings->failureThreshold),
                    ]),
                ], 13),
                '',
                t('mail.view_incident', ['url' => $this->appUrl . '/incidents#incident-' . $incident->id]),
                '',
                t('mail.down.next'),
            ]),
        ]);
    }

    /**
     * @return array{subject: string, body: string}
     */
    public function recovery(Incident $incident, AlertSettings $settings): array
    {
        return Translator::withLocale($settings->locale, fn (): array => [
            'subject' => t('mail.recovery.subject', ['name' => $incident->serverName]),
            'body' => $this->layout([
                t('mail.recovery.intro', ['name' => $incident->serverName]),
                '',
                ...self::rows([
                    'mail.label.endpoint' => $incident->serverEndpoint,
                    'mail.label.problem_was' => $incident->title(),
                    'mail.label.down_from' => self::time($incident->startedAt),
                    'mail.label.back_at' => self::time($incident->resolvedAt ?? new DateTimeImmutable()),
                    'mail.label.downtime' => formatDuration($incident->durationSeconds()),
                ], 13),
                '',
                t('mail.view_incident', ['url' => $this->appUrl . '/incidents#incident-' . $incident->id]),
            ]),
        ]);
    }

    /**
     * @return array{subject: string, body: string}
     */
    public function test(AlertSettings $settings): array
    {
        return Translator::withLocale($settings->locale, fn (): array => [
            'subject' => t('mail.test.subject'),
            'body' => $this->layout([
                t('mail.test.intro'),
                '',
                ...self::rows([
                    'mail.label.down_alerts' => $settings->notifyDown
                        ? tn('mail.test.down_on', $settings->failureThreshold)
                        : t('mail.test.off'),
                    'mail.label.recovery_emails' => t($settings->notifyRecovery ? 'mail.test.on' : 'mail.test.off'),
                ], 18),
            ]),
        ]);
    }

    /**
     * @param list<string> $lines
     */
    private function layout(array $lines): string
    {
        return implode("\n", array_merge($lines, [
            '',
            '--',
            t('mail.signature'),
            t('mail.alert_settings', ['url' => $this->appUrl . '/alert-settings']),
        ])) . "\n";
    }

    /**
     * "Label:  value" lines with the values lined up; $minWidth keeps the English layout as it always was.
     *
     * @param array<string, string> $rows label key => value
     * @return list<string>
     */
    private static function rows(array $rows, int $minWidth): array
    {
        $labels = array_map(static fn (string $key): string => t($key) . ':', array_keys($rows));
        $width = max($minWidth, ...array_map(static fn (string $label): int => mb_strlen($label) + 1, $labels));

        return array_map(
            static fn (string $label, string $value): string => mb_str_pad($label, $width) . $value,
            $labels,
            array_values($rows),
        );
    }

    private static function time(DateTimeInterface $time): string
    {
        $utc = DateTimeImmutable::createFromInterface($time)->setTimezone(new DateTimeZone('UTC'));

        return formatDate($utc) . ' · ' . $utc->format('H:i:s') . ' UTC';
    }
}
