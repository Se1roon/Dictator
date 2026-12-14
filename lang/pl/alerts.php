<?php

/**
 * Ustawienia alertów: strona, progi, włączone rodzaje e-maili i zdania budowane z nich na innych stronach.
 */
return [
    'alerts.threshold' => [
        'one' => '1 nieudane sprawdzenie',
        'few' => '{count} nieudane sprawdzenia z rzędu',
        'many' => '{count} nieudanych sprawdzeń z rzędu',
    ],
    'alerts.kinds.both' => 'Awarie i powroty',
    'alerts.kinds.down' => 'Tylko awarie',
    'alerts.kinds.recovery' => 'Tylko powroty',
    'alerts.kinds.off' => 'Wyłączone',
    'alerts.notify_after' => [
        'one' => 'Powiadom po pierwszym nieudanym sprawdzeniu.',
        'few' => 'Powiadom po {count} nieudanych sprawdzeniach z rzędu.',
        'many' => 'Powiadom po {count} nieudanych sprawdzeniach z rzędu.',
    ],
    'alerts.alert_after' => [
        'one' => 'Alert po pierwszym nieudanym sprawdzeniu.',
        'few' => 'Alert po {count} nieudanych sprawdzeniach z rzędu.',
        'many' => 'Alert po {count} nieudanych sprawdzeniach z rzędu.',
    ],
    'alerts.covered' => [
        'one' => 'Objęte: {covered} z {count} serwera',
        'few' => 'Objęte: {covered} z {count} serwerów',
        'many' => 'Objęte: {covered} z {count} serwerów',
    ],
    'alerts.send_test' => 'Wyślij testowy e-mail',
    'alerts.sending' => 'Wysyłanie…',

    'alerts.page.subtitle' => 'Dowiedz się, kiedy serwer przestaje działać. I kiedy wraca.',
    'alerts.page.email_notifications' => 'Powiadomienia e-mail',
    'alerts.page.defaults' => 'Domyślne ustawienia przestrzeni dla serwerów z włączonymi alertami e-mail.',
    'alerts.page.no_servers' => 'Brak serwerów',
    'alerts.page.recipient_title' => 'Odbiorca powiadomień',
    'alerts.page.recipient_text' => 'Wysyłaj alerty na skrzynkę zespołu.',
    'alerts.page.recipient_label' => 'E-mail odbiorcy',
    'alerts.page.recipient_hint' => 'Używany dla powiadomień o awariach i o powrotach.',
    'alerts.page.down_title' => 'Powiadomienia o awariach',
    'alerts.page.down_text' => 'Wyślij e-mail, gdy serwer przestanie odpowiadać po przekroczeniu progu błędów.',
    'alerts.page.threshold_title' => 'Próg błędów',
    'alerts.page.threshold_text' => 'Bez alertów po jednym nieudanym sprawdzeniu.',
    'alerts.page.threshold_label' => 'Powiadom po',
    'alerts.page.threshold_hint' => 'Serwer zostaje oznaczony jako niedostępny, a alert wysłany, po tylu nieudanych sprawdzeniach z rzędu.',
    'alerts.page.recovery_title' => 'Powiadomienia o powrocie',
    'alerts.page.recovery_text' => 'Wyślij e-mail, gdy tylko serwer znowu poprawnie odpowie.',
    'alerts.page.test_title' => 'Sprawdź dostarczanie',
    'alerts.page.test_text' => 'Wyślij testowe powiadomienie na {email}. Monitorowanie nie zostanie przerwane.',
    'alerts.page.applies_to_all' => 'Zmiany dotyczą wszystkich serwerów z włączonymi alertami e-mail.',
    'alerts.page.cancel' => 'Anuluj',
    'alerts.page.save' => 'Zapisz zmiany',
    'alerts.page.saving' => 'Zapisywanie…',

    'alerts.validation.recipient_required' => 'Wpisz adres, na który mają trafiać alerty.',
    'alerts.validation.recipient_invalid' => 'Wpisz poprawny adres e-mail.',
    'alerts.validation.threshold_required' => 'Wybierz, po ilu nieudanych sprawdzeniach wysłać alert.',

    'alerts.flash.saved' => 'Ustawienia alertów zapisane.',
    'alerts.flash.test_too_soon' => 'Testowy e-mail został właśnie wysłany. Odczekaj kilka sekund przed wysłaniem kolejnego.',
    'alerts.flash.test_sent' => 'Wysłano testowy e-mail na {email}.',
    'alerts.flash.test_failed' => 'Nie udało się wysłać testowego e-maila: {error}',
];
