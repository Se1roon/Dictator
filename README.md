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

Skrypty SQL z `docker/db/init/` uruchamiają się tylko przy pierwszym starcie, gdy wolumen bazy jest pusty. Reset bazy:

```bash
docker compose down -v
docker compose up -d
```

Nowy skrypt SQL można też dograć do istniejącej bazy bez utraty danych (przykład dla `02-remember-tokens.sql`):

```bash
docker compose exec db sh -c 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -f /docker-entrypoint-initdb.d/02-remember-tokens.sql'
```

## Struktura projektu

Krótki opis najważniejszych katalogów.

## Zasady developmentu

- Branch dla każdej funkcji.
- Małe, logiczne commity.
- Sekrety wyłącznie w .env.

## Autorzy

- Se1roon — wszystko