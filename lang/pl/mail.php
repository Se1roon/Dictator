<?php

/**
 * Tematy i treści e-maili (zwykły tekst).
 */
return [
    'mail.signature' => 'Dictator – monitoring dostępności',
    'mail.alert_settings' => 'Zmień ustawienia alertów: {url}',
    'mail.hi' => 'Cześć {name},',
    'mail.view_incident' => 'Zobacz incydent: {url}',

    'mail.label.endpoint' => 'Adres',
    'mail.label.problem' => 'Problem',
    'mail.label.down_since' => 'Niedostępny od',
    'mail.label.problem_was' => 'Problem',
    'mail.label.down_from' => 'Awaria od',
    'mail.label.back_at' => 'Powrót',
    'mail.label.downtime' => 'Czas awarii',
    'mail.label.down_alerts' => 'Alerty o awariach',
    'mail.label.recovery_emails' => 'E-maile o powrotach',

    'mail.down.subject' => '[Dictator] {name} NIE DZIAŁA',
    'mail.down.intro' => '{name} nie działa.',
    'mail.down.since' => '{time} (po {failures})',
    'mail.down.failures' => [
        'one' => 'pierwszym nieudanym sprawdzeniu',
        'few' => '{count} nieudanych sprawdzeniach z rzędu',
        'many' => '{count} nieudanych sprawdzeniach z rzędu',
    ],
    'mail.down.next' => 'Kiedy serwer wróci, wyślemy kolejnego e-maila.',

    'mail.recovery.subject' => '[Dictator] {name} znowu działa',
    'mail.recovery.intro' => '{name} znowu odpowiada.',

    'mail.test.subject' => '[Dictator] Testowy e-mail',
    'mail.test.intro' => 'To jest testowy e-mail z Dictatora. Tutaj będą trafiać alerty.',
    'mail.test.down_on' => [
        'one' => 'włączone, po 1 nieudanym sprawdzeniu',
        'few' => 'włączone, po {count} nieudanych sprawdzeniach z rzędu',
        'many' => 'włączone, po {count} nieudanych sprawdzeniach z rzędu',
    ],
    'mail.test.on' => 'włączone',
    'mail.test.off' => 'wyłączone',

    'mail.welcome.subject' => '[Dictator] Twoje konto jest gotowe',
    'mail.welcome.ready' => 'Twoje konto w Dictatorze ({email}) jest gotowe. Zaloguj się tutaj:',
    'mail.welcome.not_you' => 'Jeśli to nie Ty zakładałeś konto, ktoś użył Twojego adresu. Możesz przejąć konto,',
    'mail.welcome.take_over' => 'ustawiając nowe hasło: {url}',

    'mail.exists.subject' => '[Dictator] Masz już konto',
    'mail.exists.attempt' => 'Ktoś, mamy nadzieję że Ty, próbował założyć konto w Dictatorze na adres {email}.',
    'mail.exists.nothing_changed' => 'Ten adres ma już konto, więc niczego nie utworzono ani nie zmieniono.',
    'mail.exists.sign_in' => 'Zaloguj się: {url}',
    'mail.exists.forgot' => 'Nie pamiętasz hasła? {url}',
    'mail.exists.ignore' => 'Jeśli to nie Ty, zignoruj tę wiadomość. Konto i hasło pozostają bez zmian.',

    'mail.reset.subject' => '[Dictator] Zmiana hasła',
    'mail.reset.requested' => 'Ktoś, mamy nadzieję że Ty, poprosił o zmianę hasła do konta w Dictatorze ({email}).',
    'mail.reset.choose' => 'Ustaw nowe hasło tutaj. Link działa jeden raz i wygasa po {minutes} minutach:',
    'mail.reset.ignore' => 'Jeśli to nie Ty, zignoruj tę wiadomość. Hasło pozostaje bez zmian.',

    'mail.changed.subject' => '[Dictator] Hasło zostało zmienione',
    'mail.changed.changed' => 'Hasło do Twojego konta w Dictatorze ({email}) zostało właśnie zmienione,',
    'mail.changed.signed_out' => 'a wszystkie inne sesje na tym koncie zakończone.',
    'mail.changed.not_you' => 'Jeśli to nie Ty, od razu zmień hasło: {url}',
];
