<?php

declare(strict_types=1);

/**
 * Gives an account the administrator role (or takes it away). There is no sign-up form for
 * admins on purpose: only someone with access to the server can make one.
 *
 *   docker compose exec php php bin/make-admin.php you@example.com
 *   docker compose exec php php bin/make-admin.php you@example.com --revoke
 *
 * The change applies on the account's next page load (the role is read from the database every time).
 */

require_once dirname(__DIR__) . '/src/core/ErrorHandler.php';
require_once dirname(__DIR__) . '/src/core/SecurityLog.php';
require_once dirname(__DIR__) . '/src/repositories/UserRepository.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

ErrorHandler::register(debug: false);

$arguments = array_slice($argv, 1);
$revoke = in_array('--revoke', $arguments, true);
$emails = array_values(array_filter($arguments, static fn (string $a): bool => !str_starts_with($a, '--')));

if (count($emails) !== 1) {
    fwrite(STDERR, "Usage: php bin/make-admin.php <account email> [--revoke]\n");
    exit(1);
}

$users = UserRepository::getInstance();
$user = $users->findByEmail($emails[0]);

if ($user === null) {
    fwrite(STDERR, "No account with the email {$emails[0]}. Register it first.\n");
    exit(1);
}

$role = $revoke ? Role::User : Role::Admin;

if ($user->role === $role) {
    echo "{$user->email} is already: {$role->label()}. Nothing changed.\n";
    exit(0);
}

$users->setRole($user->id, $role);
SecurityLog::event('role_changed', ['user_id' => $user->id, 'email' => $user->email, 'role' => $role->value, 'by' => 'cli']);

echo "{$user->email} is now: {$role->label()}.\n";
