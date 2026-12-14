<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/Server.php';
require_once dirname(__DIR__) . '/core/helpers.php';

/**
 * The Add server / Edit server form: values, validation and endpoint clean-up.
 */
final class ServerForm
{
    private const NAME_MAX_LENGTH = 100;
    private const ENDPOINT_MAX_LENGTH = 2048;

    /** @var array<string, string> error message per field */
    public array $errors = [];

    private function __construct(
        public string $name,
        public string $protocol,
        public string $endpoint,
        public int|string $interval, ## ? string only while invalid, so the form can show what was sent
        public bool $alertsEnabled,
    ) {}

    /**
     * Flash key for a failed submit: the Add dialog (null) or one server's Edit dialog.
     */
    public static function flashKey(?int $serverId): string
    {
        return 'server-form:' . ($serverId ?? 'new');
    }

    public static function blank(): self
    {
        return new self('', 'https', '', Server::DEFAULT_INTERVAL, true);
    }

    public static function fromServer(Server $server): self
    {
        return new self($server->name, $server->protocol, $server->endpoint, $server->checkIntervalSeconds, $server->alertsEnabled);
    }

    /**
     * @param array{name: string, protocol: string, endpoint: string, interval: string, alerts: bool} $input
     */
    public static function fromInput(array $input): self
    {
        return new self(
            trim($input['name']),
            strtolower(trim($input['protocol'])),
            trim($input['endpoint']),
            trim($input['interval']),
            $input['alerts'],
        );
    }

    /**
     * Rebuilds a form from values() + errors (e.g. after a redirect back to the dialog).
     */
    public static function fromValues(array $values, array $errors = []): self
    {
        $form = new self(
            (string) ($values['name'] ?? ''),
            (string) ($values['protocol'] ?? 'https'),
            (string) ($values['endpoint'] ?? ''),
            $values['interval'] ?? Server::DEFAULT_INTERVAL,
            (bool) ($values['alertsEnabled'] ?? true),
        );
        $form->errors = array_filter($errors, 'is_string');

        return $form;
    }

    /**
     * Checks every field and cleans up the endpoint. After it returns true, all values are safe to save.
     */
    public function validate(): bool
    {
        $this->errors = [];

        if ($this->name === '')
            $this->errors['name'] = t('servers.form.name_required');
        elseif (!mb_check_encoding($this->name, 'UTF-8'))
            $this->errors['name'] = t('servers.form.name_invalid');
        elseif (preg_match('/[\x00-\x1F\x7F]/', $this->name)) ## ? The name goes into email subjects too
            $this->errors['name'] = t('servers.form.name_control_characters');
        elseif (mb_strlen($this->name) > self::NAME_MAX_LENGTH)
            $this->errors['name'] = t('servers.form.name_too_long', ['max' => self::NAME_MAX_LENGTH]);

        if (!array_key_exists($this->protocol, Server::PROTOCOLS)) {
            $this->errors['protocol'] = t('servers.form.protocol_required');
        } else {
            $error = $this->protocol === 'tcp' ? $this->normalizeTcpEndpoint() : $this->normalizeUrlEndpoint();

            if ($error !== null)
                $this->errors['endpoint'] = $error;
        }

        $interval = (string) $this->interval;
        if (!ctype_digit($interval) || !in_array((int) $interval, Server::INTERVALS, true))
            $this->errors['interval'] = t('servers.form.interval_required');
        else
            $this->interval = (int) $interval;

        return $this->errors === [];
    }

    /**
     * What client-side validation (validation.js) says about a field, in the same words as validate().
     * The endpoint is checked against the protocol chosen in $protocolFieldId (data-rule="endpoint").
     */
    public static function fieldAttributes(string $field, string $protocolFieldId = ''): string
    {
        return match ($field) {
            'name' => errorMessages([
                'required' => t('servers.form.name_required'),
                'too_long' => t('servers.form.name_too_long', ['max' => self::NAME_MAX_LENGTH]),
            ]),
            'endpoint' => 'data-rule="endpoint" data-rule-protocol="' . e($protocolFieldId) . '"' . errorMessages([
                'required' => t('servers.form.url_required'),
                'invalid_http' => t('servers.form.url_invalid', ['protocol' => 'http']),
                'invalid_https' => t('servers.form.url_invalid', ['protocol' => 'https']),
                'invalid_tcp' => t('servers.form.tcp_invalid'),
                'tcp_scheme' => t('servers.form.tcp_scheme'),
                'port_range' => t('servers.form.port_range'),
            ]),
            default => throw new \InvalidArgumentException('No client-side checks for field: ' . $field),
        };
    }

    /**
     * Values to send back to the form after a redirect.
     */
    public function values(): array
    {
        return [
            'name' => $this->name,
            'protocol' => $this->protocol,
            'endpoint' => $this->endpoint,
            'interval' => $this->interval,
            'alertsEnabled' => $this->alertsEnabled,
        ];
    }

    /**
     * HTTP(S): a full URL whose scheme matches the protocol. "api.acme.io/health" gets the scheme added.
     */
    private function normalizeUrlEndpoint(): ?string
    {
        $url = $this->endpoint;

        if ($url === '')
            return t('servers.form.url_required');

        if (!str_contains($url, '://'))
            $url = $this->protocol . '://' . $url;

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        if ($scheme !== $this->protocol) {
            return $scheme === 'http' || $scheme === 'https'
                ? t('servers.form.scheme_mismatch', ['scheme' => $scheme, 'protocol' => Server::PROTOCOLS[$this->protocol]])
                : t('servers.form.scheme_required', ['protocol' => $this->protocol]);
        }

        $host = parse_url($url, PHP_URL_HOST);

        if (
            strlen($url) > self::ENDPOINT_MAX_LENGTH
            || preg_match('/\s/', $url)
            || filter_var($url, FILTER_VALIDATE_URL) === false
            || !is_string($host)
            || !self::isValidHost(trim($host, '[]'))
        ) {
            return t('servers.form.url_invalid', ['protocol' => $this->protocol]);
        }

        $this->endpoint = $scheme . substr($url, strlen($scheme)); ## ? Lowercase scheme, rest as typed

        return null;
    }

    /**
     * TCP: "host:port", e.g. db.example.com:5432 or [2001:db8::1]:5432.
     */
    private function normalizeTcpEndpoint(): ?string
    {
        $example = t('servers.form.tcp_invalid');

        if ($this->endpoint === '')
            return $example;

        if (str_contains($this->endpoint, '://'))
            return t('servers.form.tcp_scheme');

        if (!preg_match('/^(?:\[(?<ipv6>[0-9a-fA-F:.]+)\]|(?<host>[^:\s\/]+)):(?<port>\d{1,5})$/', $this->endpoint, $matches))
            return $example;

        $host = $matches['ipv6'] !== '' ? $matches['ipv6'] : $matches['host'];
        $port = (int) $matches['port'];

        if (!self::isValidHost($host))
            return $example;

        if ($port < 1 || $port > 65535)
            return t('servers.form.port_range');

        $this->endpoint = ($matches['ipv6'] !== '' ? '[' . $host . ']' : strtolower($host)) . ':' . $port;

        return null;
    }

    /**
     * An IP address or a hostname. Single-word hosts (localhost, Docker service names) are allowed.
     */
    private static function isValidHost(string $host): bool
    {
        return filter_var($host, FILTER_VALIDATE_IP) !== false
            || filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;
    }
}
