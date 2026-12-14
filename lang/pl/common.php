<?php

/**
 * Wspólne teksty: formaty, jednostki, typowe przyciski.
 */
return [
    'app.name' => 'Dictator',
    'app.page_title' => 'Dictator | {page}',
    'app.page_title_error' => 'Dictator | Błąd',

    'date.months_short' => ['sty', 'lut', 'mar', 'kwi', 'maj', 'cze', 'lip', 'sie', 'wrz', 'paź', 'lis', 'gru'],
    'date.format.date' => '{day} {month} {year}',
    'date.format.month_day' => '{day} {month}',
    'date.format.month_day_time' => '{day} {month}, {time}',
    'date.format.chart_point' => '{day} {month} · {time}',

    'number.decimal' => ',',
    'number.thousands' => "\u{00A0}", // non-breaking space: "1 234" never splits across lines

    'time.just_now' => 'przed chwilą',
    'time.seconds_ago' => '{n} s temu',
    'time.minutes_ago' => '{n} min temu',
    'time.hours_ago' => '{n} godz. temu',
    'time.days_ago' => '{n} d. temu',

    'duration.s' => '{n} s',
    'duration.m' => '{n} min',
    'duration.h' => '{n} godz.',
    'duration.d' => '{n} d.',

    'checks.connected' => 'Połączono',
    'checks.error.could_not_resolve_host' => 'Nie znaleziono hosta (DNS)',
    'checks.error.connection_refused' => 'Połączenie odrzucone',
    'checks.error.host_unreachable' => 'Host nieosiągalny',
    'checks.error.network_unreachable' => 'Sieć nieosiągalna',
    'checks.error.could_not_connect' => 'Nie udało się połączyć',
    'checks.error.connection_timeout' => 'Przekroczono czas połączenia',
    'checks.error.tls_handshake_failed' => 'Błąd nawiązywania połączenia TLS',
    'checks.error.too_many_redirects' => 'Zbyt wiele przekierowań',
    'checks.error.empty_reply_from_server' => 'Pusta odpowiedź serwera',
    'checks.error.connection_reset' => 'Połączenie zerwane',
    'checks.error.tls_certificate_error' => 'Błąd certyfikatu TLS',
    'checks.error.check_failed' => 'Sprawdzenie nie powiodło się',
    'checks.error.failed_with' => 'Sprawdzenie nie powiodło się: {details}',

    'http.400' => 'Błędne żądanie',
    'http.401' => 'Brak uwierzytelnienia',
    'http.403' => 'Brak dostępu',
    'http.404' => 'Nie znaleziono',
    'http.405' => 'Niedozwolona metoda',
    'http.408' => 'Przekroczono czas żądania',
    'http.410' => 'Zasób usunięty',
    'http.429' => 'Zbyt wiele żądań',
    'http.500' => 'Wewnętrzny błąd serwera',
    'http.501' => 'Nie zaimplementowano',
    'http.502' => 'Błędna brama',
    'http.503' => 'Usługa niedostępna',
    'http.504' => 'Przekroczono czas bramy',

    'theme.to_dark' => 'Włącz ciemny motyw',
    'theme.to_light' => 'Włącz jasny motyw',
    'password.show' => 'Pokaż hasło',
    'password.hide' => 'Ukryj hasło',

    'language.label' => 'Język',
    'language.switch_to' => 'Zmień język na: {language}',

    'session.expired' => 'Sesja wygasła. Spróbuj ponownie.',
    'form.check_fields' => 'Popraw zaznaczone pola.',
    
    // Teksty pokazywane przez skrypty (views/_scriptMessages)
    'script.network_error' => 'Brak połączenia z serwerem. Sprawdź połączenie i spróbuj ponownie.',
    'script.server_error' => 'Coś poszło nie tak po naszej stronie. Spróbuj ponownie.',
    'script.status_changed' => 'Status tego serwera zmienił się od załadowania strony.',
    'script.reload' => 'Odśwież',
    'script.dismiss' => 'Zamknij',
    'script.required' => 'Wypełnij to pole.',
    'script.invalid' => 'Sprawdź tę wartość.',
];
