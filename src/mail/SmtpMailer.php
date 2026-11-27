<?php

declare(strict_types=1);

final class MailException extends \RuntimeException {}

/**
 * Sends plain-text emails over SMTP. Minimal on purpose: no TLS and no login, which is what
 * Mailpit (the development mail catcher) needs. A real mail provider would need STARTTLS and AUTH.
 */
final class SmtpMailer
{
    public function __construct(
        private readonly string $host,
        private readonly int $port,
        private readonly string $fromAddress,
        private readonly string $fromName,
        private readonly float $timeoutSeconds = 10.0,
    ) {}

    /**
     * Settings from the environment (see docker-compose.yaml): SMTP_HOST, SMTP_PORT, MAIL_FROM_ADDRESS, MAIL_FROM_NAME.
     */
    public static function fromEnvironment(): self
    {
        $env = static fn (string $name, string $default): string =>
            (getenv($name) !== false && getenv($name) !== '') ? (string) getenv($name) : $default;

        return new self(
            $env('SMTP_HOST', 'mailpit'),
            (int) $env('SMTP_PORT', '1025'),
            $env('MAIL_FROM_ADDRESS', 'alerts@dictator.example'),
            $env('MAIL_FROM_NAME', 'Dictator'),
        );
    }

    /**
     * @throws MailException when the address is invalid or the mail server refuses or can't be reached
     */
    public function send(string $to, string $subject, string $body): void
    {
        if (!self::isValidAddress($to))
            throw new MailException('Invalid recipient address');

        $socket = @stream_socket_client(
            'tcp://' . $this->host . ':' . $this->port,
            $errorCode,
            $errorMessage,
            $this->timeoutSeconds,
        );

        if ($socket === false)
            throw new MailException('Could not connect to the mail server: ' . ($errorMessage ?: 'error ' . $errorCode));

        stream_set_timeout($socket, (int) ceil($this->timeoutSeconds));

        try {
            $this->expect($socket, [220]);
            $this->command($socket, 'EHLO ' . $this->heloName(), [250]);
            $this->command($socket, 'MAIL FROM:<' . $this->fromAddress . '>', [250]);
            $this->command($socket, 'RCPT TO:<' . $to . '>', [250, 251]);
            $this->command($socket, 'DATA', [354]);
            $message = $this->buildMessage($to, $subject, $body);
            ## ? "." on its own line ends the message; don't add an empty line if the body already ends with one
            $this->write($socket, $message . (str_ends_with($message, "\r\n") ? '' : "\r\n") . ".\r\n");
            $this->expect($socket, [250]);

            try {
                $this->command($socket, 'QUIT', [221]);
            } catch (MailException) {
                ## ? The message was already accepted; a failed goodbye doesn't matter
            }
        } finally {
            fclose($socket);
        }
    }

    public static function isValidAddress(string $address): bool
    {
        return strlen($address) <= 254
            && !preg_match('/[\x00-\x1F\x7F<>]/', $address)
            && filter_var($address, FILTER_VALIDATE_EMAIL) !== false;
    }

    private function buildMessage(string $to, string $subject, string $body): string
    {
        ## ? No line breaks in a header: they would let the text add headers of its own
        $subject = trim((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $subject));

        $headers = [
            'Date: ' . date(DATE_RFC2822),
            'From: ' . $this->fromName . ' <' . $this->fromAddress . '>',
            'To: <' . $to . '>',
            'Subject: ' . mb_encode_mimeheader($subject, 'UTF-8', 'Q', "\r\n"),
            'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . $this->messageIdDomain() . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: quoted-printable',
            'X-Mailer: Dictator',
        ];

        $body = str_replace(["\r\n", "\r"], "\n", $body);
        $encoded = quoted_printable_encode(str_replace("\n", "\r\n", $body));

        ## ? A line consisting of "." ends the message in SMTP, so lines starting with "." get an extra one
        $encoded = (string) preg_replace('/^\./m', '..', $encoded);

        return implode("\r\n", $headers) . "\r\n\r\n" . $encoded;
    }

    /**
     * @param resource $socket
     * @param list<int> $expectedCodes
     */
    private function command($socket, string $line, array $expectedCodes): void
    {
        $this->write($socket, $line . "\r\n");
        $this->expect($socket, $expectedCodes);
    }

    /**
     * @param resource $socket
     */
    private function write($socket, string $data): void
    {
        $written = @fwrite($socket, $data);

        if ($written === false || $written < strlen($data))
            throw new MailException('Connection to the mail server was lost');
    }

    /**
     * Reads one reply (possibly several "250-..." lines) and checks its code.
     *
     * @param resource $socket
     * @param list<int> $expectedCodes
     */
    private function expect($socket, array $expectedCodes): void
    {
        $reply = '';

        do {
            $line = fgets($socket, 1024);

            if ($line === false) {
                $timedOut = stream_get_meta_data($socket)['timed_out'];
                throw new MailException($timedOut ? 'Mail server did not answer in time' : 'Connection to the mail server was lost');
            }

            $reply .= $line;
        } while (strlen($line) >= 4 && $line[3] === '-');

        $code = (int) substr($reply, 0, 3);

        if (!in_array($code, $expectedCodes, true))
            throw new MailException('Mail server replied: ' . trim(mb_substr($reply, 0, 200)));
    }

    private function heloName(): string
    {
        $name = (string) preg_replace('/[^A-Za-z0-9.-]/', '', (string) gethostname());

        return $name !== '' ? $name : 'dictator';
    }

    private function messageIdDomain(): string
    {
        $domain = substr((string) strrchr($this->fromAddress, '@'), 1);

        return $domain !== '' ? $domain : 'dictator.example';
    }
}
