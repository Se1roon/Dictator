<?php

declare(strict_types=1);

namespace Dictator\Tests\Unit;

use MailException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use SmtpMailer;

/**
 * Address checks and the message format. No mail server is needed: the message is built in memory.
 */
final class SmtpMailerTest extends TestCase
{
    private static function mailer(int $port = 1025): SmtpMailer
    {
        return new SmtpMailer('127.0.0.1', $port, 'alerts@dictator.test', 'Dictator', timeoutSeconds: 1.0);
    }

    private static function message(string $subject, string $body): string
    {
        return (new ReflectionMethod(SmtpMailer::class, 'buildMessage'))
            ->invoke(self::mailer(), 'jan@example.com', $subject, $body);
    }

    /**
     * @return array<string, string> header name => value (folded lines joined)
     */
    private static function headers(string $message): array
    {
        [$head] = explode("\r\n\r\n", $message, 2);
        $head = preg_replace("/\r\n[ \t]+/", ' ', $head);
        $headers = [];

        foreach (explode("\r\n", $head) as $line) {
            [$name, $value] = explode(': ', $line, 2);
            $headers[$name] = $value;
        }

        return $headers;
    }

    #[DataProvider('addresses')]
    public function testChecksRecipientAddresses(string $address, bool $valid): void
    {
        self::assertSame($valid, SmtpMailer::isValidAddress($address));
    }

    public static function addresses(): iterable
    {
        yield 'plain' => ['jan@example.com', true];
        yield 'plus and subdomain' => ['jan+alerts@mail.example.co.uk', true];
        yield 'no domain' => ['jan@', false];
        yield 'two at signs' => ['jan@@example.com', false];
        yield 'line break (header injection)' => ["jan@example.com\r\nBcc: x@evil.test", false];
        yield 'angle bracket' => ['jan@example.com>', false];
        yield 'too long' => [str_repeat('a', 245) . '@example.com', false];
    }

    public function testALineBreakInTheSubjectCannotAddHeaders(): void
    {
        $headers = self::headers(self::message("Server down\r\nBcc: spy@evil.test", 'Body'));

        self::assertArrayNotHasKey('Bcc', $headers);
        self::assertSame('Server down Bcc: spy@evil.test', $headers['Subject']);
    }

    public function testNonAsciiSubjectsAreEncoded(): void
    {
        $headers = self::headers(self::message('Serwer „Płatności” nie działa', 'Body'));

        // Headers must be plain ASCII; plain words may stay as they are (RFC 2047)
        self::assertMatchesRegularExpression('/^[\x20-\x7E]+$/', $headers['Subject']);
        self::assertStringContainsString('=?UTF-8?Q?', $headers['Subject']);
        self::assertSame('Serwer „Płatności” nie działa', mb_decode_mimeheader($headers['Subject']));
    }

    public function testBodyIsQuotedPrintableWithCrlfLineEnds(): void
    {
        $message = self::message('Hi', "Zażółć\ngęślą jaźń");
        [, $body] = explode("\r\n\r\n", $message, 2);

        self::assertSame('quoted-printable', self::headers($message)['Content-Transfer-Encoding']);
        self::assertSame("Zażółć\r\ngęślą jaźń", quoted_printable_decode($body));
    }

    public function testALineWithOnlyADotCannotEndTheMessageEarly(): void
    {
        [, $body] = explode("\r\n\r\n", self::message('Hi', "first\n.\nlast"), 2);

        // SMTP ends a message at a line holding just "."; such lines are sent as ".."
        self::assertStringNotContainsString("\r\n.\r\n", $body);
        self::assertStringContainsString("\r\n..\r\n", $body);
    }

    public function testEveryMessageGetsItsOwnMessageId(): void
    {
        $first = self::headers(self::message('Hi', 'Body'))['Message-ID'];
        $second = self::headers(self::message('Hi', 'Body'))['Message-ID'];

        self::assertMatchesRegularExpression('/^<[0-9a-f]{32}@[^>]+>$/', $first);
        self::assertNotSame($first, $second);
    }

    public function testRefusesAnInvalidRecipientBeforeConnecting(): void
    {
        $this->expectException(MailException::class);
        $this->expectExceptionMessage('Invalid recipient address');

        self::mailer()->send("jan@example.com\r\nBcc: x@evil.test", 'Hi', 'Body');
    }

    public function testReportsAMailServerThatCannotBeReached(): void
    {
        $this->expectException(MailException::class);
        $this->expectExceptionMessageMatches('/^Could not connect to the mail server/');

        self::mailer(port: 1)->send('jan@example.com', 'Hi', 'Body'); // nothing listens on port 1
    }
}
