<?php

/**
 * Powłoka aplikacji po zalogowaniu (pasek boczny, nawigacja, górny pasek) i strona administratora.
 */
return [
    'nav.main' => 'Główna',
    'nav.breadcrumb' => 'Ścieżka',
    'nav.workspace' => 'Przestrzeń',
    'nav.administration' => 'Administracja',
    'nav.overview' => 'Przegląd',
    'nav.incidents' => 'Incydenty',
    'nav.alert_settings' => 'Alerty',
    'nav.users' => 'Użytkownicy',
    'nav.account' => 'Konto',
    'nav.servers' => 'Serwery',
    'nav.skip_to_content' => 'Przejdź do treści',
    'nav.sign_out' => 'Wyloguj się',
    'nav.workspace_owner' => 'Właściciel',
    'nav.ongoing' => ['one' => '{count} trwający', 'few' => '{count} trwające', 'many' => '{count} trwających'],

    'roles.user' => 'Użytkownik',
    'roles.admin' => 'Administrator',

    'admin.users.title' => 'Użytkownicy',
    'admin.users.subtitle' => 'Wszystkie konta i monitorowane przez nie serwery. Widoczne tylko dla administratorów.',
    'admin.users.stat_accounts' => 'Konta',
    'admin.users.administrators' => ['one' => '{count} administrator', 'few' => '{count} administratorów', 'many' => '{count} administratorów'],
    'admin.users.stat_servers' => 'Monitorowane serwery',
    'admin.users.across_accounts' => 'Na wszystkich kontach',
    'admin.users.stat_down' => 'Niedostępne teraz',
    'admin.users.not_counting_paused' => 'Bez wstrzymanych serwerów',
    'admin.users.all_clear' => 'Wszystko działa',
    'admin.users.all_accounts' => 'Wszystkie konta',
    'admin.users.col_account' => 'Konto',
    'admin.users.col_role' => 'Rola',
    'admin.users.col_servers' => 'Serwery',
    'admin.users.col_joined' => 'Dołączył(a)',
    'admin.users.col_last_sign_in' => 'Ostatnie logowanie',
    'admin.users.you' => '(Ty)',
    'admin.users.no_servers' => 'Brak serwerów',
    'admin.users.never' => 'Nigdy',
    'admin.users.oldest_first' => 'Od najstarszego konta',
    'admin.users.read_only' => 'Tylko do odczytu · serwery może zmieniać tylko ich właściciel',
    
    'admin.cleanup.never' => 'Codzienne czyszczenie nieaktualnych danych jeszcze się nie uruchomiło.',
    'admin.cleanup.last' => ['one' => 'Codzienne czyszczenie {ago}: usunięto {count} nieaktualny element.', 'few' => 'Codzienne czyszczenie {ago}: usunięto {count} nieaktualne elementy.', 'many' => 'Codzienne czyszczenie {ago}: usunięto {count} nieaktualnych elementów.'],
    'admin.cleanup.failed' => 'Codzienne czyszczenie {ago} zakończyło się błędami. Szczegóły: docker compose logs cron',
];
