#!/usr/bin/env bash
# database/dictator.sql and bin/import-sql.php. Works only in two scratch databases (dictator_import_test,
# dictator_import_raw) on the same Postgres server, never in the app's database; drops them at the end.
source "$(dirname "$0")/lib.sh"

SCRATCH=dictator_import_test
RAW=dictator_import_raw
FILE=database/dictator.sql
on() {
    local db=$1
    shift
    docker compose exec -T db sh -c "psql -U \"\$POSTGRES_USER\" -d $db -tA -c \"$*\""
}
# The php container, connected to the scratch database instead of the app's
scratch_php() { docker compose exec -T -e DB_NAME=$SCRATCH php "$@"; }
drop() { docker compose exec -T db sh -c "psql -U \"\$POSTGRES_USER\" -d postgres -tAq -c 'DROP DATABASE IF EXISTS $1 WITH (FORCE)'" > /dev/null 2>&1; }
drop $SCRATCH
drop $RAW
APP_DB=$(inphp sh -c 'echo $DB_NAME')
APP_USERS_BEFORE=$(on "$APP_DB" "select count(*) from users")

section "the file"
check "exists, LF line endings, starts with the header" '[ -s $FILE ] && ! grep -q $'"'"'\r'"'"' $FILE && head -1 $FILE | grep -q "Dictator: database schema and demo data"'
check "schema for every table of the app" '(for t in users remember_tokens login_attempts servers checks incidents alert_settings notifications password_resets password_reset_requests cleanup_runs schema_migrations; do grep -q "CREATE TABLE public.$t " $FILE || exit 1; done)'
check "  every migration recorded as applied" '[ "$(ls migrations/*.sql | wc -l)" -ge 1 ] && (for m in migrations/*.sql; do n=$(basename $m .sql); grep -q "$n" $FILE || exit 1; done)'
check "  trigger function and its 3 triggers, foreign keys with ON DELETE" 'grep -q "CREATE FUNCTION public.set_updated_at()" $FILE && [ "$(grep -c "CREATE TRIGGER" $FILE)" = 3 ] && [ "$(grep -c "ON DELETE CASCADE" $FILE)" -ge 8 ]'
check "no owners, grants or roles of the server it was made on" '! grep -Eq "OWNER TO|GRANT |CREATE ROLE|ALTER ROLE" $FILE'
check "no secrets: the database password is nowhere in it" '[ "$(inphp sh -c "grep -cF \"\$DB_PASSWORD\" /dictator/$FILE")" = 0 ]'
check "only demo addresses (.test) and the app's sender" '! grep -oE "[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[a-z]{2,}" $FILE | sort -u | grep -Ev "@dictator\.test$|^alerts@dictator\.example$" | grep -q .'
check "passwords only as Argon2id hashes (2 accounts)" '[ "$(grep -cF '"'"'$argon2id$'"'"' $FILE)" = 2 ] && ! grep -q "DemoAdmin!2026\|DemoUser!2026" $FILE'

section "bin/import-sql.php"
OUT=$(scratch_php php bin/import-sql.php 2>&1)
CODE=$?
check "without --replace: refuses, exit 1" '[ $CODE -eq 1 ] && [[ "$OUT" == *"Run again with --replace"* ]]'
OUT=$(scratch_php php bin/import-sql.php --replace 2>&1)
CODE=$?
check "with --replace into an empty database: done" '[ $CODE -eq 0 ] && [[ "$OUT" == *"Done: 2 accounts, 5 servers"* ]]'
check "the app's own database was not touched" '[ "$(on "$APP_DB" "select count(*) from users")" = "$APP_USERS_BEFORE" ]'
OUT=$(scratch_php php bin/import-sql.php 2>&1)
check "now refuses and says what would be lost" '[[ "$OUT" == *"including its 2 account(s)"* ]]'
check "the app sees the schema as current (no migration to apply)" '[ "$(scratch_php php bin/migrate.php)" = "Database is up to date." ]'

