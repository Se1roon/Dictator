<?php

/**
 * Incydenty: strona incydentów, banery i stan e-maili z alertami.
 */
return [
    'incidents.ongoing' => 'Trwa',
    'incidents.issue' => 'Problem',
    'incidents.server' => 'Serwer',
    'incidents.started' => 'Początek',
    'incidents.started_today' => 'Początek dziś',
    'incidents.duration' => 'Czas trwania',
    'incidents.status' => 'Status',
    'incidents.email_alert' => 'Alert e-mail',
    'incidents.newest_first' => 'Od najnowszych',

    'incidents.closed.resolved' => 'Rozwiązany',
    'incidents.closed.paused' => 'Monitorowanie wstrzymane',
    'incidents.closed.endpoint_changed' => 'Zmieniono adres',

    'incidents.banner.ongoing' => 'Trwający incydent',
    'incidents.banner.is_down' => '{name} nie działa',
    'incidents.banner.since' => 'Od {time}',
    'incidents.banner.so_far' => 'trwa już {duration}',
    'incidents.banner.email_sent' => 'Alert dostarczony na {email}',
    'incidents.banner.email_sending' => 'Alert jest wysyłany na {email}',
    'incidents.banner.email_failed' => 'Nie udało się wysłać alertu na {email}',
    'incidents.banner.view' => 'Zobacz incydent',

    'incidents.page.subtitle' => 'Śledź trwające awarie i sprawdzaj, co się wydarzyło.',
    'incidents.page.ongoing_one' => 'Trwający incydent',
    'incidents.page.ongoing_many' => 'Trwające incydenty',
    'incidents.page.across_servers' => [
        'one' => 'Spośród {count} monitorowanego serwera',
        'few' => 'Spośród {count} monitorowanych serwerów',
        'many' => 'Spośród {count} monitorowanych serwerów',
    ],
    'incidents.page.no_ongoing' => 'Brak trwających incydentów',
    'incidents.page.all_responding' => 'Wszystkie monitorowane serwery odpowiadają.',
    'incidents.page.view_server' => 'Zobacz serwer',
    'incidents.page.resolved' => 'Rozwiązane incydenty',
    'incidents.page.search' => 'Szukaj po serwerze lub problemie',
    'incidents.page.filter' => 'Filtruj',
    'incidents.page.no_match' => 'Żaden incydent nie pasuje do wyszukiwania {range}.',
    'incidents.page.no_resolved' => 'Brak rozwiązanych incydentów {range}.',
    'incidents.page.showing_most_recent' => 'Pokazano {count} najnowszych incydentów {range}',
    'incidents.page.showing_resolved' => [
        'one' => 'Pokazano {count} rozwiązany incydent {range}',
        'few' => 'Pokazano {count} rozwiązane incydenty {range}',
        'many' => 'Pokazano {count} rozwiązanych incydentów {range}',
    ],
    'incidents.page.alerts_to' => 'Alerty e-mail na {email} · {kinds}',

    'emails.state.down_delivered' => 'Alert o awarii dostarczony',
    'emails.state.down_failed' => 'Alert o awarii nie wysłany',
    'emails.state.down_retrying' => 'Alert o awarii: ponawianie',
    'emails.state.down_pending' => 'Alert o awarii czeka na wysłanie',
    'emails.state.recovery_delivered' => 'E-mail o powrocie dostarczony',
    'emails.state.recovery_failed' => 'E-mail o powrocie nie wysłany',
    'emails.state.recovery_retrying' => 'E-mail o powrocie: ponawianie',
    'emails.state.recovery_pending' => 'E-mail o powrocie czeka na wysłanie',

    'emails.summary.none' => 'Brak',
    'emails.summary.no_alert' => 'Bez alertu e-mail',
    'emails.summary.failed' => 'Błąd wysyłki',
    'emails.summary.retrying' => 'Ponawianie…',
    'emails.summary.sending' => 'Wysyłanie…',
    'emails.summary.down_and_recovery' => 'Awaria i powrót',
    'emails.summary.down' => 'Alert o awarii',
    'emails.summary.recovery' => 'E-mail o powrocie',
];
