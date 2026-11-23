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

Aplikacja: http://localhost:8080

Baza danych jest dostępna z hosta pod `localhost:5432` (port można zmienić przez `POSTGRES_HOST_PORT` w `.env`).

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

## Struktura projektu

Krótki opis najważniejszych katalogów.

## Zasady developmentu

- Branch dla każdej funkcji.
- Małe, logiczne commity.
- Sekrety wyłącznie w .env.

## Autorzy

- Se1roon — wszystko