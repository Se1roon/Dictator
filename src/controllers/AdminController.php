<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';
require_once dirname(__DIR__) . '/repositories/UserRepository.php';
require_once dirname(__DIR__) . '/repositories/ServerRepository.php';
require_once dirname(__DIR__) . '/repositories/CleanupRunRepository.php';

/**
 * Pages for administrators only:
 *   GET /admin/users   every account and the servers it monitors (read-only)
 */
final class AdminController extends AppController
{
    public function users(): void
    {
        $this->requireAdmin();

        $accounts = UserRepository::getInstance()->overview();
        $servers = ServerRepository::getInstance()->allGroupedByUser();

        $this->renderApp('admin/users', [
            'pageTitle' => t('app.page_title', ['page' => t('nav.users')]),
            'activeNav' => 'admin-users',
            'breadcrumbs' => [t('nav.administration'), t('nav.users')],
            'accounts' => $accounts,
            'serversByUser' => $servers,
            'lastCleanup' => CleanupRunRepository::getInstance()->latest(), ## ? The daily job (bin/cleanup.php)
            'totals' => [
                'accounts' => count($accounts),
                'admins' => count(array_filter($accounts, static fn (UserOverview $a): bool => $a->role === Role::Admin)),
                'servers' => array_sum(array_map(static fn (UserOverview $a): int => $a->serverCount, $accounts)),
                'down' => array_sum(array_map(static fn (UserOverview $a): int => $a->downCount, $accounts)),
            ],
        ]);
    }
}
