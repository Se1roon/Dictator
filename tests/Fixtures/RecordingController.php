<?php

declare(strict_types=1);

namespace Dictator\Tests\Fixtures;

use AppController;

/**
 * Stands in for a real controller in routing tests: records which action ran with which parameters.
 */
final class RecordingController extends AppController
{
    /** @var list<array{string, array<string, mixed>}> */
    public static array $calls = [];

    public function index(): void
    {
        self::$calls[] = ['index', []];
    }

    public function show(int $id): void
    {
        self::$calls[] = ['show', ['id' => $id]];
    }

    public function update(int $id): void
    {
        self::$calls[] = ['update', ['id' => $id]];
    }
}