section "what was imported"
check "two demo accounts: one admin, one user" '[ "$(on $SCRATCH "select string_agg(email || '"'"':'"'"' || role || '"'"':'"'"' || locale, '"'"','"'"' order by email) from users")" = "admin@dictator.test:admin:en,user@dictator.test:user:pl" ]'
check "demo passwords from the README work" '[ "$(scratch_php php -r '"'"'require "src/repositories/UserRepository.php"; require "src/core/Password.php"; $r = UserRepository::getInstance(); $a = $r->findCredentialsByEmail("admin@dictator.test"); $u = $r->findCredentialsByEmail("user@dictator.test"); echo (int) (Password::verify("DemoAdmin!2026", $a->passwordHash) && Password::verify("DemoUser!2026", $u->passwordHash) && !Password::verify("DemoUser!2026", $a->passwordHash));'"'"')" = 1 ]'
check "servers: 4 for the user, 1 for the admin" '[ "$(on $SCRATCH "select string_agg(u.role || '"'"'='"'"' || n, '"'"','"'"' order by u.role) from (select user_id, count(*) n from servers group by user_id) s join users u on u.id = s.user_id")" = "admin=1,user=4" ]'
check "history ends now: newest check within 10 min, oldest ~30 days back" '[ "$(on $SCRATCH "select max(checked_at) > now() - interval '"'"'10 minutes'"'"' and max(checked_at) <= now() and min(checked_at) between now() - interval '"'"'31 days'"'"' and now() - interval '"'"'29 days'"'"' from checks")" = t ]'
check "consistent after the shift: each server's last check = its newest check row" '[ "$(on $SCRATCH "select count(*) from servers s where s.last_checked_at is distinct from (select max(checked_at) from checks c where c.server_id = s.id) and exists (select 1 from checks c where c.server_id = s.id)")" = 0 ]'
check "  incidents cover their failed checks, emails sent after they started" '[ "$(on $SCRATCH "select bool_and(exists (select 1 from checks c where c.server_id = i.server_id and not c.is_up and c.checked_at between i.started_at and i.resolved_at)) and bool_and((select min(sent_at) from notifications n where n.incident_id = i.id) > i.started_at) from incidents i")" = t ]'
check "3 past incidents with down + recovery emails (6)" '[ "$(on $SCRATCH "select count(*) from incidents")" = 3 ] && [ "$(on $SCRATCH "select count(*) from notifications where incident_id is not null")" = 6 ]'
check "accounts joined before their history began" '[ "$(on $SCRATCH "select bool_and(u.created_at <= s.created_at) from servers s join users u on u.id = s.user_id where s.name <> '"'"'Demo · Legacy CRM'"'"'")" = t ]'
check "trigger works in the imported database" '[ "$(on $SCRATCH "update servers set name = name where id = (select min(id) from servers) returning updated_at > now() - interval '"'"'5 seconds'"'"'" | head -1)" = t ]'
check "new rows get fresh ids (sequences restored)" '[ "$(on $SCRATCH "insert into cleanup_runs (started_at, finished_at, status) values (now(), now(), '"'"'ok'"'"') returning id" | head -1)" -ge 1 ]'

section "the documented plain psql import"
docker compose exec -T db sh -c "createdb -U \"\$POSTGRES_USER\" $RAW"
plain_import() { inphp sh -c "PGPASSWORD=\"\$DB_PASSWORD\" psql -h db -U \"\$DB_USER\" -d $RAW --single-transaction -v ON_ERROR_STOP=1 -q -o /dev/null -f $FILE" 2>&1; }
OUT=$(plain_import)
CODE=$?
check "psql --single-transaction into a new empty database: ok" '[ $CODE -eq 0 ] && [ "$(on $RAW "select count(*) from users")" = 2 ]'
OUT=$(plain_import)
CODE=$?
check "  into a database that isn't empty: fails cleanly, nothing changes" '[ $CODE -ne 0 ] && [[ "$OUT" == *"already exists"* ]] && [ "$(on $RAW "select count(*) from users")" = 2 ]'

section "replacing again gives the same result"
OUT=$(scratch_php php bin/import-sql.php --replace 2>&1)
CODE=$?
check "second --replace: same counts" '[ $CODE -eq 0 ] && [[ "$OUT" == *"Done: 2 accounts, 5 servers"* ]] && [ "$(on $SCRATCH "select count(*) from cleanup_runs")" = 0 ]'

drop $SCRATCH
drop $RAW
check "scratch databases dropped" '[ "$(on postgres "select count(*) from pg_database where datname in ('"'"'$SCRATCH'"'"', '"'"'$RAW'"'"')")" = 0 ]'
finish
