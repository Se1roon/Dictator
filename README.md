# Dictator - Uptime monitor

Dictator will watch your servers and let you know when they are down.

## Funkcje



## Tech stack

| Warstwa | Technologie |
|---|---|
| Backend | PHP 8.3 |
| Serwer HTTP | Nginx |
| Baza danych | PostgreSQL 17 |
| Konteneryzacja | Docker Compose |

## Szybki start

```bash
git clone https://github.com/Se1roon/Dictator.git 
cd Dictator 
cp .env.example .env 
docker compose up --build -d
```

Aplikacja: https://localhost:8443 (http://localhost:8080 tylko przekierowuje na HTTPS).

Baza danych jest dostępna z hosta pod `localhost:5432` (port można zmienić przez `POSTGRES_HOST_PORT` w `.env`).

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

### pgAdmin

Panel do przeglądania bazy: http://localhost:5050 (port: `PGADMIN_HOST_PORT` w `.env`).

1. Zaloguj się danymi `PGADMIN_EMAIL` i `PGADMIN_PASSWORD` z `.env`.
2. Serwer „Dictator” jest już dodany. Przy pierwszym połączeniu podaj `POSTGRES_PASSWORD` z `.env` i zaznacz „Save password”.

pgAdmin działa tylko lokalnie (port dostępny wyłącznie z `localhost`). Jego ustawienia są zapisywane w wolumenie `pgadmin-data`.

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

### Worker sprawdzający serwery

Usługa `worker` (`bin/worker.php`) sprawdza każdy aktywny serwer co ustawiony interwał:

- HTTP/HTTPS: zapytanie `GET` (maks. 5 przekierowań); odpowiedź 2xx oznacza, że serwer działa.
- TCP: samo nawiązanie połączenia z `host:port`.
- Limit czasu: 30 s. Serwer jest oznaczany jako „Down” dopiero po kilku nieudanych sprawdzeniach z rzędu (domyślnie 2, do zmiany w Alert settings).
- Wyniki trafiają do tabeli `checks`; starsze niż 90 dni usuwa codzienne zadanie CRON (niżej).
- Gdy serwer przechodzi w stan „Down”, worker otwiera incydent (od czasu pierwszego nieudanego sprawdzenia); pierwsze udane sprawdzenie go zamyka. Wstrzymanie monitoringu lub zmiana adresu serwera także zamyka trwający incydent.

Worker działa cały czas, więc po zmianie kodu PHP trzeba go zrestartować. Logi pokazują zmiany statusów serwerów:

```bash
docker compose restart worker
docker compose logs -f worker
```

**Uwaga:** worker łączy się z każdym adresem podanym przez użytkownika, także wewnętrznym (`localhost`, usługi w sieci Dockera). To przydatne przy monitorowaniu własnej infrastruktury, ale w publicznej, wieloużytkownikowej instalacji pozwalałoby użytkownikom sprawdzać sieć wewnętrzną serwera (SSRF).

### Zadanie CRON: codzienne czyszczenie danych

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

### Tłumaczenia (PL / EN)

Interfejs, komunikaty walidacji i błędów oraz e-maile są dostępne po polsku i po angielsku. Przełącznik **EN | PL** jest na stronach logowania (lewy górny róg) i w aplikacji (górny pasek; na telefonie w nagłówku).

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

### Import bazy i dane demonstracyjne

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

#### Konta demonstracyjne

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

### Serwer testowy

Usługa `testtarget` to atrapa serwera do testowania monitoringu (tylko development). W aplikacji dodaj serwer z adresem `http://testtarget:8000/health`, a jego zachowanie zmieniaj w przeglądarce:

- http://localhost:8081/mode/down — odpowiada `503`
- http://localhost:8081/mode/slow — odpowiada po 3 s
- http://localhost:8081/mode/timeout — nie odpowiada przez 35 s (dłużej niż limit)
- http://localhost:8081/mode/up — znowu `200`

Każda nazwa może mieć osobny przełącznik: `/health/<nazwa>` i `/mode/<nazwa>/down` (np. `/health/tests`). Testy automatyczne używają własnej nazwy, więc nie wpływają na serwery dodane ręcznie z adresem `/health`.

Pozostałe ścieżki (np. `/status/500`, `/redirect/3`) są opisane w `docker/testtarget/server.php`.

## Testy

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

## Struktura projektu

Krótki opis najważniejszych katalogów.

## Zasady developmentu

- Branch dla każdej funkcji.
- Małe, logiczne commity.
- Sekrety wyłącznie w .env.
- Repozytoria (`src/repositories`) są singletonami: pobieraj je przez `XRepository::getInstance()`, nie `new` (konstruktor jest chroniony). Wszystkie korzystają z jednego połączenia `Database::connection()`, więc zapytania różnych repozytoriów mogą działać w jednej transakcji.

## Autorzy

- Se1roon — wszystko