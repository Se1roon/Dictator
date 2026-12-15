# Dictator — monitor dostępności serwerów

Dictator pilnuje Twoich serwerów: co kilkadziesiąt sekund sprawdza wskazane adresy HTTP, HTTPS i TCP, zapisuje czasy odpowiedzi, otwiera incydent, gdy serwer przestaje działać, i wysyła e-mail o awarii i o powrocie.

**Szybki start:** `cp .env.example .env`, `docker compose up -d --build`, `docker compose exec php php bin/import-sql.php --replace`, a potem https://localhost:8443 i [konto demonstracyjne](#konta-demonstracyjne).

## Spis treści

1. [Autorzy i zakres odpowiedzialności](#autorzy-i-zakres-odpowiedzialności)
2. [Opis problemu i główne funkcje](#opis-problemu-i-główne-funkcje)
3. [Zrzuty ekranu](#zrzuty-ekranu)
4. [Architektura](#architektura)
5. [Diagram ERD bazy danych](#diagram-erd-bazy-danych)
6. [Routing / endpointy](#routing--endpointy)
7. [Uruchomienie przez Docker](#uruchomienie-przez-docker)
8. [Zmienne środowiskowe](#zmienne-środowiskowe)
9. [Import bazy i dane demonstracyjne](#import-bazy-i-dane-demonstracyjne)
10. [Testy](#testy)
11. [Raport WCAG](#raport-wcag)
12. [Security Bingo](#security-bingo)
13. [Zadanie CRON i wysyłka e-mail](#zadanie-cron-i-wysyłka-e-mail)
14. [Deploy](#deploy)

## Autorzy i zakres odpowiedzialności

| Autor | Zakres odpowiedzialności |
|---|---|
| Se1roon | całość projektu: backend (PHP), frontend (HTML, CSS, JavaScript), baza danych i migracje, Docker, testy, dokumentacja |

## Opis problemu i główne funkcje

**Problem.** O awarii własnego serwisu najczęściej dowiadujemy się od użytkowników — za późno. Do tego, kiedy już wiadomo, że coś nie działa, trudno odpowiedzieć, od kiedy, jak często to się zdarza i czy odpowiedzi nie robią się coraz wolniejsze. Dictator regularnie sprawdza wskazane adresy, zapisuje każdy wynik, sam zauważa awarię i powrót, powiadamia e-mailem i pokazuje historię na wykresach.

**Główne funkcje:**

- **Monitorowanie** adresów HTTP, HTTPS i TCP co 30 s, 1, 5, 10 lub 30 min. Osobny proces (worker) sprawdza wiele serwerów równolegle, a każdy wynik trafia do historii.
- **Incydenty:** serwer jest „niedostępny” dopiero po kilku nieudanych sprawdzeniach z rzędu (próg do ustawienia), wtedy otwiera się incydent; pierwsze udane sprawdzenie go zamyka.
- **Alerty e-mail** o awarii i o powrocie, w języku odbiorcy, z ponawianiem nieudanych wysyłek; testowy e-mail jednym kliknięciem.
- **Przegląd** wszystkich serwerów: statystyki, paski dostępności z 30 dni, wykresy czasów odpowiedzi, filtrowanie i wyszukiwanie, odświeżanie co 60 s.
- **Strona serwera:** wykres czasu odpowiedzi (24 h / 7 dni / 30 dni), dostępność, łączny czas awarii, incydenty, historia sprawdzeń z filtrami (90 dni), status odświeżany na żywo (Fetch API).
- **Konta:** rejestracja, logowanie z „Zapamiętaj mnie”, reset hasła e-mailem, zdjęcie profilowe; dwie role — użytkownik i administrator (lista wszystkich kont i ich serwerów).
- **Interfejs** po polsku i angielsku, tryb jasny i ciemny, wersja na telefon, tablet i komputer.
- **Codzienne zadanie CRON** czyszczące nieaktualne dane.

**Przepływ aplikacji:** rejestracja (albo [konto demonstracyjne](#konta-demonstracyjne)) → dodanie serwera („Dodaj serwer”: nazwa, adres, protokół, częstotliwość) → worker sprawdza go co ustawiony czas → na przeglądzie i stronie serwera widać status, czasy odpowiedzi i dostępność → gdy serwer przestaje odpowiadać: incydent, baner na przeglądzie i e-mail → po powrocie incydent się zamyka i przychodzi e-mail o powrocie → historia zostaje na wykresach i liście incydentów.

| Warstwa | Technologie |
|---|---|
| Backend | PHP 8.3 (obiektowo, bez frameworka), Composer (tylko PHPUnit) |
| Frontend | HTML (widoki PHP), CSS, JavaScript (moduły ES, Fetch API) |
| Serwer HTTP | Nginx (HTTPS) + PHP-FPM |
| Baza danych | PostgreSQL 17 |
| Poczta | własny klient SMTP, w developmencie Mailpit |
| Konteneryzacja | Docker Compose |
| Testy | PHPUnit 12, test runner Node.js (reguły walidacji JS), testy end-to-end (bash + curl, przeglądarka przez DevTools) |

## Zrzuty ekranu

Zrzuty działającej aplikacji z [danymi demonstracyjnymi](#import-bazy-i-dane-demonstracyjne) (`database/dictator.sql`): konto użytkownika po polsku, konto administratora po angielsku. Pliki: `docs/screenshots/`.

### Komputer (1280 px)

| | |
|---|---|
| ![Logowanie](docs/screenshots/web-01-login.webp) **Logowanie** — przełącznik języka i motywu, link do rejestracji i resetu hasła | ![Przegląd](docs/screenshots/web-02-overview.webp) **Przegląd** — trwająca awaria na banerze, statystyki, serwery z paskami dostępności i wykresami, ostatnie zdarzenia |
| ![Strona serwera](docs/screenshots/web-03-server.webp) **Strona serwera** — wykres czasu odpowiedzi z 7 dni, historia dostępności, ostatni incydent z osią czasu i wysłanymi e-mailami, przełącznik alertów | ![Incydenty](docs/screenshots/web-04-incidents.webp) **Incydenty** — trwające i zakończone, filtry, wyszukiwanie |
| ![Alerty](docs/screenshots/web-05-alert-settings.webp) **Ustawienia alertów** — odbiorca, rodzaje powiadomień, próg, testowy e-mail | ![Użytkownicy](docs/screenshots/web-06-admin-users.webp) **Użytkownicy** (tylko administrator) — wszystkie konta i ich serwery |
| ![Konto](docs/screenshots/web-07-account.webp) **Konto** — zdjęcie profilowe i dane konta | ![Tryb ciemny](docs/screenshots/web-08-overview-dark.webp) **Tryb ciemny** — ten sam przegląd |

### Telefon (390 px)

| | | | |
|---|---|---|---|
| <img src="docs/screenshots/mobile-01-overview.webp" width="200" alt="Przegląd na telefonie"><br>**Przegląd** | <img src="docs/screenshots/mobile-02-server.webp" width="200" alt="Strona serwera na telefonie"><br>**Strona serwera** | <img src="docs/screenshots/mobile-03-incidents.webp" width="200" alt="Incydenty na telefonie"><br>**Incydenty** | <img src="docs/screenshots/mobile-04-alert-settings.webp" width="200" alt="Ustawienia alertów na telefonie"><br>**Ustawienia alertów** |
| <img src="docs/screenshots/mobile-05-add-server.webp" width="200" alt="Dodawanie serwera na telefonie"><br>**Dodaj serwer** | <img src="docs/screenshots/mobile-06-admin-users.webp" width="200" alt="Lista użytkowników na telefonie"><br>**Użytkownicy** | <img src="docs/screenshots/mobile-07-login.webp" width="200" alt="Logowanie na telefonie"><br>**Logowanie** | |

Na telefonie i tablecie (do 1024 px) menu boczne zamienia się w nagłówek (logo, zdjęcie profilowe, język, motyw, wylogowanie) i dolny pasek kart, tabele — w karty, a okna dialogowe dopasowują się do szerokości ekranu. Między 1025 a 1180 px najszersze tabele pomijają jedną kolumnę widoczną też gdzie indziej. Wszystkie strony sprawdzone skryptem na 14 szerokościach od 320 do 1440 px: nigdzie nie ma poziomego przewijania.

## Architektura

Aplikacja jest napisana obiektowo w PHP, bez frameworka, w układzie **MVC z warstwą repozytoriów**. Każda warstwa ma jedno zadanie, a zależności idą w jedną stronę: z góry na dół.

```mermaid
flowchart TD
    browser([Przeglądarka]) -->|HTTPS| nginx[Nginx<br/>TLS, pliki statyczne]
    nginx -->|FastCGI| front[public/index.php<br/>front controller]
    front --> router[Routing.php<br/>metoda + wzorzec adresu]
    router --> controllers[Kontrolery<br/>src/controllers]
    controllers --> forms[Walidacja<br/>src/forms, src/uploads]
    controllers --> repositories[Repozytoria<br/>src/repositories]
    controllers --> views[Widoki<br/>src/views]
    repositories --> models[Modele<br/>src/models]
    repositories --> db[(PostgreSQL)]

    worker([Worker<br/>bin/worker.php]) --> monitoring[Monitoring<br/>src/monitoring]
    monitoring --> repositories
    monitoring --> mail[Poczta<br/>src/mail]
    cron([Cron<br/>bin/cleanup.php]) --> maintenance[Czyszczenie<br/>src/maintenance]
    maintenance --> repositories
    controllers --> mail
    mail -->|SMTP| mailpit([Mailpit])

    core[[src/core: Auth, Session, Csrf, Translator,<br/>ErrorHandler, SecurityLog, Database]] -.-> controllers
```

| Warstwa | Katalog | Odpowiada za | Nie robi |
|---|---|---|---|
| Front controller | `public/index.php` | jedyny punkt wejścia: sesja, język żądania, lista tras, 404/405 | logiki stron |
| Router | `Routing.php` | dopasowanie metody HTTP i wzorca adresu, przekazanie parametrów (`{id}` → `int`) | wiedzy o kontrolerach poza nazwą klasy i metody |
| Kontrolery | `src/controllers` | uprawnienia (`requireAuth()`, `requireAdmin()`), token CSRF, wywołanie walidacji i repozytoriów, wybór widoku albo odpowiedzi JSON / przekierowania | SQL i HTML |
| Walidacja | `src/forms`, `src/uploads` | sprawdzenie i oczyszczenie danych z formularzy, uploadu | zapisu do bazy |
| Repozytoria | `src/repositories` | całe SQL (zapytania parametryzowane), mapowanie wierszy na modele | HTML, decyzji o uprawnieniach |
| Modele | `src/models` | niezmienne obiekty danych (`readonly`), proste pochodne wartości (np. etykieta statusu) | dostępu do bazy |
| Widoki | `src/views` | HTML z danych przekazanych przez kontroler; każda wartość przez `e()` | zapytań, logiki |
| Procesy w tle | `src/monitoring`, `src/maintenance`, `bin/` | sprawdzanie serwerów (worker), czyszczenie danych (cron) | obsługi żądań HTTP |
| Wspólne | `src/core`, `src/mail`, `src/charts` | logowanie i sesja, CSRF, tłumaczenia, obsługa błędów, log bezpieczeństwa, SMTP, wykresy SVG | — |

**Przebieg żądania** na przykładzie przełączenia alertów (`POST /servers/{id}/alerts`):

```mermaid
sequenceDiagram
    participant B as Przeglądarka (fetch)
    participant R as Routing
    participant C as ServersController
    participant S as ServerRepository
    participant D as PostgreSQL
    B->>R: POST /servers/7/alerts (Accept: application/json, _csrf)
    R->>C: setAlerts(7)
    C->>S: findForUser(7, id zalogowanego)
    S->>D: SELECT … WHERE id = $1 AND user_id = $2
    D-->>S: wiersz albo nic
    S-->>C: Server albo null (wtedy 404)
    C->>C: sprawdzenie tokenu CSRF (zły token - 403)
    C->>S: setAlertsEnabled(7, user, false)
    S->>D: UPDATE servers SET alerts_enabled = $1 …
    C-->>B: 200 JSON - alertsEnabled false i komunikat
```

**Zasady:**

- Repozytoria są singletonami: `XRepository::getInstance()` (konstruktor jest chroniony). Wszystkie używają jednego połączenia `Database::connection()`, więc zapytania różnych repozytoriów mogą działać w jednej transakcji.
- Konfiguracja (baza, poczta, adres aplikacji) pochodzi wyłącznie ze zmiennych środowiskowych, sekrety tylko z `.env`.
- Teksty interfejsu i e-maili nie są wpisane w widokach ani kontrolerach, tylko w `lang/<język>/<obszar>.php` ([Tłumaczenia](#tłumaczenia-pl--en)).
- JavaScript tylko ulepsza strony: bez niego wszystko działa przez zwykłe linki i formularze ([JavaScript](#javascript-fetch-api-i-walidacja-formularzy)).

**Struktura katalogów:**

```text
public/            punkt wejścia (index.php), CSS, JavaScript (moduły ES), ikony SVG
Routing.php        router
src/controllers/   kontrolery stron i endpointów JSON
src/repositories/  zapytania SQL
src/models/        obiekty danych
src/views/         szablony HTML (layouts/, partiale _*.html.php)
src/forms/         walidacja formularza serwera
src/uploads/       walidacja i zapis zdjęć profilowych
src/core/          sesja, logowanie, CSRF, hasła, tłumaczenia, błędy, log bezpieczeństwa, baza
src/monitoring/    worker: sprawdzanie serwerów, incydenty, wysyłka alertów
src/maintenance/   zadanie CRON: czyszczenie danych
src/mail/          klient SMTP i treści e-maili
src/charts/        wykresy SVG generowane w PHP
src/demo/          dane demonstracyjne
lang/en, lang/pl   tłumaczenia
migrations/        schemat bazy (pliki SQL stosowane po kolei)
database/          eksport bazy z danymi demo (dictator.sql)
bin/               skrypty CLI: migracje, worker, cron, eksport/import, dane demo, nadawanie roli
docker/            konfiguracja Nginx, PHP, crona, pgAdmin, serwera testowego
tests/             testy jednostkowe (Unit/), reguł walidacji JS (js/) i end-to-end (e2e/)
docs/              zrzuty ekranu i raport WCAG
```

### Worker sprawdzający serwery

Usługa `worker` (`bin/worker.php`) sprawdza każdy aktywny serwer co ustawiony interwał:

- HTTP/HTTPS: zapytanie `GET` (maks. 5 przekierowań); odpowiedź 2xx oznacza, że serwer działa.
- TCP: samo nawiązanie połączenia z `host:port`.
- Limit czasu: 30 s. Serwer jest oznaczany jako „Down” dopiero po kilku nieudanych sprawdzeniach z rzędu (domyślnie 2, do zmiany w Alert settings).
- Wyniki trafiają do tabeli `checks`; starsze niż 90 dni usuwa codzienne [zadanie CRON](#codzienne-czyszczenie-danych).
- Gdy serwer przechodzi w stan „Down”, worker otwiera incydent (od czasu pierwszego nieudanego sprawdzenia); pierwsze udane sprawdzenie go zamyka. Wstrzymanie monitoringu lub zmiana adresu serwera także zamyka trwający incydent.

Worker działa cały czas, więc po zmianie kodu PHP trzeba go zrestartować. Logi pokazują zmiany statusów serwerów:

```bash
docker compose restart worker
docker compose logs -f worker
```

**Uwaga:** worker łączy się z każdym adresem podanym przez użytkownika, także wewnętrznym (`localhost`, usługi w sieci Dockera). To przydatne przy monitorowaniu własnej infrastruktury, ale w publicznej, wieloużytkownikowej instalacji pozwalałoby użytkownikom sprawdzać sieć wewnętrzną serwera (SSRF).

### Tłumaczenia (PL / EN)

Interfejs, komunikaty walidacji i błędów oraz e-maile są dostępne po polsku i po angielsku. Przełącznik **EN | PL** jest na stronach logowania (lewy górny róg) i w aplikacji (górny pasek; na telefonie i tablecie w nagłówku).

Język żądania jest wybierany w tej kolejności:

1. wybór z przełącznika (ciasteczko `dictator_lang`, ważne rok),
2. język zapisany na koncie zalogowanego użytkownika (`users.locale`),
3. nagłówek przeglądarki `Accept-Language`,
4. angielski.

Wybór dokonany po zalogowaniu (albo na stronie logowania tuż przed nim) zapisuje się na koncie. E-maile — także alerty wysyłane przez workera i e-maile wywołane przez kogoś innego (np. „Masz już konto”) — są pisane w języku **odbiorcy**, a nie osoby, która je wywołała.

Teksty nie są wpisane w widokach ani kontrolerach — leżą w katalogach `lang/<język>/<obszar>.php` (np. `lang/pl/servers.php`) jako płaskie klucze:

```php
'servers.flash.deleted' => 'Usunięto „{name}”.',                  // {name} — wartość wstawiana w miejsce znacznika
'servers.count' => ['one' => '{count} serwer', 'few' => '{count} serwery', 'many' => '{count} serwerów'],
```

W kodzie: `t('servers.flash.deleted', ['name' => $name])`, a dla tekstów zależnych od liczby `tn('servers.count', $n)`. Polskie liczby mnogie mają trzy formy (1 serwer, 2–4 serwery, 5+ serwerów; 12–14 i np. 21 to „serwerów”), angielskie dwie (`one`, `other`). Daty (`13 gru 2026` / `Dec 13, 2026`), separatory liczb (`99,98%`) i czas trwania (`8 min 38 s`) też zależą od języka. Błędy sprawdzeń zapisane przez workera po angielsku („Connection timeout”) są tłumaczone przy wyświetlaniu.

Nowy tekst trzeba dodać do **obu** języków — pilnuje tego test `CatalogueTest` (te same klucze, te same znaczniki `{…}`, właściwe formy liczby mnogiej). Brakujący klucz w polskim pokazuje tekst angielski, a nieistniejący — sam klucz.

## Diagram ERD bazy danych

Schemat powstaje z plików `migrations/0001…0013` (stan po ostatniej migracji, zgodny z `database/dictator.sql`). Wszystkie znaczniki czasu to `timestamptz` (UTC), klucze główne — `bigint GENERATED ALWAYS AS IDENTITY`.

```mermaid
erDiagram
    users ||--o{ servers : "monitoruje"
    users ||--o| alert_settings : "ustawia"
    users ||--o{ notifications : "otrzymuje"
    users ||--o{ remember_tokens : "loguje się przez"
    users ||--o{ password_resets : "resetuje hasło przez"
    servers ||--o{ checks : "jest sprawdzany"
    servers ||--o{ incidents : "ma"
    incidents |o--o{ notifications : "ogłaszany przez"

    users {
        bigint id PK
        varchar name
        varchar email UK "unikalny bez względu na wielkość liter"
        varchar password_hash "Argon2id"
        varchar role "user | admin"
        varchar locale "en | pl"
        varchar avatar "nazwa pliku, null = brak"
        timestamptz created_at
        timestamptz updated_at "wyzwalacz"
        timestamptz last_login_at
        timestamptz password_changed_at "kończy starsze sesje"
    }
    servers {
        bigint id PK
        bigint user_id FK
        varchar name
        varchar protocol "http | https | tcp"
        varchar endpoint
        int check_interval_seconds "30 | 60 | 300 | 600 | 1800"
        int timeout_seconds
        boolean alerts_enabled
        timestamptz paused_at "null = aktywny"
        varchar status "pending | up | down"
        int consecutive_failures
        timestamptz failing_since
        timestamptz next_check_at
        timestamptz last_checked_at
        int last_response_ms
        smallint last_status_code
        varchar last_error
        timestamptz created_at
        timestamptz updated_at "wyzwalacz"
    }
    checks {
        bigint id PK
        bigint server_id FK
        timestamptz checked_at
        boolean is_up
        int response_ms
        smallint status_code
        varchar error
    }
    incidents {
        bigint id PK
        bigint server_id FK "jeden trwający na serwer"
        timestamptz started_at
        timestamptz resolved_at "null = trwa"
        varchar close_reason "recovered | paused | endpoint_changed"
        varchar cause
        smallint status_code
    }
    alert_settings {
        bigint user_id PK, FK
        varchar recipient_email
        boolean notify_down
        boolean notify_recovery
        smallint failure_threshold "1-10"
        timestamptz created_at
        timestamptz updated_at "wyzwalacz"
    }
    notifications {
        bigint id PK
        bigint user_id FK
        bigint incident_id FK "null = e-mail konta"
        varchar kind "down | recovery | test | welcome | ..."
        varchar recipient
        varchar subject
        text body
        varchar status "pending | sent | failed"
        smallint attempts
        timestamptz next_attempt_at
        varchar last_error
        timestamptz created_at
        timestamptz sent_at
    }
    remember_tokens {
        bigint id PK
        bigint user_id FK
        char selector UK
        char validator_hash "SHA-256"
        timestamptz expires_at
        timestamptz created_at
    }
    password_resets {
        bigint id PK
        bigint user_id FK
        char token_hash UK "SHA-256"
        timestamptz expires_at
        timestamptz used_at
        timestamptz created_at
    }
    login_attempts {
        bigint id PK
        varchar email
        inet ip
        timestamptz attempted_at
    }
    password_reset_requests {
        bigint id PK
        varchar email
        inet ip
        timestamptz requested_at
    }
    cleanup_runs {
        bigint id PK
        timestamptz started_at
        timestamptz finished_at
        varchar status "ok | failed"
        jsonb removed
        jsonb errors
    }
    schema_migrations {
        varchar version PK
        timestamptz applied_at
    }
```

`login_attempts` i `password_reset_requests` celowo nie mają klucza obcego do `users`: liczą też próby dla adresów, dla których konto nie istnieje (limit prób nie może zdradzać, czy konto jest). `cleanup_runs` i `schema_migrations` to dzienniki zadania CRON i migracji.

### Akcje na referencjach

Wszystkie klucze obce mają `ON DELETE CASCADE` — każdy wiersz podrzędny należy do dokładnie jednego właściciela i bez niego nie ma znaczenia:

| Klucz obcy | Akcja | Dlaczego |
|---|---|---|
| `servers.user_id → users` | `CASCADE` | usunięcie konta usuwa jego serwery i wszystko, co od nich zależy — żadne dane osobowe nie zostają bez właściciela |
| `alert_settings.user_id → users` | `CASCADE` | ustawienia są częścią konta (relacja 1:0..1, klucz główny = obcy) |
| `notifications.user_id → users` | `CASCADE` | e-maile wysłane do konta (z treścią) nie są potrzebne po jego usunięciu |
| `remember_tokens.user_id`, `password_resets.user_id → users` | `CASCADE` | tokeny logowania i resetu usuniętego konta muszą przestać istnieć |
| `checks.server_id`, `incidents.server_id → servers` | `CASCADE` | historia sprawdzeń i awarii usuniętego serwera nie ma już do czego się odnosić; usuwanie serwera to świadoma decyzja użytkownika (potwierdzana w interfejsie) |
| `notifications.incident_id → incidents` | `CASCADE` | e-maile o awarii są częścią historii incydentu |

`RESTRICT` nie był potrzebny, bo żadna tabela nie wskazuje na dane współdzielone przez wiele kont. `ON UPDATE` zostaje domyślne: klucze to identyfikatory `IDENTITY`, których aplikacja nigdy nie zmienia.

### Ograniczenia, funkcje, wyzwalacze i transakcje

- **Ograniczenia `CHECK`** pilnują wartości także poza aplikacją: dozwolone protokoły, statusy, role, języki, interwały, zakres progu alertów, niepuste nazwy, spójność incydentu (`resolved_at` i `close_reason` są oba puste albo oba ustawione), format nazwy pliku zdjęcia.
- **Indeksy unikalne:** `lower(email)` w `users` (ten sam adres w innej wielkości liter to to samo konto), `selector` i `token_hash` tokenów oraz indeks częściowy `incidents (server_id) WHERE resolved_at IS NULL` — najwyżej jeden trwający incydent na serwer, nawet przy równoległych sprawdzeniach.
- **Funkcja i wyzwalacze:** funkcja `set_updated_at()` (PL/pgSQL) z wyzwalaczami `BEFORE UPDATE` na `users`, `servers` i `alert_settings` ustawia `updated_at` przy każdej zmianie wiersza — także zmianie zrobionej poza aplikacją (np. w pgAdmin).
- **Transakcje:** worker zapisuje wynik sprawdzenia, zmianę statusu, otwarcie lub zamknięcie incydentu i e-mail do wysłania w jednej transakcji (`src/monitoring/Monitor.php`), więc awaria nigdy nie zostaje bez incydentu ani incydent bez e-maila. Wstrzymanie serwera zamyka jego incydent w tej samej transakcji (`ServersController::setPaused()`), a każda migracja wykonuje się w osobnej transakcji (`src/core/Migrator.php`).
- **Zapytania łączące tabele** (`JOIN`): np. lista kont z liczbą serwerów dla administratora (`UserRepository::overview()`), ustawienia alertów z językiem konta (`AlertSettingsRepository::forUser()`), incydenty z nazwami serwerów.

## Routing / endpointy

Wszystkie żądania (poza plikami w `public/`) trafiają do `public/index.php`, który rejestruje trasy w routerze `Routing.php`:

- **Metoda HTTP i wzorzec adresu:** trasa pasuje tylko przy zgodnej metodzie. `HEAD` jest obsługiwany jak `GET`.
- **Trasy statyczne**, np. `/login`, `/incidents`, `/admin/users`.
- **Parametr ścieżki z walidacją:** `{id}` zamienia się na wyrażenie regularne `(?P<id>\d+)`, a dopasowana wartość trafia do akcji kontrolera jako `int` (np. `ServersController::show(int $id)`). Adres z niepoprawnym identyfikatorem (`/servers/abc`, `/servers/-1`) nie pasuje do żadnej trasy → `404`.
- **Nieistniejący albo cudzy identyfikator** (`/servers/999999`, serwer innego konta) → `404` z tą samą stroną, żeby nie dało się sprawdzić, które identyfikatory istnieją. Zapytanie zawsze zawiera właściciela: `WHERE id = $1 AND user_id = $2`.
- **Zła metoda** na znanym adresie (np. `GET /logout`) → `405 Method Not Allowed` z nagłówkiem `Allow`.
- **Parametry zapytania** są czytane jako tekst i sprawdzane z listą dozwolonych wartości; niepoprawne wracają do domyślnych (np. `?range=abc` → 30 dni).

Dostęp: **gość** — tylko niezalogowany (zalogowanego przekierowuje na przegląd), **zalogowany** — każde konto, **admin** — rola administratora (inni dostają `403`). Strony dla zalogowanych odsyłają gości na `/login` (`303`), a żądania JSON dostają `401`.

| Metoda | Ścieżka | Akcja | Dostęp | Opis |
|---|---|---|---|---|
| GET | `/login` | `AuthController::login` | gość | formularz logowania |
| POST | `/login` | `AuthController::handleLogin` | gość | logowanie (limit prób, „Zapamiętaj mnie”) |
| POST | `/logout` | `AuthController::logout` | każdy | wylogowanie (bez sesji nic nie robi) |
| GET | `/register` | `AuthController::register` | gość | formularz rejestracji |
| POST | `/register` | `AuthController::handleRegister` | gość | utworzenie konta |
| GET | `/forgot-password` | `PasswordResetController::request` | gość | prośba o link do resetu hasła |
| POST | `/forgot-password` | `PasswordResetController::sendLink` | gość | wysłanie linku (limit próśb) |
| GET | `/reset-password?token=…` | `PasswordResetController::edit` | każdy z ważnym tokenem | formularz nowego hasła |
| POST | `/reset-password` | `PasswordResetController::update` | każdy z ważnym tokenem | zapis nowego hasła (kończy wszystkie sesje konta) |
| POST | `/language` | `LanguageController::switch` | każdy | przełącznik PL / EN |
| GET | `/` | `DashboardController::index` | zalogowany | przegląd; `?range=24h\|7d\|30d`, `?filter=down`, `?q=` (wyszukiwanie) |
| GET | `/servers/new` | `DashboardController::newServer` | zalogowany | przegląd z otwartym oknem „Dodaj serwer” |
| POST | `/servers` | `ServersController::store` | zalogowany | dodanie serwera |
| GET | `/servers/{id}` | `ServersController::show` | właściciel | strona serwera; `?range=24h\|7d\|30d` (wykres) |
| GET | `/servers/{id}/edit` | `ServersController::edit` | właściciel | strona serwera z otwartym oknem edycji |
| GET | `/servers/{id}/incidents` | `ServersController::showIncidents` | właściciel | incydenty serwera |
| GET | `/servers/{id}/checks` | `ServersController::showChecks` | właściciel | historia sprawdzeń; `?date=RRRR-MM-DD`, `?result=up\|down`, `?page=` |
| GET | `/servers/{id}/status` | `ServersController::status` | właściciel | **JSON:** aktualny status (odświeżanie strony serwera) |
| POST | `/servers/{id}` | `ServersController::update` | właściciel | zapis zmian serwera |
| POST | `/servers/{id}/alerts` | `ServersController::setAlerts` | właściciel | włączenie / wyłączenie alertów (formularz albo **JSON**) |
| POST | `/servers/{id}/pause` | `ServersController::pause` | właściciel | wstrzymanie monitoringu |
| POST | `/servers/{id}/resume` | `ServersController::resume` | właściciel | wznowienie |
| POST | `/servers/{id}/delete` | `ServersController::destroy` | właściciel | usunięcie serwera z historią |
| GET | `/incidents` | `IncidentsController::index` | zalogowany | wszystkie incydenty; `?range=1\|7\|30\|90` (dni), `?server={id}`, `?q=` |
| GET | `/alert-settings` | `AlertSettingsController::index` | zalogowany | ustawienia alertów |
| POST | `/alert-settings` | `AlertSettingsController::save` | zalogowany | zapis ustawień (formularz albo **JSON**) |
| POST | `/alert-settings/test` | `AlertSettingsController::sendTest` | zalogowany | testowy e-mail (formularz albo **JSON**) |
| GET | `/account` | `AccountController::show` | zalogowany | konto i zdjęcie profilowe |
| POST | `/account/avatar` | `AccountController::uploadAvatar` | zalogowany | upload zdjęcia (`multipart/form-data`) |
| POST | `/account/avatar/delete` | `AccountController::deleteAvatar` | zalogowany | usunięcie zdjęcia |
| GET | `/avatars/{id}` | `AccountController::avatar` | właściciel, admin | plik zdjęcia profilowego |
| GET | `/admin/users` | `AdminController::users` | admin | wszystkie konta i ich serwery |

Każdy `POST` wymaga tokenu CSRF. Formularze oznaczone **JSON** zwracają JSON, gdy żądanie ma nagłówek `Accept: application/json` (Fetch API); bez niego zachowują się jak zwykły formularz (przekierowanie `303` z komunikatem).

### JavaScript: Fetch API i walidacja formularzy

Aplikacja działa w pełni bez JavaScriptu: linki prowadzą do prawdziwych stron, a formularze wysyłają się zwykłym `POST` i wracają przekierowaniem z komunikatem. JavaScript tylko to ulepsza — wybrane akcje wykonuje bez przeładowania strony i sprawdza formularze, zanim zostaną wysłane.

Skrypty są modułami ES (`<script type="module">`), po jednym na funkcję:

| Plik | Co robi |
|---|---|
| `public/scripts/app.js`, `auth.js` | punkty wejścia dla stron aplikacji i stron logowania — tylko importują i uruchamiają moduły |
| `modules/api.js` | `requestJson()`: `fetch()` z `Accept: application/json`, obsługa kodów HTTP i braku połączenia |
| `modules/fetch-form.js` | formularze z `data-fetch` wysyłane przez `fetch()`: stan ładowania (`aria-busy`, napis „Wysyłanie…”), komunikat sukcesu lub błędu, błędy pól z odpowiedzi `422` |
| `modules/validation.js`, `rules.js` | walidacja po stronie klienta (niżej) |
| `modules/server-status.js` | strona serwera: co 30 s pobiera status (GET) i aktualizuje odznakę, ostatnie sprawdzenie i czas odpowiedzi |
| `modules/alerts-switch.js`, `alert-settings.js` | przełącznik alertów e-mail i zapis ustawień alertów bez przeładowania |
| `modules/toast.js`, `messages.js` | komunikaty w regionie `aria-live` (czytane przez czytniki ekranu); teksty skryptów w języku strony |
| `modules/dialogs.js`, `confirm.js`, `autosubmit.js`, `response-chart.js`, `live-refresh.js`, `protocol-placeholder.js`, `password-toggle.js` | okna dialogowe, potwierdzenie usunięcia, filtry, dymek wykresu, odświeżanie przeglądu, podpowiedź adresu, pokazywanie hasła |

**Żądania JSON (Fetch API).** Te same adresy co formularze odpowiadają JSON-em, gdy żądanie ma nagłówek `Accept: application/json`:

| Metoda i adres | Gdzie | Odpowiedź |
|---|---|---|
| `GET /servers/{id}/status` | strona serwera, co 30 s | `200` `{status, statusLabel, lastCheck: {at, summary, failed, responseMs, responseText}, ongoingIncidentId}` |
| `POST /servers/{id}/alerts` | przełącznik „Alerty e-mail” | `200` `{alertsEnabled, message}` |
| `POST /alert-settings` | zapis ustawień alertów | `200` `{message, settings}` albo `422` `{error, message, errors: {pole: komunikat}}` |
| `POST /alert-settings/test` | „Wyślij testowy e-mail” | `200` `{message}`, `429` z nagłówkiem `Retry-After` (za szybko po poprzednim), `502` (serwer pocztowy odmówił) |

Błędy mają zawsze postać `{"error": "kod", "message": "tekst w języku użytkownika"}`: `401` (sesja wygasła — skrypt przechodzi do logowania), `403` (nieważny token CSRF), `404` (nie istnieje albo nie należy do użytkownika), `405` (zła metoda). Żądania `POST` wysyłają token CSRF w treści formularza (`FormData`), tak jak zwykłe formularze.

**Walidacja po stronie klienta.** Formularze z `data-validate` (logowanie, rejestracja, reset hasła, dodawanie i edycja serwera, ustawienia alertów, zdjęcie profilowe) są sprawdzane przy wysyłaniu, po opuszczeniu zmienionego pola i w trakcie poprawiania błędnego pola. Komunikat pojawia się pod polem (`aria-invalid`, `aria-describedby`), a fokus przechodzi do pierwszego błędnego pola.

- Reguły pochodzą z atrybutów HTML (`required`, `type="email"`, `minlength`, `maxlength`) i z `data-rule` dla tego, czego HTML nie wyrazi: hasło (cyfra i symbol), adres serwera (zależny od wybranego protokołu), plik (rozszerzenie i rozmiar).
- Limity i komunikaty generuje PHP z tych samych reguł i tłumaczeń, których używa backend (`Password::fieldAttributes()`, `ServerForm::fieldAttributes()`, `errorMessages()`), więc przeglądarka i serwer mówią to samo i w tym samym języku.
- Walidacja w przeglądarce to tylko wygoda: serwer sprawdza wszystko ponownie. Reguły w JS mogą przepuścić coś, co serwer odrzuci, ale nigdy nie odrzucają wartości, którą serwer by przyjął.

## Uruchomienie przez Docker

Wymagany jest tylko Docker z Docker Compose (np. Docker Desktop). PHP, PostgreSQL ani Node.js nie muszą być zainstalowane.

```bash
git clone https://github.com/Se1roon/Dictator.git
cd Dictator
cp .env.example .env                                     # w razie potrzeby zmień hasła i porty
docker compose up -d --build
docker compose exec php php bin/import-sql.php --replace # dane demonstracyjne (opcjonalnie)
```

Aplikacja: **https://localhost:8443** (http://localhost:8080 tylko przekierowuje na HTTPS; przeglądarka ostrzeże o samopodpisanym certyfikacie, patrz [HTTPS](#https)). Logowanie: [konta demonstracyjne](#konta-demonstracyjne) albo własne konto z `/register`.

| Usługa | Co robi | Adres z komputera |
|---|---|---|
| `server` | Nginx: HTTPS, pliki statyczne, przekazuje resztę do PHP | https://localhost:8443, http://localhost:8080 (przekierowanie) |
| `php` | PHP-FPM z aplikacją; przy starcie stosuje brakujące migracje | — |
| `worker` | sprawdza serwery, otwiera i zamyka incydenty, wysyła alerty (`bin/worker.php`) | — |
| `cron` | codzienne czyszczenie danych (`bin/cleanup.php`, [Zadanie CRON](#zadanie-cron-i-wysyłka-e-mail)) | — |
| `db` | PostgreSQL 17 (wolumen `db-data`) | `localhost:5432` |
| `mailpit` | przechwytuje wszystkie e-maile (SMTP na porcie 1025 w sieci Dockera) | http://localhost:8025 |
| `pgadmin` | podgląd bazy w przeglądarce | http://localhost:5050 |
| `testtarget` | atrapa serwera do testowania monitoringu (tylko development) | http://localhost:8081 |

Porty usług pomocniczych są dostępne tylko z `localhost`. Zdjęcia profilowe leżą w wolumenie `uploads`. Drugą kopię aplikacji (np. świeży klon) można uruchomić obok pierwszej: w jej `.env` ustaw inną nazwę `COMPOSE_PROJECT_NAME` i inne porty (`*_HOST_PORT`, `APP_URL`). Przydatne polecenia:

```bash
docker compose logs -f worker              # zmiany statusów serwerów
docker compose logs php | grep security:   # log bezpieczeństwa (logowania, odmowy dostępu)
docker compose restart worker              # po zmianie kodu PHP (worker działa cały czas)
docker compose down                        # zatrzymanie (dane zostają w wolumenach)
docker compose down -v                     # zatrzymanie i usunięcie wszystkich danych
```

### HTTPS

Aplikacja działa wyłącznie przez HTTPS: Nginx obsługuje TLS 1.2 i 1.3, a zwykłe HTTP przekierowuje (`301`) na adres HTTPS. Dzięki temu hasła i ciasteczka sesji nie są przesyłane jawnym tekstem, a ciasteczka dostają flagę `Secure`. Porty można zmienić przez `HTTP_HOST_PORT` i `HTTPS_HOST_PORT` w `.env` (pamiętaj wtedy o `APP_URL`).

Przy pierwszym starcie kontener `server` tworzy samopodpisany certyfikat dla `localhost` w `docker/nginx/certs/` (folder jest w `.gitignore`, bo zawiera klucz prywatny). Przeglądarka pokaże ostrzeżenie, dopóki mu nie zaufasz. Najprościej wygenerować zaufany certyfikat narzędziem [mkcert](https://github.com/FiloSottile/mkcert):

```bash
mkcert -install
mkcert -cert-file docker/nginx/certs/dictator.crt -key-file docker/nginx/certs/dictator.key localhost 127.0.0.1 ::1
docker compose restart server
```

Istniejące pliki nie są nadpisywane. Aby wygenerować nowy samopodpisany certyfikat, usuń oba pliki i zrestartuj kontener `server`.

Nagłówek `Strict-Transport-Security` (HSTS) nie jest wysyłany: na `localhost` objąłby wszystkie porty, a Mailpit, pgAdmin i serwer testowy działają po HTTP. Na produkcji, pod własną domeną, warto go dodać.

### Migracje bazy danych

Schemat bazy jest opisany plikami SQL w `migrations/`. Brakujące migracje uruchamiają się automatycznie przy każdym starcie kontenera `php`. Ręcznie:

```bash
docker compose exec php php bin/migrate.php
```

- Nowa migracja to nowy plik z kolejnym numerem, np. `migrations/0004_create_servers.sql`.
- Każdy plik wykonuje się w osobnej transakcji, więc nie dodawaj `BEGIN`/`COMMIT`.
- Wykonane migracje są zapisywane w tabeli `schema_migrations`. Nie edytuj pliku, który został już wykonany — dodaj nowy.

Reset bazy (usuwa wszystkie dane):

```bash
docker compose down -v
docker compose up -d
```

### Błędy

Odwiedzający widzą ogólną stronę błędu, a szczegóły trafiają do logów (`docker compose logs php`). Aby widzieć szczegóły także w przeglądarce, ustaw `APP_DEBUG=true` w `.env` (tylko lokalnie).

Nieznany adres zwraca `404`. Znany adres wywołany niewłaściwą metodą (np. `GET /logout`, `DELETE /servers/1`) zwraca `405 Method Not Allowed` z nagłówkiem `Allow`, który wymienia obsługiwane metody (np. `Allow: POST`). Każda strona obsługująca `GET` odpowiada też na `HEAD`.

Stos wywołań w logach i na stronie błędu pokazuje funkcje, ale nie przekazane do nich wartości (`zend.exception_ignore_args = On` w `docker/php/conf.d/dictator.ini`), więc hasła, ich skróty i tokeny nie trafiają do logów. Parametry z takimi danymi mają dodatkowo atrybut `#[\SensitiveParameter]` — są ukryte nawet po wyłączeniu tego ustawienia. Nowe parametry z hasłem lub tokenem też trzeba nim oznaczyć. Zmiana pliku `.ini` wymaga przebudowania obrazu: `docker compose up -d --build php worker`.

### pgAdmin

Panel do przeglądania bazy: http://localhost:5050 (port: `PGADMIN_HOST_PORT` w `.env`).

1. Zaloguj się danymi `PGADMIN_EMAIL` i `PGADMIN_PASSWORD` z `.env`.
2. Serwer „Dictator” jest już dodany. Przy pierwszym połączeniu podaj `POSTGRES_PASSWORD` z `.env` i zaznacz „Save password”.

pgAdmin działa tylko lokalnie (port dostępny wyłącznie z `localhost`). Jego ustawienia są zapisywane w wolumenie `pgadmin-data`.

### Serwer testowy

Usługa `testtarget` to atrapa serwera do testowania monitoringu (tylko development). W aplikacji dodaj serwer z adresem `http://testtarget:8000/health`, a jego zachowanie zmieniaj w przeglądarce:

- http://localhost:8081/mode/down — odpowiada `503`
- http://localhost:8081/mode/slow — odpowiada po 3 s
- http://localhost:8081/mode/timeout — nie odpowiada przez 35 s (dłużej niż limit)
- http://localhost:8081/mode/up — znowu `200`

Każda nazwa może mieć osobny przełącznik: `/health/<nazwa>` i `/mode/<nazwa>/down` (np. `/health/tests`). Testy automatyczne używają własnej nazwy, więc nie wpływają na serwery dodane ręcznie z adresem `/health`.

Pozostałe ścieżki (np. `/status/500`, `/redirect/3`) są opisane w `docker/testtarget/server.php`.

## Zmienne środowiskowe

Plik `.env` (kopia `.env.example`) jest w `.gitignore` — sekrety nigdy nie trafiają do repozytorium. Docker Compose przekazuje z niego wartości do kontenerów, a aplikacja czyta je wyłącznie przez `getenv()`.

| Zmienna | Domyślnie | Znaczenie |
|---|---|---|
| `POSTGRES_DB`, `POSTGRES_USER`, `POSTGRES_PASSWORD` | — (wymagane) | nazwa bazy, użytkownik i hasło PostgreSQL; aplikacja dostaje je jako `DB_NAME`, `DB_USER`, `DB_PASSWORD` |
| `APP_URL` | `https://localhost:8443` | adres aplikacji w linkach w e-mailach (port musi pasować do `HTTPS_HOST_PORT`) |
| `APP_DEBUG` | `false` | `true` pokazuje szczegóły błędów w przeglądarce — tylko lokalnie |
| `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | `alerts@dictator.example`, `Dictator` | nadawca e-maili |
| `CLEANUP_SCHEDULE` | `15 3 * * *` | kiedy działa zadanie CRON (pięć pól crona, UTC) |
| `HTTP_HOST_PORT`, `HTTPS_HOST_PORT` | `8080`, `8443` | porty aplikacji na komputerze |
| `POSTGRES_HOST_PORT` | `5432` | port bazy na komputerze |
| `MAILPIT_HOST_PORT`, `PGADMIN_HOST_PORT`, `TESTTARGET_HOST_PORT` | `8025`, `5050`, `8081` | porty narzędzi deweloperskich |
| `PGADMIN_EMAIL`, `PGADMIN_PASSWORD` | `admin@example.com`, — (wymagane) | logowanie do pgAdmin |
| `COMPOSE_PROJECT_NAME` | `dictator` | nazwa kopii w Docker Compose (kontenery, wolumeny); z inną nazwą i innymi portami druga kopia działa obok pierwszej, np. świeży klon do sprawdzenia |

Ustawiane w `docker-compose.yaml` (nie trzeba ich zmieniać): `DB_HOST=db`, `DB_PORT=5432`, `SMTP_HOST=mailpit`, `SMTP_PORT=1025`. Na produkcji wystarczy wskazać w nich prawdziwy serwer bazy i poczty.

## Import bazy i dane demonstracyjne

Plik **`database/dictator.sql`** odtwarza całą bazę na pustym serwerze PostgreSQL: schemat (tabele, klucze, ograniczenia, indeksy, funkcję i wyzwalacze `updated_at`, stan migracji) oraz bezpieczne dane demonstracyjne — dwa konta demo, pięć serwerów z historią z 30 dni (sprawdzenie co 5 minut), trzy dawne awarie z incydentami i e-mailami.

Plik jest **generowany**, nie pisany ręcznie, i nigdy nie jest kopią prawdziwej bazy: skrypt tworzy osobną, tymczasową bazę, stosuje w niej migracje, wypełnia ją danymi demo (`src/demo/DemoData.php`), zrzuca ją `pg_dump` i usuwa. Dzięki temu w pliku nie ma niczyich danych osobowych ani sekretów: tylko adresy w zarezerwowanej domenie `.test`, hasła jako skróty Argon2id, bez ról, właścicieli i haseł serwera bazy. Po dodaniu migracji albo zmianie danych demo wystarczy go wygenerować ponownie:

```bash
docker compose exec php php bin/export-sql.php
```

Daty w danych demo są przesuwane w chwili importu (blok na końcu pliku), więc historia zawsze kończy się „teraz”, niezależnie od tego, kiedy plik powstał.

**Import do aplikacji** (zastępuje całą bazę aplikacji — wszystko, co w niej było, zostanie usunięte):

```bash
docker compose up -d --build
docker compose exec php php bin/import-sql.php --replace
```

Baza aplikacji nigdy nie jest pusta (kontener `php` stosuje migracje przy starcie), dlatego skrypt usuwa ją, tworzy od nowa pustą i importuje plik w jednej transakcji. Bez `--replace` tylko informuje, co zostałoby usunięte. Worker traci połączenie z bazą i sam się restartuje.

**Import do dowolnej pustej bazy** (np. poza Dockerem):

```bash
createdb dictator_demo
psql --single-transaction -v ON_ERROR_STOP=1 -d dictator_demo -f database/dictator.sql
```

Import do bazy, która nie jest pusta, kończy się błędem i niczego nie zmienia (`--single-transaction`).

### Konta demonstracyjne

| Rola | E-mail | Hasło | Język konta | Co pokazuje |
|---|---|---|---|---|
| Administrator | `admin@dictator.test` | `DemoAdmin!2026` | angielski | stronę **Users** (wszystkie konta i ich serwery), własny serwer „Demo · Status page” |
| Użytkownik | `user@dictator.test` | `DemoUser!2026` | polski | cztery serwery z wykresami, incydentami i e-mailami; „Demo · Legacy CRM” zawsze odpowiada 503, więc po minucie od startu ma trwający incydent i wysłany alert (Mailpit); `/admin/users` → `403` |

Hasła są publiczne celowo, tylko dla danych demonstracyjnych — nie używaj ich nigdzie indziej. E-maile do kont demo trafiają do Mailpit (http://localhost:8025).

**Dane demo bez wymiany bazy** (w działającej bazie developerskiej):

```bash
docker compose exec php php bin/seed-demo.php --accounts         # oba konta demo z serwerami (tworzone od nowa)
docker compose exec php php bin/seed-demo.php twoj@email.com     # trzy serwery „Demo · …” dla własnego konta
```

Ponowne uruchomienie zastępuje wcześniejsze dane demo (konta demo albo serwery „Demo · …” wskazanego konta); inne konta i serwery nie są zmieniane. Serwery demo wskazują na serwer testowy, więc worker sprawdza je dalej na bieżąco.

## Testy

Trzy poziomy: testy jednostkowe PHP (bez bazy, w kilka sekund), testy reguł walidacji JavaScript i [testy end-to-end](#testy-end-to-end-testse2e) działającej aplikacji (HTTP, worker, cron, e-maile, przeglądarka).

Testy jednostkowe (PHPUnit) są w katalogu `tests/Unit`. Nie potrzebują bazy danych ani serwera pocztowego, więc są szybkie i powtarzalne. Za pierwszym razem zainstaluj zależności deweloperskie (Composer jest w obrazie `php`), potem uruchamiaj testy:

```bash
docker compose exec php composer install
docker compose exec php composer test
```

Reguły walidacji z JavaScriptu (`public/scripts/modules/rules.js`) mają osobne testy w `tests/js`, uruchamiane wbudowanym runnerem Node.js (bez instalowania pakietów):

```bash
node --test "tests/js/*.test.mjs"                                                            # Node 22+
docker run --rm -v "${PWD}:/app" -w /app node:22-alpine node --test "tests/js/*.test.mjs"    # bez Node na komputerze
```

W Git Bash na Windows przed komendą z `docker run` dodaj `MSYS_NO_PATHCONV=1` i zamień `${PWD}` na `$(pwd -W)` (PowerShell, Linux i macOS działają bez zmian).

Przydatne warianty:

```bash
docker compose exec php vendor/bin/phpunit --testdox                 # lista testów jako opis zachowań
docker compose exec php vendor/bin/phpunit --filter RoutingTest      # jedna klasa testów
docker compose exec php vendor/bin/phpunit --order-by=random         # losowa kolejność (testy są niezależne)
```

| Plik | Co sprawdza |
|---|---|
| `RoleTest` | role kont: zwykłe konto nie jest administratorem, rola czytana z bazy, nieznana rola odrzucana, nazwy zgodne z ograniczeniem w bazie |
| `PasswordTest` | zasady hasła (długość w znakach, cyfra, symbol), hashowanie Argon2id, weryfikację, rehash starych hashy |
| `ServerFormTest` | walidację formularza serwera i porządkowanie adresów (HTTP/HTTPS/TCP, IPv6, porty, interwały) |
| `TranslatorTest`, `CatalogueTest`, `LanguageTest` | tłumaczenia: polskie liczby mnogie, daty i liczby, kompletność katalogów (te same klucze i znaczniki w obu językach), wybór języka (`Accept-Language`, ciasteczko), bezpieczny powrót po przełączeniu |
| `RoutingTest` | dopasowanie tras i parametrów `{id}`, odrzucanie błędnych identyfikatorów, `HEAD` jak `GET`, metody dla `405` |
| `HelpersTest` | escapowanie HTML, formatowanie czasu, procentów, czasu trwania, inicjały, adres zdjęcia profilowego, atrybuty z komunikatami walidacji |
| `DemoDataTest` | dane demo zgodne z regułami aplikacji: hasła z README spełniają zasady haseł, adresy w domenie `.test`, po jednym koncie na rolę, serwery demo przeszłyby walidację formularza |
| `CleanupTest` | zadanie czyszczące: każda część się wykonuje, tryb `--dry-run` tylko liczy, błąd jednej części nie zatrzymuje pozostałych, drugie uruchomienie nic nie usuwa, linia logu w JSON; pliki zdjęć: usuwane tylko stare i nieużywane, nigdy cudze pliki |
| `ServerStatusTest` | opis stanu serwera wspólny dla strony i `GET /servers/{id}/status`: etykieta statusu, ostatnie sprawdzenie, czas odpowiedzi lub błąd |
| `tests/js/rules.test.mjs` | reguły walidacji w przeglądarce: hasło, adresy HTTP/HTTPS/TCP, nazwy hostów, pliki |
| `AvatarProcessorTest`, `AvatarStorageTest` | upload zdjęcia: akceptowane typy, odrzucanie plików udających obraz (tekst, PHP, SVG, GIF, złe rozszerzenie), limity rozmiaru i wymiarów (także „bomba dekompresyjna”), usuwanie doklejonego kodu, przycinanie do kwadratu; zapis pod losową nazwą i brak dostępu do plików spoza katalogu |
| `EmailsTest` | treść e-maili (reset hasła, rejestracja, alerty) i linki do `APP_URL` |
| `SmtpMailerTest` | walidację adresów, ochronę przed wstrzyknięciem nagłówków, kodowanie treści, błąd połączenia |
| `SecurityLogTest` | format logu logowań (JSON, czas), odporność na podrobienie wpisu, ucinanie długich wartości |
| `ChartsTest` | geometrię wykresów SVG (skalowanie, przerwy w danych, etykiety osi) |

Każdy plik zawiera przypadki poprawne i błędne. `phpunit.xml` traktuje ostrzeżenia, deprecjacje i nieoczekiwany output jako błąd testu.

### Testy end-to-end (`tests/e2e`)

Sprawdzają działającą aplikację z zewnątrz, tak jak użytkownik: wysyłają prawdziwe żądania HTTPS (z ciasteczkami i tokenami CSRF), czekają na workera i crona, czytają e-maile z Mailpit i porównują wynik z bazą. Aplikacja musi działać (`docker compose up -d`):

```bash
tests/e2e/run.sh                 # wszystkie zestawy, ok. 6 minut
tests/e2e/run.sh smoke roles     # wybrane zestawy
bash tests/e2e/avatar.sh         # jeden zestaw
```

Na komputerze potrzebne są bash, curl i Docker (na Windows: Git Bash). Zestaw `browser` wymaga też Node.js 22+ oraz Chrome lub Edge; bez nich jest pomijany (ścieżkę przeglądarki można podać w zmiennej `BROWSER`). Porty skrypty czytają z `.env`, tak jak Docker Compose, więc działają też z kopią uruchomioną na innych portach.

| Zestaw | Testów | Co sprawdza |
|---|---|---|
| `smoke` | 28 | HTTPS i przekierowanie z HTTP, flagi ciasteczek, nagłówki bezpieczeństwa; rejestracja, logowanie z „Zapamiętaj mnie”, serwery (dodanie, edycja, pauza, usunięcie, escapowanie nazw), `405`/`404`, ustawienia alertów, testowy e-mail, wylogowanie, reset hasła z linkiem z e-maila, log logowań bez haseł |
| `roles` | 33 | `bin/make-admin.php`, strona **Users** administratora, `403` dla zwykłego konta (także JSON i `HEAD`), `401` dla JSON bez sesji, `no-store`, odebranie roli działa od razu |
| `fetch` | 42 | endpointy JSON: status serwera, przełącznik alertów, ustawienia alertów (`422` z błędami pól, po polsku), testowy e-mail (`429` z `Retry-After`), CSRF, cudze serwery, wersja bez JavaScriptu |
| `avatar` | 55 | upload zdjęcia: zapis poza `public/`, dostęp tylko dla właściciela i administratora, odrzucanie tekstu, PHP, SVG, GIF, złych rozszerzeń i za dużych plików (także `413` z Nginx), usuwanie doklejonego kodu, podmiana i usunięcie pliku |
| `translations` | 52 | każda strona po polsku i angielsku bez nieprzetłumaczonych kluczy, przełącznik języka (ciasteczko, bezpieczny powrót, CSRF, zapis w koncie), język z `Accept-Language` |
| `demo` | 21 | konta demonstracyjne z hasłami z README, ich role i języki, „Legacy CRM” przechodzi w awarię z incydentem i e-mailem, `seed-demo.php` dla własnego konta |
| `import` | 27 | `database/dictator.sql` (schemat, brak sekretów i cudzych adresów) i import: `bin/import-sql.php --replace` oraz zwykły `psql --single-transaction` |
| `cleanup-job` | 30 | zadanie CRON: cron sam je uruchamia, znika dokładnie to, co przeterminowane, tryb `--dry-run`, ponowne uruchomienie, blokada przed dwoma naraz |
| `browser` | 57 | JavaScript w prawdziwej przeglądarce: walidacja formularzy, okno „Dodaj serwer”, formularze wysyłane przez `fetch()`, powiadomienia, status serwera odświeżany na żywo, wykres, sprawdzenie pliku przed wysłaniem, komunikaty po polsku, brak błędów JavaScriptu |

**Twoje dane są bezpieczne.** Każdy zestaw tworzy tylko własne konta w domenie `example.com` (np. `user.smoke@example.com`), a na końcu usuwa je razem z ich plikami i e-mailami (z Mailpit usuwa tylko swoje wiadomości). Serwery testowe korzystają ze ścieżek `/status/...` serwera testowego, więc nie przełączają `/health`. Warto wiedzieć o trzech zestawach:

- `cleanup-job` uruchamia prawdziwe zadanie czyszczące, więc usuwa też inne przeterminowane dane, tak jak co noc cron. Na czas testu przełącza kontener `cron` na harmonogram „co minutę”, a potem przywraca ustawiony.
- `demo` tworzy konta demo. Jeśli już istniały (np. po imporcie), zostają, ale z nowo wygenerowanymi danymi demo.
- `import` działa w dwóch tymczasowych bazach na tym samym serwerze PostgreSQL i usuwa je na końcu. Baza aplikacji się nie zmienia.

### Sprawdzenie na czystym klonie

Całe README sprawdzono krok po kroku w świeżym klonie repozytorium, uruchomionym obok istniejącej kopii (własne `COMPOSE_PROJECT_NAME` i porty): `cp .env.example .env`, `docker compose up -d --build` (migracje, certyfikat i worker uruchamiają się same), import danych demo, logowanie na oba konta demo, Mailpit, pgAdmin i serwer testowy. W tym klonie przeszły testy jednostkowe (244), testy JavaScript (37, przez Node i przez Docker, w Git Bash i PowerShell) i wszystkie testy end-to-end (345).

## Raport WCAG

**Narzędzie:** Lighthouse 12.8.2, kategoria *Accessibility* (reguły axe-core), w przeglądarce Microsoft Edge 158 (headless).
**Data:** 15 grudnia 2026.
**Zakres:** 11 stron (wszystkie formularze i główne widoki, zalogowany jako konto demo użytkownika albo administratora), każda w trzech wariantach: komputer w trybie jasnym, komputer w trybie ciemnym, telefon w trybie jasnym — razem 33 audyty przed poprawkami i 33 po nich, na [danych demonstracyjnych](#import-bazy-i-dane-demonstracyjne).

**Wynik:** przed poprawkami 95–99 punktów, po poprawkach **100 na wszystkich 33 audytach**.

| Strona | Komputer, jasny | Komputer, ciemny | Telefon, jasny |
|---|---|---|---|
| Logowanie (`/login`) | 95 → **100** | 99 → **100** | 95 → **100** |
| Rejestracja (`/register`) | 95 → **100** | 99 → **100** | 95 → **100** |
| Reset hasła (`/forgot-password`) | 95 → **100** | 99 → **100** | 95 → **100** |
| Przegląd (`/`) | 96 → **100** | 96 → **100** | 96 → **100** |
| Strona serwera (`/servers/{id}`) | 96 → **100** | 96 → **100** | 96 → **100** |
| Historia sprawdzeń | 96 → **100** | 96 → **100** | 96 → **100** |
| Incydenty | 96 → **100** | 96 → **100** | 96 → **100** |
| Ustawienia alertów | 96 → **100** | 96 → **100** | 96 → **100** |
| Dodaj serwer (okno dialogowe) | 95 → **100** | 95 → **100** | 95 → **100** |
| Konto | 96 → **100** | 96 → **100** | 99 → **100** |
| Użytkownicy (administrator) | 96 → **100** | 96 → **100** | 96 → **100** |

| Przed poprawkami | Po poprawkach |
|---|---|
| ![Lighthouse przed: 96](docs/wcag/lighthouse-overview-before.webp) | ![Lighthouse po: 100](docs/wcag/lighthouse-overview-after.webp) |

Pełne raporty przeglądu: [przed](docs/wcag/lighthouse-overview-before.html), [po](docs/wcag/lighthouse-overview-after.html), [po, tryb ciemny](docs/wcag/lighthouse-overview-dark-after.html) (do otwarcia w przeglądarce po pobraniu); wyniki i znalezione problemy wszystkich 66 audytów: [`docs/wcag/lighthouse-scores.json`](docs/wcag/lighthouse-scores.json).

**Naprawione problemy:**

| Problem (reguła) | Gdzie | Poprawka |
|---|---|---|
| Za mały kontrast tekstu (`color-contrast`, wymagane 4,5:1) — 38 elementów | tryb jasny: zielone i czerwone plakietki statusu, baner i karta trwającej awarii (3,7–4,3:1), drobne etykiety wykresów i tagi (3,1:1); tryb ciemny: fioletowy tekst na fioletowym tle — plakietki, filtry, rola (4,3:1), szare etykiety (3,7:1) | ciemniejsze kolory w zmiennych motywu (`public/styles/base.css`): zielony `#0a7d5a → #086a4c`, czerwony `#c0392b → #a93226`, szary tekst `#5f6b6e → #56615f` i `#8a9497 → #66706f`; w trybie ciemnym jaśniejsze tło akcentu (krycie 28% → 20%) i szary `#6f6c7d → #8a8799`. Każda para sprawdzona na białej karcie i szarym tle strony: teraz min. 4,7:1 |
| Rola ARIA na niedozwolonym elemencie (`aria-allowed-role`) | przełącznik PL / EN na każdej stronie: `role="group"` na `<form>` | grupa przeniesiona na `<div role="group">` wewnątrz formularza (`src/views/_languageSwitch.html.php`) |
| Widoczny tekst poza nazwą dostępną (`label-content-name-mismatch`) | przyciski „EN” / „PL” miały `aria-label="English"` / `"Polski"`, więc sterowanie głosem („kliknij EN”) nie działało | bez `aria-label`: widoczny skrót + ukryta dla oczu nazwa języka, czytnik słyszy „EN English” |
| Link rozpoznawalny tylko po kolorze (`link-in-text-block`) | link „ustawień alertów” w treści okna „Dodaj serwer” (kontrast z tekstem obok 1,1:1) | linki w zdaniach są podkreślone (`public/styles/base.css`) |

**Sprawdzone dodatkowo** (Lighthouse wymienia je jako „do sprawdzenia ręcznie”), skryptem sterującym prawdziwą przeglądarką:

- **Klawiatura:** na wszystkich 11 stronach, w obu motywach, przejście klawiszem Tab przez całą stronę — każdy aktywny element pokazuje wyraźną ramkę fokusu (`:focus-visible`), kolejność zgodna z układem, nigdzie fokus nie utyka; pierwszy przystanek na stronach aplikacji to link „Przejdź do treści”. Okno dialogowe trzyma fokus w sobie, dopóki go nie zamkniesz (Esc).
- **Obrazy i ikony:** ikony są dekoracyjne (`aria-hidden="true"`), a przyciski z samą ikoną mają nazwę (`aria-label`); zdjęcie profilowe ma pusty `alt`, bo obok zawsze jest imię i nazwisko.
- **Formularze:** każde pole ma etykietę `<label>`, błędy są pod polem i powiązane z nim (`aria-invalid`, `aria-describedby`), komunikaty po akcjach bez przeładowania trafiają do regionu `aria-live`.
- **Responsywność:** strony sprawdzone na 14 szerokościach od 320 do 1440 px — bez poziomego przewijania (poprawione przy okazji: szerokie tabele na tabletach 901–1024 px, patrz [Zrzuty ekranu](#zrzuty-ekranu)).
- **Inne:** atrybut `lang` strony zgodny z wybranym językiem, preferencja `prefers-reduced-motion` wyłącza animacje, tryb ciemny ustawiany atrybutem `data-theme` przed wyrenderowaniem strony.

## Security Bingo

| # | Zabezpieczenie | Jak jest zrobione | Dowód (kod, test) |
|---|---|---|---|
| 1 | Hashowanie haseł | Argon2id (`password_hash`), automatyczny rehash przy logowaniu, gdy parametry się zmienią; przy nieznanym e-mailu sprawdzany jest skrót-atrapa, żeby czas odpowiedzi nie zdradzał, czy konto istnieje | `src/core/Password.php` (`hash()`, `verify()`, `needsRehash()`), `PasswordTest` |
| 2 | Zapytania parametryzowane | wszystkie zapytania przez PDO `prepare()` + `execute()` z prawdziwymi prepared statements (`ATTR_EMULATE_PREPARES = false`); dane użytkownika nigdy nie są doklejane do SQL | `src/core/Database.php`, `src/repositories/*` |
| 3 | Walidacja danych na serwerze | każdy formularz sprawdzany w PHP (adres serwera wg protokołu, e-mail, hasło, próg alertów, plik); walidacja w przeglądarce to tylko wygoda | `src/forms/ServerForm.php`, `Password::problem()`, `AlertSettingsController::save()`, `ServerFormTest`, `PasswordTest` |
| 4 | Kodowanie wyjścia (XSS) | każda wartość w HTML przez `e()` (`htmlspecialchars`, `ENT_QUOTES`); JSON w stronie z `JSON_HEX_TAG`; w JavaScripcie tylko `textContent`, nigdy `innerHTML` z danych | `src/core/helpers.php` (`e()`), `src/views/_scriptMessages.html.php`, `public/scripts/modules/toast.js`, `HelpersTest` |
| 5 | Autoryzacja na serwerze | `requireAuth()` / `requireAdmin()` przed każdą chronioną akcją; własność sprawdzana w SQL (`WHERE id = $1 AND user_id = $2`); `401` dla JSON bez sesji, `403` bez roli, `404` dla cudzych zasobów; ukrycie linku w menu to tylko wygoda | `src/controllers/AppController.php`, `ServerRepository::findForUser()`, [Role i panel administratora](#role-i-panel-administratora) |
| 6 | Ochrona formularzy (CSRF) | losowy token sesji (32 bajty) w każdym formularzu `POST` i żądaniu Fetch, porównanie stałoczasowe (`hash_equals`); ciasteczko sesji `SameSite=Lax` | `src/core/Csrf.php`, `AppController::requireValidCsrfToken()` |
| 7 | Bezpieczny upload | typ z zawartości pliku (`finfo`), zgodne rozszerzenie, limit rozmiaru i wymiarów przed dekodowaniem, obraz rysowany od nowa (WebP, bez metadanych i doklejonego kodu), losowa nazwa, katalog poza `public/`, dostęp tylko dla właściciela i admina | `src/uploads/AvatarProcessor.php`, `src/uploads/AvatarStorage.php`, `AccountController::avatar()`, `AvatarProcessorTest`, `AvatarStorageTest`, [Konto i zdjęcie profilowe](#konto-i-zdjęcie-profilowe) |
| 8 | Bezpieczna sesja | ciasteczko `HttpOnly`, `Secure`, `SameSite=Lax`; `use_strict_mode`; nowy identyfikator po zalogowaniu i wylogowaniu (session fixation); zmiana hasła kończy wszystkie inne sesje | `src/core/Session.php`, `src/core/Auth.php` |
| 9 | Limit prób logowania | 5 prób na e-mail z jednego IP i 20 prób z jednego IP w ciągu 15 minut, potem odczekanie | `src/core/LoginThrottle.php`, [Log logowań](#log-logowań) |
| 10 | Brak ujawniania kont | ten sam komunikat przy złym haśle i nieznanym e-mailu; rejestracja na istniejący adres wysyła e-mail do właściciela zamiast błędu; prośba o reset hasła ma zawsze tę samą odpowiedź | `AuthController::handleLogin()`, `AuthController::handleRegister()`, `PasswordResetController::sendLink()` |
| 11 | „Zapamiętaj mnie” | ciasteczko `selector:validator`; w bazie tylko skrót SHA-256 walidatora, porównanie `hash_equals`, ważność 30 dni, wylogowanie usuwa token | `src/core/RememberMe.php` |
| 12 | Reset hasła | losowy token, w bazie tylko jego skrót, ważny 60 minut i jednorazowo, limit 3 próśb na e-mail i 10 na IP na godzinę, link usuwany z zapisanej treści e-maila, `Referrer-Policy: no-referrer` | `src/controllers/PasswordResetController.php`, `src/repositories/PasswordResetRepository.php`, [Resetowanie hasła](#resetowanie-hasła) |
| 13 | HTTPS | TLS 1.2 / 1.3, HTTP przekierowuje `301` na HTTPS, ciasteczka tylko przez HTTPS | `docker/nginx/nginx.conf.template`, [HTTPS](#https) |
| 14 | Nagłówki bezpieczeństwa | `X-Frame-Options: DENY` (clickjacking), `X-Content-Type-Options: nosniff`, `Permissions-Policy`; strony dla zalogowanych z `Cache-Control: no-store`; zdjęcia profilowe z `Content-Security-Policy: default-src 'none'; sandbox` | `docker/nginx/nginx.conf.template`, `AppController::requireAuth()`, `AccountController::avatar()` |
| 15 | Błędy bez szczegółów | ogólna strona błędu, szczegóły tylko w logu; `display_errors = Off`, `zend.exception_ignore_args = On`, parametry z hasłami oznaczone `#[\SensitiveParameter]` | `src/core/ErrorHandler.php`, `docker/php/conf.d/dictator.ini`, [Błędy](#błędy) |
| 16 | Log bezpieczeństwa | zdarzenia `security:` (logowania, odmowy dostępu, zmiany ról, odrzucone uploady) jako JSON — bez haseł, odporne na podrobienie wpisu | `src/core/SecurityLog.php`, `SecurityLogTest`, [Log logowań](#log-logowań) |
| 17 | Sekrety poza repozytorium | hasła i porty tylko w `.env` (w `.gitignore`), klucz certyfikatu w `.gitignore`, eksport bazy bez danych osobowych i haseł serwera | `.gitignore`, `.env.example`, `bin/export-sql.php` |
| 18 | E-maile bez wstrzyknięć | adres z nową linią lub znakami sterującymi jest odrzucany, nowe linie w temacie zamieniane na spacje (nie dodadzą nagłówka), treść kodowana quoted-printable | `src/mail/SmtpMailer.php`, `SmtpMailerTest` |
| 19 | Role nadawane tylko z serwera | nie ma formularza, który daje rolę administratora; nadaje ją skrypt CLI, zmiana trafia do logu | `bin/make-admin.php`, [Role i panel administratora](#role-i-panel-administratora) |

Każdy punkt można sprawdzić ręcznie (np. `curl -I https://localhost:8443/login -k` pokazuje nagłówki, `POST` bez tokenu kończy się komunikatem o wygasłej sesji, `/servers/{cudze id}` → `404`). Szczegóły wybranych mechanizmów:

### Log logowań

Każda próba logowania zapisuje jedną linię `security:` w logu `php` — bez hasła. Linia zawiera czas (UTC), adres e-mail, adres IP i, jeśli konto istnieje, `user_id`:

```
security: login_failed {"time":"2026-12-03T14:02:11Z","reason":"wrong_password","email":"jan@example.com","ip":"172.18.0.1","user_id":1}
```

| Zdarzenie | Kiedy |
|---|---|
| `login_failed` | nieudane logowanie; `reason`: `wrong_password`, `unknown_email`, `invalid_email` lub `password_too_long` |
| `login_blocked` | próba odrzucona przez limit prób (`retry_after` w sekundach) |
| `login_succeeded` | udane logowanie (`remember`: czy zaznaczono „Keep me signed in”) |

Odwiedzający zawsze widzi ten sam komunikat; powód jest tylko w logu. Wartości są zapisane jako JSON, więc wpisany „e-mail” ze znakami nowej linii nie podrobi kolejnych wpisów, a zbyt długie wartości są ucinane. Przeglądanie:

```bash
docker compose logs php | grep "security: login_failed"
```

Log zawiera adresy e-mail i IP (dane osobowe), więc dostęp do niego powinien mieć tylko administrator. Tabela `login_attempts` służy wyłącznie do limitu prób i jest czyszczona po dobie; trwałym śladem jest log.

### Rejestracja

Formularz rejestracji odpowiada zawsze tak samo („Check …, we have sent you an email”) i przekierowuje na stronę logowania, więc nie da się nim sprawdzić, kto ma konto.

- Nowy adres: konto jest tworzone, a na adres trafia e-mail powitalny „Your account is ready”.
- Adres, który ma już konto (bez względu na wielkość liter): nic nie jest tworzone ani zmieniane, a właściciel dostaje e-mail „You already have an account” z linkami do logowania i resetu hasła — najwyżej jeden na godzinę, żeby formularza nie dało się użyć do zasypywania czyjejś skrzynki.
- Hasło jest hashowane w obu przypadkach, a e-maile wysyła worker, więc czas odpowiedzi też niczego nie zdradza.

Ograniczenie: konta nie wymagają potwierdzenia adresu e-mail, więc ktoś, kto zarejestruje cudzy adres i spróbuje się zalogować swoim hasłem, wciąż może wywnioskować, czy konto istniało wcześniej. Pełne rozwiązanie to aktywacja konta linkiem z e-maila.

### Resetowanie hasła

Na stronie logowania link „Forgot password?” prowadzi do `/forgot-password`. Po podaniu adresu e-mail aplikacja wysyła (przez workera, w środowisku developerskim do Mailpita) link do ustawienia nowego hasła.

- Odpowiedź jest zawsze taka sama, więc formularza nie da się użyć do sprawdzania, kto ma konto.
- Link działa raz i wygasa po 60 minutach; nowa prośba unieważnia poprzedni link. W bazie zapisywany jest tylko skrót (SHA-256) tokenu, a treść wysłanego e-maila z linkiem jest usuwana z tabeli `notifications`.
- Limit: 3 prośby na adres e-mail i 10 na adres IP w ciągu godziny.
- Po zmianie hasła wszystkie inne sesje (także „Keep me signed in”) są kończone, a właściciel konta dostaje e-mail „Your password was changed”.

### Role i panel administratora

Każde konto ma rolę zapisaną w kolumnie `users.role`:

| Rola | Co może |
|---|---|
| `user` (domyślna) | zarządza własnymi serwerami, incydentami i ustawieniami alertów |
| `admin` | to samo, a dodatkowo widzi stronę **Users** (`/admin/users`): listę wszystkich kont z ich serwerami i statusami (tylko do odczytu) |

Nowe konta zawsze dostają rolę `user`. Administratora nadaje się z poziomu serwera, nie przez formularz:

```bash
docker compose exec php php bin/make-admin.php twoj@email.com            # nadaje rolę admin
docker compose exec php php bin/make-admin.php twoj@email.com --revoke   # odbiera ją
```

Rola jest odczytywana z bazy przy każdym żądaniu, więc zmiana działa od razu, także w otwartej sesji. Zmiana roli trafia do logu jako `security: role_changed`.

Uprawnienia sprawdza backend (`AppController::requireAuth()` i `requireAdmin()`), a nie ukrycie linku w menu:

| Sytuacja | Odpowiedź |
|---|---|
| niezalogowany otwiera chronioną stronę | `303` → `/login` |
| niezalogowany wysyła żądanie oczekujące JSON (`Accept: application/json`) | `401` z nagłówkiem `WWW-Authenticate` i błędem w JSON |
| zalogowany użytkownik bez roli admin otwiera `/admin/users` | `403` (strona błędu albo JSON), wpis `security: access_denied` w logu |
| ktoś otwiera cudzy serwer (`/servers/{id}`) | `404` — tak samo jak nieistniejący, żeby nie dało się sprawdzać, które serwery istnieją |

Strony dla zalogowanych mają nagłówek `Cache-Control: no-store`, więc po wylogowaniu przycisk „Wstecz” nie pokaże ich z pamięci przeglądarki.

### Konto i zdjęcie profilowe

Strona **Account** (`/account`, link pod awatarem w menu bocznym; na telefonie awatar w nagłówku) pokazuje dane konta i pozwala dodać, zmienić albo usunąć zdjęcie profilowe. Zdjęcie widać obok nazwy użytkownika w menu oraz na stronie administratora **Users**.

Upload jest traktowany jako niezaufane dane:

| Zabezpieczenie | Jak |
|---|---|
| typ pliku | tylko JPG, PNG i WebP; typ jest odczytywany z **zawartości** pliku (`finfo`), a nie z nagłówka `Content-Type` ani nazwy; rozszerzenie musi pasować do typu (`zdjecie.png.php`, PNG nazwany `.jpg` → odrzucone) |
| rozmiar | do 5 MB (`AvatarProcessor::MAX_BYTES`), sprawdzane też w przeglądarce przed wysłaniem; limity PHP (8 MB) i Nginx (9 MB) są wyższe, żeby za duży plik dostał czytelny komunikat zamiast surowego błędu |
| wymiary | najwyżej 6000 px na bok i 16 mln pikseli — sprawdzane z nagłówka obrazu **przed** dekodowaniem, więc mały plik udający 50 000 × 50 000 px nie zajmie pamięci serwera |
| zawartość | obraz jest **rysowany od nowa** (GD): środkowy kwadrat, 256 × 256 px, WebP. Z oryginału nie zostaje nic poza pikselami — ani doklejony skrypt (plik będący jednocześnie PNG i PHP), ani metadane EXIF, np. miejsce zrobienia zdjęcia. Zdjęcia z telefonu są obracane zgodnie z EXIF |
| nazwa i miejsce | losowa nazwa (`<32 znaki hex>.webp`) nadawana przez aplikację, nigdy nazwa od użytkownika. Pliki leżą w wolumenie Dockera `uploads` (`/var/lib/dictator/uploads/avatars`), **poza** `public/`, więc Nginx ich nie serwuje i nic z nich nie może zostać wykonane jako PHP |
| dostęp | `GET /avatars/{id}` wydaje zdjęcie tylko jego właścicielowi i administratorom; innym odpowiada `404` (jak przy cudzych serwerach). Odpowiedź ma `Content-Type: image/webp`, `X-Content-Type-Options: nosniff` i `Cache-Control: private` |
| formularze | `POST /account/avatar` i `POST /account/avatar/delete` wymagają tokenu CSRF; odrzucone pliki trafiają do logu jako `security: avatar_rejected` (z powodem) |

Zmiana zdjęcia usuwa poprzedni plik, a adres zdjęcia (`/avatars/{id}?v=…`) zmienia się przy każdej zmianie, więc przeglądarka nie pokaże starej wersji z pamięci. W bazie zapisana jest tylko nazwa pliku (`users.avatar`).

Wolumen `uploads` przetrwa `docker compose down`; `docker compose down -v` usuwa go razem z bazą.

## Zadanie CRON i wysyłka e-mail

Dwa mechanizmy działające bez udziału użytkownika: codzienne zadanie CRON czyszczące nieaktualne dane oraz wysyłka e-maili (alerty o awariach i powrotach, e-maile kont) przez SMTP — w developmencie do Mailpit.

### Codzienne czyszczenie danych

Aplikacja ciągle dopisuje dane, które po czasie nie są już do niczego potrzebne: wyniki sprawdzeń, nieudane logowania, wygasłe linki i tokeny, stare e-maile, nieużywane pliki zdjęć. Zadanie `bin/cleanup.php` raz dziennie je usuwa, żeby tabele i katalog uploadów nie rosły w nieskończoność i żeby nie trzymać dłużej niż trzeba danych osobowych (adresy IP, treści e-maili).

| Co | Usuwane, gdy | Dlaczego można |
|---|---|---|
| `checks` | starsze niż 90 dni | historia sprawdzeń w aplikacji sięga 90 dni |
| `login_attempts` | starsze niż 1 dzień | limity logowania patrzą na ostatnie 15 minut |
| `password_reset_requests` | starsze niż 1 dzień | limity resetu hasła patrzą na ostatnią godzinę |
| `password_resets` | wygasły ponad dzień temu | link działa 60 minut |
| `remember_tokens` | wygasłe | „Zapamiętaj mnie” działa 30 dni |
| `notifications` (e-maile kont: testowe, powitalne, o haśle) | wysłane lub nieudane ponad 30 dni temu | nie są częścią historii incydentu; e-maile incydentów zostają, a oczekujące na wysłanie nigdy nie są usuwane |
| `cleanup_runs` | starsze niż 90 dni | dziennik samego zadania |
| pliki w `uploads/avatars` | nieużywane przez żadne konto, starsze niż godzina | np. zdjęcie, którego nie udało się usunąć przy zmianie, przerwany upload (`.part`); godzina zapasu chroni upload w toku |

Żadna funkcja aplikacji nie zależy od tego, czy zadanie już działało: zapytania i tak pomijają wygasłe dane (np. stary token „Zapamiętaj mnie” nie zaloguje nikogo, nawet zanim zostanie usunięty). Reguły są w jednym miejscu: `Cleanup::standardTasks()` w `src/maintenance/Cleanup.php`.

**Harmonogram.** Usługa `cron` w Docker Compose uruchamia `crond` (busybox) z plikiem `docker/cron/crontab`: codziennie o **03:15 UTC** (`15 3 * * *`). Zadanie działa jako użytkownik `www-data`, nie `root`. Godzinę można zmienić zmienną `CLEANUP_SCHEDULE` w `.env` (pięć pól crona, np. `0 */6 * * *`).

**Ręczne uruchomienie:**

```bash
docker compose exec php php bin/cleanup.php --dry-run   # tylko policz, co zostałoby usunięte
docker compose exec php php bin/cleanup.php             # wyczyść teraz
```

**Wynik i log.** Zadanie wypisuje jedną linię na każdą część, a na końcu linię JSON do logu:

```text
checks                   removed 1204
login_attempts           removed 3
...
Removed: 1210 in total, 41 ms
cleanup: {"time":"2026-12-15T03:15:00Z","status":"ok","dry_run":false,"removed":{"checks":1204,...},"total":1210,"errors":{},"duration_ms":41}
```

Uruchomienia przez crona trafiają do logu kontenera (`docker compose logs cron`), a każde prawdziwe uruchomienie jest też zapisywane w tabeli `cleanup_runs` (start, koniec, status, ile usunięto). Ostatnie widać na stronie administratora **Users** („Daily cleanup ran 3h ago: 1,210 expired items removed”). Kod wyjścia: `0` — wszystko się udało, `1` — któraś część się nie powiodła (pozostałe i tak się wykonują), `2` — błędna opcja.

**Bezpieczne ponowienie.** Każda część usuwa tylko dane spełniające warunek, więc drugie uruchomienie zaraz po pierwszym nic nie usuwa i niczego nie psuje. Duże tabele są czyszczone partiami po 5000 wierszy w osobnych krótkich transakcjach, więc przerwane zadanie zostawia spójny stan i następne kończy pracę. Dwa uruchomienia nigdy nie działają naraz: blokada w bazie (`pg_try_advisory_lock`) sprawia, że drugie tylko zgłasza „Another cleanup is still running” i kończy się kodem `0`.

**Jak przetestować harmonogram:**

```bash
CLEANUP_SCHEDULE="* * * * *" docker compose up -d cron   # co minutę (tylko na czas testu)
docker compose logs -f cron                              # po chwili pojawi się wynik zadania
docker compose up -d cron                                # z powrotem 03:15 UTC
```

W PowerShell: `$env:CLEANUP_SCHEDULE = "* * * * *"; docker compose up -d cron`, a na koniec `Remove-Item Env:CLEANUP_SCHEDULE; docker compose up -d cron`.

Ostatnie uruchomienia w bazie: `SELECT started_at, status, removed FROM cleanup_runs ORDER BY started_at DESC LIMIT 5;`

### Powiadomienia e-mail (Mailpit)

Gdy otwiera się incydent, worker wysyła e-mail „… is DOWN”, a po powrocie serwera — „… is back up” (o ile serwer ma włączone alerty, a dany typ jest włączony w Alert settings). Adres odbiorcy, rodzaje powiadomień i próg błędów ustawia się na stronie **Alert settings**; jest tam też przycisk „Send test email”.

W środowisku developerskim wszystkie e-maile przechwytuje **Mailpit** — nic nie trafia do prawdziwych skrzynek. Skrzynka: http://localhost:8025

- Każdy e-mail jest zapisywany w tabeli `notifications` w tej samej transakcji co incydent, więc nie zginie przy awarii workera.
- Gdy serwer pocztowy nie odpowiada, worker ponawia wysyłkę po 1, 5, 15 i 60 minutach; po 5 nieudanych próbach e-mail jest oznaczany jako nieudany.
- Linki w e-mailach prowadzą do `APP_URL` z `.env`.

**Uwaga:** klient SMTP jest minimalny — bez szyfrowania (TLS) i logowania, czego wymaga Mailpit. Do wysyłki przez prawdziwego dostawcę poczty trzeba by dodać STARTTLS i uwierzytelnianie.

## Deploy

Aplikacja nie jest wdrożona pod publicznym adresem — zgodnie z ustaleniem z prowadzącym to kryterium nie obowiązuje w tym projekcie. Uruchamia się w całości lokalnie przez Docker Compose ([Uruchomienie przez Docker](#uruchomienie-przez-docker)).

Wdrożenie na serwer z Dockerem wymagałoby przede wszystkim konfiguracji i dwóch małych zmian w kodzie:

- własna domena i certyfikat (np. Let's Encrypt) w `docker/nginx/certs/`, nagłówek `Strict-Transport-Security` w `docker/nginx/nginx.conf.template`;
- `.env` z silnymi hasłami, `APP_DEBUG=false` i `APP_URL` z adresem domeny;
- prawdziwy serwer SMTP zamiast Mailpit (`SMTP_HOST`, `SMTP_PORT` w `docker-compose.yaml`) — klient SMTP trzeba by rozszerzyć o STARTTLS i logowanie ([Powiadomienia e-mail](#powiadomienia-e-mail-mailpit));
- bez usług `pgadmin` i `testtarget`; worker łączy się z każdym adresem podanym przez użytkownika, więc w publicznej instalacji trzeba by dodać blokadę adresów sieci wewnętrznej (SSRF, patrz [Worker](#worker-sprawdzający-serwery)).
