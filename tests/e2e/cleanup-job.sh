#!/usr/bin/env bash
# The daily cleanup job (bin/cleanup.php) end to end. Plants an expired and a current row of each kind for
# its own account (owner.cleanup@example.com, IPs from the documentation range 192.0.2.x) and its own
# avatar files, lets the cron container run the job, and checks that exactly the expired data went.
# Note: the job itself also removes whatever else has expired in the database, as it does every night.
# The cron container is recreated twice (every-minute schedule for the test, then the configured one).
source "$(dirname "$0")/lib.sh"

EMAIL=owner.cleanup@example.com
UPLOADS=/var/lib/dictator/uploads/avatars
FILES="$TMP/planted-files"
: > "$FILES"
exists() { inphp sh -c "test -e $UPLOADS/$1"; }
hex() { inphp php -r 'echo bin2hex(random_bytes(16));'; }
# result <a.b>: a value from the JSON line "cleanup: {...}" that the job prints last
result() {
    inphp php -r '$l = ""; foreach (file("php://stdin") as $x) if (str_starts_with($x, "cleanup: ")) $l = substr($x, 9);
        $v = json_decode($l, true); foreach (explode(".", $argv[1]) as $k) $v = $v[$k] ?? null;
        echo is_bool($v) ? ($v ? "true" : "false") : (is_array($v) ? json_encode($v) : (string) $v);' "$1"
}
schedule() { docker compose logs cron 2>&1 | grep -o 'scheduled at "[^"]*"' | tail -1; }
cleanup() {
    for f in $(cat "$FILES"); do inphp rm -f "$UPLOADS/$f"; done
    mail_delete "to:cleanup@example.com"
    sql "delete from users where email ilike '%.cleanup@example.com'; delete from login_attempts where ip <<= '192.0.2.0/24'; delete from password_reset_requests where ip <<= '192.0.2.0/24'" > /dev/null
}
cleanup

section "planting data: an expired and a current row of each kind"
sql "insert into users (name, email, password_hash) values ('Cleo Cleanup', '$EMAIL', 'x')" > /dev/null
U=$(sql "select id from users where email = '$EMAIL'")
S=$(sql "insert into servers (user_id, name, protocol, endpoint, check_interval_seconds, timeout_seconds, paused_at) values ($U, 'Cleanup test', 'http', 'http://testtarget:8000/status/200', 60, 10, now()) returning id" | head -1)
sql "insert into checks (server_id, checked_at, is_up, response_ms, status_code) values ($S, now() - interval '91 days', true, 100, 200), ($S, now() - interval '89 days', true, 100, 200), ($S, now(), true, 100, 200)" > /dev/null
sql "insert into login_attempts (email, ip, attempted_at) values ('$EMAIL', '192.0.2.1', now() - interval '25 hours'), ('$EMAIL', '192.0.2.1', now() - interval '1 hour')" > /dev/null
sql "insert into password_reset_requests (email, ip, requested_at) values ('$EMAIL', '192.0.2.2', now() - interval '25 hours'), ('$EMAIL', '192.0.2.2', now() - interval '10 minutes')" > /dev/null
sql "insert into password_resets (user_id, token_hash, expires_at) values ($U, repeat('a', 64), now() - interval '2 days'), ($U, repeat('b', 64), now() + interval '30 minutes')" > /dev/null
sql "insert into remember_tokens (user_id, selector, validator_hash, expires_at) values ($U, repeat('c', 24), repeat('c', 64), now() - interval '1 minute'), ($U, repeat('d', 24), repeat('d', 64), now() + interval '29 days')" > /dev/null
I=$(sql "insert into incidents (server_id, started_at, resolved_at, close_reason, cause) values ($S, now() - interval '60 days', now() - interval '59 days', 'recovered', 'HTTP 500') returning id" | head -1)
sql "insert into notifications (user_id, incident_id, kind, recipient, subject, body, status, created_at, next_attempt_at) values
  ($U, null, 'test', '$EMAIL', 'old test', 'b', 'sent', now() - interval '40 days', now()),
  ($U, null, 'welcome', '$EMAIL', 'old welcome', 'b', 'failed', now() - interval '40 days', now()),
  ($U, null, 'test', '$EMAIL', 'old but pending', 'b', 'pending', now() - interval '40 days', now() + interval '1 day'),
  ($U, null, 'test', '$EMAIL', 'recent test', 'b', 'sent', now() - interval '5 days', now()),
  ($U, $I, 'down', '$EMAIL', 'old incident email', 'b', 'sent', now() - interval '60 days', now())" > /dev/null
