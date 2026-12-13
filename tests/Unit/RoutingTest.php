<?php

declare(strict_types=1);

namespace Dictator\Tests\Unit;

use Dictator\Tests\Fixtures\RecordingController;
use PHPUnit\Framework\TestCase;
use Routing;

final class RoutingTest extends TestCase
{
    private Routing $routing;

    protected function setUp(): void
    {
        RecordingController::$calls = [];

        $this->routing = new Routing();
        $this->routing->get('/servers', RecordingController::class, 'index');
        $this->routing->get('/servers/{id}', RecordingController::class, 'show');
        $this->routing->post('/servers/{id}', RecordingController::class, 'update');
    }

    public function testRunsTheActionOfAStaticRoute(): void
    {
        self::assertTrue($this->routing->dispatch('GET', '/servers'));
        self::assertSame([['index', []]], RecordingController::$calls);
    }

    public function testPassesThePathParameterAsAnInteger(): void
    {
        self::assertTrue($this->routing->dispatch('GET', '/servers/42'));
        self::assertSame([['show', ['id' => 42]]], RecordingController::$calls);
    }

    public function testPicksTheRouteByMethod(): void
    {
        self::assertTrue($this->routing->dispatch('POST', '/servers/7'));
        self::assertSame([['update', ['id' => 7]]], RecordingController::$calls);
    }

    public function testIgnoresTheQueryString(): void
    {
        self::assertTrue($this->routing->dispatch('GET', '/servers?filter=down&page=2'));
        self::assertSame([['index', []]], RecordingController::$calls);
    }

    public function testHeadRunsTheGetRoute(): void
    {
        self::assertTrue($this->routing->dispatch('HEAD', '/servers/3'));
        self::assertSame([['show', ['id' => 3]]], RecordingController::$calls);
    }

    public function testDoesNotMatchANonNumericId(): void
    {
        self::assertFalse($this->routing->dispatch('GET', '/servers/abc'));
        self::assertFalse($this->routing->dispatch('GET', '/servers/-1'));
        self::assertFalse($this->routing->dispatch('GET', '/servers/1.5'));
        self::assertSame([], RecordingController::$calls);
    }

    public function testDoesNotMatchLongerOrShorterPaths(): void
    {
        self::assertFalse($this->routing->dispatch('GET', '/servers/1/edit'));
        self::assertFalse($this->routing->dispatch('GET', '/server'));
        self::assertFalse($this->routing->dispatch('GET', '/'));
        self::assertSame([], RecordingController::$calls);
    }

    public function testAWrongMethodRunsNothing(): void
    {
        self::assertFalse($this->routing->dispatch('DELETE', '/servers/1'));
        self::assertFalse($this->routing->dispatch('POST', '/servers'));
        self::assertSame([], RecordingController::$calls);
    }

    public function testListsTheAllowedMethodsOfAKnownPath(): void
    {
        // Used for "405 Method Not Allowed" + the Allow header
        self::assertSame(['GET', 'HEAD', 'POST'], $this->routing->allowedMethods('/servers/1'));
        self::assertSame(['GET', 'HEAD'], $this->routing->allowedMethods('/servers?x=1'));
    }

    public function testAnUnknownPathHasNoAllowedMethods(): void
    {
        // Empty = 404 instead of 405
        self::assertSame([], $this->routing->allowedMethods('/nope'));
        self::assertSame([], $this->routing->allowedMethods('/servers/abc'));
    }

    public function testRefusesAControllerThatIsNotAnAppController(): void
    {
        $this->routing->get('/broken', \stdClass::class, 'index');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Invalid controller');

        $this->routing->dispatch('GET', '/broken');
    }
}
