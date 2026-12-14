<?php

/**
 * The overview page (dashboard).
 */
return [
    'dashboard.title' => 'Infrastructure overview',
    'dashboard.subtitle' => 'Your systems at a glance. Nothing left to guesswork.',
    'dashboard.empty_text' => 'Add your first server to start monitoring its status, uptime and response time.',

    'dashboard.count_operational' => ['one' => '{count} operational', 'other' => '{count} operational'],
    'dashboard.count_pending' => ['one' => '{count} pending', 'other' => '{count} pending'],
    'dashboard.average_uptime' => 'Average uptime',
    'dashboard.across_all_servers' => 'Across all servers · {range}',
    'dashboard.average_response' => 'Average response',
    'dashboard.responding' => [
        'one' => 'Latest check · {count} responding server',
        'other' => 'Latest check · {count} responding servers',
    ],
    'dashboard.open_incidents' => 'Open incidents',
    'dashboard.longest_ongoing' => 'Longest: {name} · ongoing for {duration}',
    'dashboard.ongoing_for' => '{name} · ongoing for {duration}',

    'dashboard.show' => 'Show',
    'dashboard.down_filter' => 'Down ({count})',
    'dashboard.search' => 'Search by name or endpoint',
    'dashboard.search_button' => 'Search',
    'dashboard.col_uptime' => 'Uptime / {range}',
    'dashboard.col_response' => 'Response',
    'dashboard.col_alerts' => 'Alerts',
    'dashboard.col_details' => 'Details',
    'dashboard.no_match' => 'No servers match “{search}”.',
    'dashboard.none_down' => 'No servers are down right now.',
    'dashboard.show_all' => 'Show all servers',
    'dashboard.uptime_bars_label' => [
        'one' => '{uptime} uptime, {count} period with downtime',
        'other' => '{uptime} uptime, {count} periods with downtime',
    ],
    'dashboard.alerts_on' => 'On',
    'dashboard.alerts_off' => 'Off',
    'dashboard.view_server' => 'View {name}',
    'dashboard.showing_all' => ['one' => 'Showing all {count} server', 'other' => 'Showing all {count} servers'],
    'dashboard.showing_some' => ['one' => 'Showing {shown} of {count} server', 'other' => 'Showing {shown} of {count} servers'],
    'dashboard.auto_refresh' => 'Auto-refresh every 60s · Updated {time} UTC',

    'dashboard.recent_activity' => 'Recent activity',
    'dashboard.all_incidents' => 'All incidents',
    'dashboard.no_activity' => 'No incidents yet. Outages and recoveries will show up here.',
    'dashboard.activity.went_down' => '{name} went down',
    'dashboard.activity.ongoing' => '{cause} · ongoing for {duration}',
    'dashboard.activity.recovered' => '{name} recovered',
    'dashboard.activity.resolved_after' => '{cause} · Resolved after {duration}',
    'dashboard.activity.closed' => '{name}: incident closed',
    'dashboard.activity.closed_after' => '{reason} · after {duration}',

    'dashboard.alerts_card_on' => 'Email alerts are on',
    'dashboard.alerts_card_off' => 'Email alerts are off',
    'dashboard.manage' => 'Manage',
    'dashboard.kinds.both' => 'Down & recovery alerts',
    'dashboard.kinds.down' => 'Down only alerts',
    'dashboard.kinds.recovery' => 'Recovery only alerts',
    'dashboard.kinds.off' => 'No alert emails',
];
