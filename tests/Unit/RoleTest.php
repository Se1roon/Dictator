<?php

declare(strict_types=1);

namespace Dictator\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Role;
use User;
use UserOverview;
use ValueError;

/**
 * Roles as they come from the database: users.role -> Role -> User::isAdmin().
 */
final class RoleTest extends TestCase
{
    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed> a users row as UserRepository selects it
     */
    private static function row(array $overrides = []): array
    {
        return $overrides + [
            'id' => '5',
            'name' => 'Jan Kowalski',
            'email' => 'jan@example.com',
            'password_changed_at' => null,
            'role' => 'user',
        ];
    }

    public function testAnOrdinaryAccountIsNotAnAdmin(): void
    {
        $user = User::fromRow(self::row());

        self::assertSame(Role::User, $user->role);
        self::assertFalse($user->isAdmin());
    }

    public function testTheAdminRoleIsReadFromTheRow(): void
    {
        $user = User::fromRow(self::row(['role' => 'admin']));

        self::assertSame(Role::Admin, $user->role);
        self::assertTrue($user->isAdmin());
    }

    public function testAUserBuiltWithoutARoleIsAnOrdinaryUser(): void
    {
        // e.g. created in code: no admin rights unless explicitly given
        self::assertFalse((new User(1, 'Jan', 'jan@example.com'))->isAdmin());
    }

    public function testAnUnknownRoleIsRejectedInsteadOfGuessed(): void
    {
        $this->expectException(ValueError::class);

        User::fromRow(self::row(['role' => 'superuser']));
    }

    public function testRoleNamesMatchTheDatabaseConstraint(): void
    {
        // migrations/0010_add_user_roles.sql: CHECK (role IN ('user', 'admin'))
        self::assertSame(['user', 'admin'], array_map(static fn (Role $r): string => $r->value, Role::cases()));
        self::assertSame('Administrator', Role::Admin->label());
        self::assertSame('User', Role::User->label());
    }

    public function testOverviewRowBecomesATypedAccountSummary(): void
    {
        $overview = UserOverview::fromRow([
            'id' => '9',
            'name' => 'Ola Nowak',
            'email' => 'ola@example.com',
            'role' => 'admin',
            'created_at' => '2026-11-02 08:15:00+00',
            'last_login_at' => null,
            'server_count' => '4',
            'down_count' => '1',
            'paused_count' => '2',
        ]);

        self::assertSame(9, $overview->id);
        self::assertSame(Role::Admin, $overview->role);
        self::assertEquals(new DateTimeImmutable('2026-11-02 08:15:00+00'), $overview->joinedAt);
        self::assertNull($overview->lastLoginAt);
        self::assertSame([4, 1, 2], [$overview->serverCount, $overview->downCount, $overview->pausedCount]);
    }
}