OLD_RUN=$(sql "insert into cleanup_runs (started_at, finished_at, status) values (now() - interval '100 days', now() - interval '100 days', 'ok') returning id" | head -1)
check "planted rows" '[ -n "$U" ] && [ -n "$S" ] && [ -n "$I" ] && [ -n "$OLD_RUN" ]'

OLD_UNUSED=$(hex).webp
FRESH_UNUSED=$(hex).webp
USED=$(hex).webp
PART=$(hex).webp.part
FOREIGN=keep-me-$(hex).txt
printf '%s\n' "$OLD_UNUSED" "$FRESH_UNUSED" "$USED" "$PART" "$FOREIGN" >> "$FILES"
inphp php -r '
    $d = "/var/lib/dictator/uploads/avatars";
    foreach ([[$argv[1], 7200], [$argv[2], 60], [$argv[3], 7200], [$argv[4], 7200], [$argv[5], 7200]] as [$f, $age]) {
        file_put_contents("$d/$f", "x"); touch("$d/$f", time() - $age); chown("$d/$f", "www-data");
    }' "$OLD_UNUSED" "$FRESH_UNUSED" "$USED" "$PART" "$FOREIGN"
sql "update users set avatar = '$USED' where id = $U" > /dev/null
check "planted files" 'exists $OLD_UNUSED && exists $FRESH_UNUSED && exists $USED && exists $PART && exists $FOREIGN'
RUNS_BEFORE=$(sql "select count(*) from cleanup_runs")

section "dry run"
OUT=$(inphp php bin/cleanup.php --dry-run)
CODE=$?
check "exit 0, says nothing is removed" '[ $CODE -eq 0 ] && [[ "$OUT" == *"dry run, nothing is removed"* ]]'
check "  counts at least the planted expired data" '[ "$(result removed.checks <<< "$OUT")" -ge 1 ] && [ "$(result removed.account_emails <<< "$OUT")" -ge 2 ] && [ "$(result removed.avatar_files <<< "$OUT")" -ge 2 ] && [ "$(result dry_run <<< "$OUT")" = true ]'
check "  nothing removed, no run recorded" '[ "$(sql "select count(*) from checks where server_id = $S")" = 3 ] && exists $OLD_UNUSED && [ "$(sql "select count(*) from cleanup_runs")" = "$RUNS_BEFORE" ]'

section "cron runs it (every minute, for this test only)"
CONFIGURED=$(schedule)
LAST_RUN=$(sql "select coalesce(max(id), 0) from cleanup_runs")
CLEANUP_SCHEDULE='* * * * *' docker compose up -d --no-deps cron > /dev/null 2>&1
check "cron container uses the test schedule" '[ "$(schedule)" = "scheduled at \"* * * * *\"" ]'
check "the job ran by itself within about a minute" 'wait_for 80 "select count(*) >= 1 from cleanup_runs where id > $LAST_RUN"'
sleep 2
LOG=$(docker compose logs cron 2>&1) # before restoring: recreating the container starts a new log
docker compose up -d --no-deps cron > /dev/null 2>&1
check "configured schedule restored ($CONFIGURED)" '[ "$(schedule)" = "$CONFIGURED" ]'
check "its output is in the container log (per task + JSON line)" 'grep -Eq "login_attempts +removed [0-9]+" <<< "$LOG" && [[ "$LOG" == *"cleanup: {"* ]]'
check "  ran as www-data, not root" '[ "$(docker compose exec -T cron sh -c "su -s /bin/sh www-data -c \"id -un\"")" = www-data ] && ! [[ "$LOG" == *"Permission denied"* ]]'
check "run recorded: status ok, with counts" '[ "$(sql "select status from cleanup_runs where id > $LAST_RUN order by id limit 1")" = ok ] && [ "$(sql "select (removed->>'"'"'checks'"'"')::int >= 1 from cleanup_runs where id > $LAST_RUN order by id limit 1")" = t ]'

