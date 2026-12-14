<?php

/**
 * Incidents: the incidents page, banners, and how alert emails are doing.
 */
return [
    'incidents.ongoing' => 'Ongoing',
    'incidents.issue' => 'Issue',
    'incidents.server' => 'Server',
    'incidents.started' => 'Started',
    'incidents.started_today' => 'Started today',
    'incidents.duration' => 'Duration',
    'incidents.status' => 'Status',
    'incidents.email_alert' => 'Email alert',
    'incidents.newest_first' => 'Newest first',

    'incidents.closed.resolved' => 'Resolved',
    'incidents.closed.paused' => 'Monitoring paused',
    'incidents.closed.endpoint_changed' => 'Endpoint changed',

    'incidents.banner.ongoing' => 'Ongoing incident',
    'incidents.banner.is_down' => '{name} is down',
    'incidents.banner.since' => 'Since {time}',
    'incidents.banner.so_far' => '{duration} so far',
    'incidents.banner.email_sent' => 'Email alert delivered to {email}',
    'incidents.banner.email_sending' => 'Email alert being sent to {email}',
    'incidents.banner.email_failed' => 'Email alert to {email} failed',
    'incidents.banner.view' => 'View incident',

    'incidents.page.subtitle' => 'Track ongoing outages and review what happened.',
    'incidents.page.ongoing_one' => 'Ongoing incident',
    'incidents.page.ongoing_many' => 'Ongoing incidents',
    'incidents.page.across_servers' => [
        'one' => 'Across {count} monitored server',
        'other' => 'Across {count} monitored servers',
    ],
    'incidents.page.no_ongoing' => 'No ongoing incidents',
    'incidents.page.all_responding' => 'All monitored servers are responding.',
    'incidents.page.view_server' => 'View server',
    'incidents.page.resolved' => 'Resolved incidents',
    'incidents.page.search' => 'Search by server or issue',
    'incidents.page.filter' => 'Filter',
    'incidents.page.no_match' => 'No incidents match your search {range}.',
    'incidents.page.no_resolved' => 'No resolved incidents {range}.',
    'incidents.page.showing_most_recent' => 'Showing the {count} most recent incidents {range}',
    'incidents.page.showing_resolved' => [
        'one' => 'Showing {count} resolved incident {range}',
        'other' => 'Showing {count} resolved incidents {range}',
    ],
    'incidents.page.alerts_to' => 'Email alerts to {email} · {kinds}',

    'emails.state.down_delivered' => 'Down alert delivered',
    'emails.state.down_failed' => 'Down alert failed',
    'emails.state.down_retrying' => 'Down alert retrying',
    'emails.state.down_pending' => 'Down alert pending',
    'emails.state.recovery_delivered' => 'Recovery email delivered',
    'emails.state.recovery_failed' => 'Recovery email failed',
    'emails.state.recovery_retrying' => 'Recovery email retrying',
    'emails.state.recovery_pending' => 'Recovery email pending',

    'emails.summary.none' => 'None',
    'emails.summary.no_alert' => 'No email alert',
    'emails.summary.failed' => 'Email failed',
    'emails.summary.retrying' => 'Retrying…',
    'emails.summary.sending' => 'Sending…',
    'emails.summary.down_and_recovery' => 'Down & recovery',
    'emails.summary.down' => 'Down alert',
    'emails.summary.recovery' => 'Recovery email',
];
