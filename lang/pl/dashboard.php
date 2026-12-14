<?php

/**
 * Strona przeglądu (dashboard).
 */
return [
    'dashboard.title' => 'Przegląd infrastruktury',
    'dashboard.subtitle' => 'Twoje systemy w jednym miejscu. Bez zgadywania.',
    'dashboard.empty_text' => 'Dodaj pierwszy serwer, aby monitorować jego status, dostępność i czas odpowiedzi.',

    'dashboard.count_operational' => ['one' => '{count} sprawny', 'few' => '{count} sprawne', 'many' => '{count} sprawnych'],
    'dashboard.count_pending' => ['one' => '{count} oczekuje', 'few' => '{count} oczekują', 'many' => '{count} oczekuje'],
    'dashboard.average_uptime' => 'Średnia dostępność',
    'dashboard.across_all_servers' => 'Wszystkie serwery · {range}',
    'dashboard.average_response' => 'Średni czas odpowiedzi',
    'dashboard.responding' => [
        'one' => 'Ostatnie sprawdzenie · odpowiada {count} serwer',
        'few' => 'Ostatnie sprawdzenie · odpowiadają {count} serwery',
        'many' => 'Ostatnie sprawdzenie · odpowiada {count} serwerów',
    ],
    'dashboard.open_incidents' => 'Otwarte incydenty',
    'dashboard.longest_ongoing' => 'Najdłuższy: {name} · trwa {duration}',
    'dashboard.ongoing_for' => '{name} · trwa {duration}',

    'dashboard.show' => 'Pokaż',
    'dashboard.down_filter' => 'Niedostępne ({count})',
    'dashboard.search' => 'Szukaj po nazwie lub adresie',
    'dashboard.search_button' => 'Szukaj',
    'dashboard.col_uptime' => 'Dostępność / {range}',
    'dashboard.col_response' => 'Odpowiedź',
    'dashboard.col_alerts' => 'Alerty',
    'dashboard.col_details' => 'Szczegóły',
    'dashboard.no_match' => 'Żaden serwer nie pasuje do „{search}”.',
    'dashboard.none_down' => 'Żaden serwer nie jest teraz niedostępny.',
    'dashboard.show_all' => 'Pokaż wszystkie serwery',
    'dashboard.uptime_bars_label' => [
        'one' => '{uptime} dostępności, {count} okres z przerwą',
        'few' => '{uptime} dostępności, {count} okresy z przerwami',
        'many' => '{uptime} dostępności, {count} okresów z przerwami',
    ],
    'dashboard.alerts_on' => 'Wł.',
    'dashboard.alerts_off' => 'Wył.',
    'dashboard.view_server' => 'Zobacz {name}',
    'dashboard.showing_all' => [
        'one' => 'Pokazano {count} serwer',
        'few' => 'Pokazano wszystkie {count} serwery',
        'many' => 'Pokazano wszystkie {count} serwerów',
    ],
    'dashboard.showing_some' => [
        'one' => 'Pokazano {shown} z {count} serwera',
        'few' => 'Pokazano {shown} z {count} serwerów',
        'many' => 'Pokazano {shown} z {count} serwerów',
    ],
    'dashboard.auto_refresh' => 'Odświeżanie co 60 s · Aktualizacja {time} UTC',

    'dashboard.recent_activity' => 'Ostatnie zdarzenia',
    'dashboard.all_incidents' => 'Wszystkie incydenty',
    'dashboard.no_activity' => 'Brak incydentów. Awarie i powroty pojawią się tutaj.',
    'dashboard.activity.went_down' => '{name} przestał działać',
    'dashboard.activity.ongoing' => '{cause} · trwa {duration}',
    'dashboard.activity.recovered' => '{name} znowu działa',
    'dashboard.activity.resolved_after' => '{cause} · rozwiązany po {duration}',
    'dashboard.activity.closed' => '{name}: incydent zamknięty',
    'dashboard.activity.closed_after' => '{reason} · po {duration}',

    'dashboard.alerts_card_on' => 'Alerty e-mail są włączone',
    'dashboard.alerts_card_off' => 'Alerty e-mail są wyłączone',
    'dashboard.manage' => 'Zarządzaj',
    'dashboard.kinds.both' => 'Alerty o awariach i powrotach',
    'dashboard.kinds.down' => 'Tylko alerty o awariach',
    'dashboard.kinds.recovery' => 'Tylko e-maile o powrotach',
    'dashboard.kinds.off' => 'Bez alertów e-mail',
];