section "exactly the expired data is gone"
check "checks: 91 days gone; 89 days and today kept" '[ "$(sql "select string_agg(extract(day from now() - checked_at)::int::text, '"'"','"'"' order by checked_at) from checks where server_id = $S")" = "89,0" ]'
check "login attempts: 25 h gone, 1 h kept" '[ "$(sql "select count(*) from login_attempts where ip = '"'"'192.0.2.1'"'"'")" = 1 ]'
check "reset requests: 25 h gone, 10 min kept" '[ "$(sql "select count(*) from password_reset_requests where ip = '"'"'192.0.2.2'"'"'")" = 1 ]'
check "reset links: expired 2 days ago gone, valid kept" '[ "$(sql "select string_agg(left(token_hash, 1), '"'"','"'"') from password_resets where user_id = $U")" = b ]'
check "remember tokens: expired gone, valid kept" '[ "$(sql "select string_agg(left(selector, 1), '"'"','"'"') from remember_tokens where user_id = $U")" = d ]'
check "emails: old test + old failed welcome gone; pending, recent and incident email kept" '[ "$(sql "select string_agg(subject, '"'"','"'"' order by subject) from notifications where user_id = $U")" = "old but pending,old incident email,recent test" ]'
check "incident itself untouched" '[ "$(sql "select count(*) from incidents where id = $I")" = 1 ]'
check "cleanup_runs: the 100-day-old row gone" '[ "$(sql "select count(*) from cleanup_runs where id = $OLD_RUN")" = 0 ]'
check "avatar files: old unused + old .part gone" '! exists $OLD_UNUSED && ! exists $PART'
check "  kept: the one in use, a fresh one (upload in progress), a foreign file" 'exists $USED && exists $FRESH_UNUSED && exists $FOREIGN'
check "account and server untouched" '[ "$(sql "select count(*) from users where id = $U")" = 1 ] && [ "$(sql "select count(*) from servers where id = $S")" = 1 ]'

section "safe to run again"
OUT=$(inphp php bin/cleanup.php)
CODE=$?
check "second run: exit 0, nothing left to remove" '[ $CODE -eq 0 ] && [ "$(result total <<< "$OUT")" = 0 ] && [ "$(result status <<< "$OUT")" = ok ]'
check "  kept data still there" '[ "$(sql "select count(*) from checks where server_id = $S")" = 2 ] && exists $USED && exists $FRESH_UNUSED'

section "never two at once"
docker compose exec -T db sh -c "psql -U \"\$POSTGRES_USER\" -d \"\$POSTGRES_DB\" -tA -c 'select pg_advisory_lock(4207562), pg_sleep(6)'" > /dev/null 2>&1 &
HOLDER=$!
sleep 2
OUT=$(inphp php bin/cleanup.php)
CODE=$?
check "while another run holds the lock: skipped, exit 0" '[ $CODE -eq 0 ] && [[ "$OUT" == *"Another cleanup is still running"* ]] && [ "$(result status <<< "$OUT")" = skipped ]'
wait $HOLDER
OUT=$(inphp php bin/cleanup.php)
CODE=$?
check "  lock released afterwards: runs normally" '[ $CODE -eq 0 ] && [ "$(result status <<< "$OUT")" = ok ]'

section "command line"
inphp php bin/cleanup.php --nope > /dev/null 2>&1
CODE=$?
check "unknown option: exit 2 with usage" '[ $CODE -eq 2 ]'
OUT=$(inphp php bin/cleanup.php --help)
CODE=$?
check "--help: exit 0, usage" '[ $CODE -eq 0 ] && [[ "$OUT" == *"Usage:"* ]]'
check "not reachable over HTTP" '[ "$(curl -sk -o /dev/null -w "%{http_code}" "$BASE/bin/cleanup.php")" = 404 ]'

cleanup
check "cleanup" '[ "$(sql "select count(*) from users where email ilike '"'"'%.cleanup@example.com'"'"'")" = 0 ] && ! exists $USED && ! exists $FOREIGN'
finish
