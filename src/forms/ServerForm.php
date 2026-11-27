<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/Server.php';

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
            $this->errors['name'] = 'Enter a name for this server.';
        elseif (!mb_check_encoding($this->name, 'UTF-8'))
            $this->errors['name'] = 'Enter a valid name.';
        elseif (preg_match('/[\x00-\x1F\x7F]/', $this->name)) ## ? The name goes into email subjects too
            $this->errors['name'] = 'The name can\'t contain line breaks or other control characters.';
        elseif (mb_strlen($this->name) > self::NAME_MAX_LENGTH)
            $this->errors['name'] = 'Name can be at most ' . self::NAME_MAX_LENGTH . ' characters.';

        if (!array_key_exists($this->protocol, Server::PROTOCOLS)) {
            $this->errors['protocol'] = 'Choose a monitoring protocol.';
        } else {
            $error = $this->protocol === 'tcp' ? $this->normalizeTcpEndpoint() : $this->normalizeUrlEndpoint();

            if ($error !== null)
                $this->errors['endpoint'] = $error;
        }

        $interval = (string) $this->interval;
        if (!ctype_digit($interval) || !array_key_exists((int) $interval, Server::INTERVALS))
            $this->errors['interval'] = 'Choose a check interval.';
        else
            $this->interval = (int) $interval;

        return $this->errors === [];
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
            return 'Enter the URL you want to monitor.';

        if (!str_contains($url, '://'))
            $url = $this->protocol . '://' . $url;

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        if ($scheme !== $this->protocol) {
            return $scheme === 'http' || $scheme === 'https'
                ? 'This URL starts with ' . $scheme . '://, but the protocol is ' . Server::PROTOCOLS[$this->protocol] . '.'
                : 'Enter a URL starting with ' . $this->protocol . '://.';
        }

        $host = parse_url($url, PHP_URL_HOST);

        if (
            strlen($url) > self::ENDPOINT_MAX_LENGTH
            || preg_match('/\s/', $url)
            || filter_var($url, FILTER_VALIDATE_URL) === false
            || !is_string($host)
            || !self::isValidHost(trim($host, '[]'))
        ) {
            return 'Enter a valid URL, e.g. ' . $this->protocol . '://api.example.com/health.';
        }

        $this->endpoint = $scheme . substr($url, strlen($scheme)); ## ? Lowercase scheme, rest as typed

        return null;
    }

    /**
     * TCP: "host:port", e.g. db.example.com:5432 or [2001:db8::1]:5432.
     */
    private function normalizeTcpEndpoint(): ?string
    {
        $example = 'Enter a host and port, e.g. db.example.com:5432.';

        if ($this->endpoint === '')
            return $example;

        if (str_contains($this->endpoint, '://'))
            return 'For TCP, enter a host and port without a scheme, e.g. db.example.com:5432.';

        if (!preg_match('/^(?:\[(?<ipv6>[0-9a-fA-F:.]+)\]|(?<host>[^:\s\/]+)):(?<port>\d{1,5})$/', $this->endpoint, $matches))
            return $example;

        $host = $matches['ipv6'] !== '' ? $matches['ipv6'] : $matches['host'];
        $port = (int) $matches['port'];

        if (!self::isValidHost($host))
            return $example;

        if ($port < 1 || $port > 65535)
            return 'Port must be between 1 and 65535.';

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
