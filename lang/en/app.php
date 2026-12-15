<?php

/**
 * The signed-in app shell (sidebar, navigation, top bar) and the admin page.
 */
return [
    'nav.main' => 'Main',
    'nav.breadcrumb' => 'Breadcrumb',
    'nav.workspace' => 'Workspace',
    'nav.administration' => 'Administration',
    'nav.overview' => 'Overview',
    'nav.incidents' => 'Incidents',
    'nav.alert_settings' => 'Alert settings',
    'nav.users' => 'Users',
    'nav.account' => 'Account',
    'nav.servers' => 'Servers',
    'nav.skip_to_content' => 'Skip to content',
    'nav.sign_out' => 'Sign out',
    'nav.workspace_owner' => 'Workspace owner',
    'nav.ongoing' => ['one' => '{count} ongoing', 'other' => '{count} ongoing'],

    'roles.user' => 'User',
    'roles.admin' => 'Administrator',

    'admin.users.title' => 'Users',
    'admin.users.subtitle' => 'Every account and the servers it monitors. Visible to administrators only.',
    'admin.users.stat_accounts' => 'Accounts',
    'admin.users.administrators' => ['one' => '{count} administrator', 'other' => '{count} administrators'],
    'admin.users.stat_servers' => 'Monitored servers',
    'admin.users.across_accounts' => 'Across all accounts',
    'admin.users.stat_down' => 'Down right now',
    'admin.users.not_counting_paused' => 'Not counting paused servers',
    'admin.users.all_clear' => 'All clear',
    'admin.users.all_accounts' => 'All accounts',
    'admin.users.col_account' => 'Account',
    'admin.users.col_role' => 'Role',
    'admin.users.col_servers' => 'Servers',
    'admin.users.col_joined' => 'Joined',
    'admin.users.col_last_sign_in' => 'Last sign-in',
    'admin.users.you' => '(you)',
    'admin.users.no_servers' => 'No servers yet',
    'admin.users.never' => 'Never',
    'admin.users.oldest_first' => 'Oldest account first',
    'admin.users.read_only' => 'Read-only · servers can only be changed by their owners',
    
    'admin.cleanup.never' => 'The daily cleanup of expired data hasn’t run yet.',
    'admin.cleanup.last' => ['one' => 'Daily cleanup ran {ago}: {count} expired item removed.', 'other' => 'Daily cleanup ran {ago}: {count} expired items removed.'],
    'admin.cleanup.failed' => 'Daily cleanup ran {ago} with errors. Details: docker compose logs cron',
];
