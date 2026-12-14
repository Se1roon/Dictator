<?php

declare(strict_types=1);

namespace Dictator\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ServerForm;

final class ServerFormTest extends TestCase
{
    /**
     * @param array<string, string|bool> $overrides
     */
    private static function form(array $overrides = []): ServerForm
    {
        return ServerForm::fromInput($overrides + [
            'name' => 'API',
            'protocol' => 'https',
            'endpoint' => 'https://api.example.com/health',
            'interval' => '60',
            'alerts' => true,
        ]);
    }

    public function testAValidFormHasNoErrorsAndTypedValues(): void
    {
        $form = self::form(['name' => '  API  ', 'protocol' => ' HTTPS ']);

        self::assertTrue($form->validate());
        self::assertSame([], $form->errors);
        self::assertSame('API', $form->name);
        self::assertSame('https', $form->protocol);
        self::assertSame(60, $form->interval);
    }

    #[DataProvider('normalizedEndpoints')]
    public function testCleansUpTheEndpoint(string $protocol, string $typed, string $saved): void
    {
        $form = self::form(['protocol' => $protocol, 'endpoint' => $typed]);

        self::assertTrue($form->validate(), implode(' ', $form->errors));
        self::assertSame($saved, $form->endpoint);
    }

    public static function normalizedEndpoints(): iterable
    {
        yield 'scheme added when missing' => ['https', 'api.example.com/health', 'https://api.example.com/health'];
        yield 'scheme lowercased, path kept' => ['http', 'HTTP://example.com/Status', 'http://example.com/Status'];
        yield 'Docker service name' => ['http', 'http://testtarget:8000/health', 'http://testtarget:8000/health'];
        yield 'TCP host lowercased' => ['tcp', 'DB.Example.com:5432', 'db.example.com:5432'];
        yield 'TCP IPv6' => ['tcp', '[2001:db8::1]:5432', '[2001:db8::1]:5432'];
    }

    #[DataProvider('invalidInput')]
    public function testRejectsInvalidInput(array $input, string $field, string $message): void
    {
        $form = self::form($input);

        self::assertFalse($form->validate());
        self::assertSame($message, $form->errors[$field] ?? null);
    }

    public static function invalidInput(): iterable
    {
        yield 'empty name' => [['name' => '   '], 'name', 'Enter a name for this server.'];
        yield 'name with a line break' => [["name" => "API\nBcc: x"], 'name', "The name can't contain line breaks or other control characters."];
        yield 'name too long' => [['name' => str_repeat('a', 101)], 'name', 'Name can be at most 100 characters.'];
        yield 'unknown protocol' => [['protocol' => 'ftp'], 'protocol', 'Choose a monitoring protocol.'];
        yield 'empty URL' => [['endpoint' => ''], 'endpoint', 'Enter the URL you want to monitor.'];
        yield 'scheme does not match' => [['endpoint' => 'http://example.com'], 'endpoint', 'This URL starts with http://, but the protocol is HTTPS.'];
        yield 'other scheme' => [['endpoint' => 'ftp://example.com'], 'endpoint', 'Enter a URL starting with https://.'];
        yield 'space in URL' => [['endpoint' => 'https://exa mple.com'], 'endpoint', 'Enter a valid URL, e.g. https://api.example.com/health.'];
        yield 'TCP with a scheme' => [['protocol' => 'tcp', 'endpoint' => 'tcp://db:5432'], 'endpoint', 'For TCP, enter a host and port without a scheme, e.g. db.example.com:5432.'];
        yield 'TCP without a port' => [['protocol' => 'tcp', 'endpoint' => 'db.example.com'], 'endpoint', 'Enter a host and port, e.g. db.example.com:5432.'];
        yield 'TCP port out of range' => [['protocol' => 'tcp', 'endpoint' => 'db:70000'], 'endpoint', 'Port must be between 1 and 65535.'];
        yield 'TCP port zero' => [['protocol' => 'tcp', 'endpoint' => 'db:0'], 'endpoint', 'Port must be between 1 and 65535.'];
        yield 'interval not offered' => [['interval' => '45'], 'interval', 'Choose a check interval.'];
        yield 'interval not a number' => [['interval' => '60s'], 'interval', 'Choose a check interval.'];
    }

    public function testCollectsAnErrorForEveryInvalidField(): void
    {
        $form = self::form(['name' => '', 'endpoint' => '', 'interval' => 'x']);

        self::assertFalse($form->validate());
        self::assertSame(['name', 'endpoint', 'interval'], array_keys($form->errors));
    }

    public function testKeepsWhatWasSentSoTheFormCanShowItAgain(): void
    {
        $form = self::form(['interval' => 'abc']);
        $form->validate();

        $restored = ServerForm::fromValues($form->values(), $form->errors);

        self::assertSame('abc', $restored->interval);
        self::assertSame($form->errors, $restored->errors);
    }

    public function testEndpointAttributesNameTheProtocolFieldAndTheServersMessages(): void
    {
        $attributes = ServerForm::fieldAttributes('endpoint', 'add-server-protocol');

        self::assertStringContainsString('data-rule="endpoint" data-rule-protocol="add-server-protocol"', $attributes);

        $tcp = self::form(['protocol' => 'tcp', 'endpoint' => 'db.example.com:0']);
        $tcp->validate();
        self::assertStringContainsString('data-error-port-range="' . e($tcp->errors['endpoint']) . '"', $attributes);

        $https = self::form(['endpoint' => 'https://bad host']);
        $https->validate();
        self::assertStringContainsString('data-error-invalid-https="' . e($https->errors['endpoint']) . '"', $attributes);
    }

    public function testNoClientSideChecksForUnknownFields(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        ServerForm::fieldAttributes('interval');
    }
}
