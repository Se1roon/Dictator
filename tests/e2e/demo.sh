#!/usr/bin/env bash
# The demo accounts in the running app: bin/seed-demo.php --accounts, both roles with the passwords from
# the README, the demo server that is always down (incident and alert email), seed-demo for one's own
# account. If the demo accounts existed before (e.g. after importing database/dictator.sql), they stay,
# with freshly generated demo data; otherwise they are deleted at the end. Own account: *.demo@example.com.
source "$(dirname "$0")/lib.sh"

AJ=$(jar admin)
UJ=$(jar user)
DEMO="email in ('admin@dictator.test', 'user@dictator.test')"
HAD_DEMO=$(sql "select count(*) from users where $DEMO")
cleanup() {
    sql "delete from users where email ilike '%.demo@example.com'" > /dev/null
    mail_delete "to:demo@example.com"
    if [ "$HAD_DEMO" = 0 ]; then
        sql "delete from users where $DEMO; delete from login_attempts where $DEMO" > /dev/null
        mail_delete "to:dictator.test"
    fi
}
cleanup
OTHERS_BEFORE=$(sql "select count(*) from users where not ($DEMO)")
[ "$HAD_DEMO" = 0 ] || echo "    (the demo accounts exist already: they stay, with new demo data)"

section "bin/seed-demo.php --accounts"
OUT=$(inphp php bin/seed-demo.php --accounts)
CODE=$?
check "creates both accounts and their servers" '[ $CODE -eq 0 ] && [[ "$OUT" == *"Demo Admin <admin@dictator.test> (admin)"* ]] && [[ "$OUT" == *"Demo · Legacy CRM"* ]] && [[ "$OUT" == *"43,200 checks"* ]]'
check "  no password in the output" '! [[ "$OUT" == *"DemoAdmin!2026"* || "$OUT" == *"DemoUser!2026"* ]]'
check "  other accounts untouched" '[ "$(sql "select count(*) from users where not ($DEMO)")" = "$OTHERS_BEFORE" ]'
inphp php bin/seed-demo.php --accounts > /dev/null
check "running again: still exactly 2 demo accounts, 5 servers" '[ "$(sql "select count(*) from users where $DEMO")" = 2 ] && [ "$(sql "select count(*) from servers s join users u on u.id = s.user_id where u.$DEMO")" = 5 ]'
check "usage on bad arguments" '! inphp php bin/seed-demo.php > /dev/null 2>&1 && ! inphp php bin/seed-demo.php a b > /dev/null 2>&1'

section "administrator demo account"
check "sign in with the README password → 303" '[ "$(login "$AJ" admin@dictator.test "DemoAdmin!2026")" = 303 ]'
code=$(req "$AJ" GET /admin/users)
check "  /admin/users → 200, lists both demo accounts" '[ "$code" = 200 ] && grep -q "admin@dictator.test" "$B" && grep -q "user@dictator.test" "$B"'
check "  in English (account language en)" 'grep -q "<html lang=\"en\"" "$B"'
req "$AJ" GET / > /dev/null
check "  overview shows its own server" 'grep -q "Demo · Status page" "$B"'

section "user demo account"
check "sign in with the README password → 303" '[ "$(login "$UJ" user@dictator.test "DemoUser!2026")" = 303 ]'
check "  /admin/users → 403 (not an administrator)" '[ "$(req "$UJ" GET /admin/users)" = 403 ]'
code=$(req "$UJ" GET /)
check "  overview in Polish (account language pl) with its 4 servers" '[ "$code" = 200 ] && grep -q "<html lang=\"pl\"" "$B" && [ "$(grep -c "Demo · " "$B")" -ge 4 ]'
SID=$(sql "select s.id from servers s join users u on u.id = s.user_id where u.email = 'user@dictator.test' and s.name = 'Demo · Production API'")
code=$(req "$UJ" GET "/servers/$SID?range=30d")
check "  server page with 30 days of history and the chart" '[ "$code" = 200 ] && grep -q "data-chart" "$B" && grep -q "data-chart-points" "$B"'
code=$(req "$UJ" GET "/servers/$SID/incidents")
check "  past incident listed" '[ "$code" = 200 ] && grep -q "HTTP 503" "$B"'
check "wrong password → 422" '[ "$(login "$(jar wrong)" user@dictator.test wrong-password-1!)" = 422 ]'

section "live: Legacy CRM goes down (worker), incident and alert email"
CRM=$(sql "select s.id from servers s join users u on u.id = s.user_id where u.email = 'user@dictator.test' and s.name = 'Demo · Legacy CRM'")
check "worker marks it down" 'wait_for 90 "select status = '"'"'down'"'"' from servers where id = $CRM"'
check "  ongoing incident opened" '[ "$(sql "select count(*) from incidents where server_id = $CRM and resolved_at is null")" = 1 ]'
check "  alert email sent to the demo address (Mailpit)" 'wait_for 30 "select count(*) >= 1 from notifications n join incidents i on i.id = n.incident_id where i.server_id = $CRM and n.kind = '"'"'down'"'"' and n.status = '"'"'sent'"'"'" && [ "$(mail_count "to:user@dictator.test subject:Legacy")" -ge 1 ]'

section "seed-demo for one's own account"
sql "insert into users (name, email, password_hash) values ('Own Demo', 'own.demo@example.com', 'x')" > /dev/null
OUT=$(inphp php bin/seed-demo.php own.demo@example.com)
CODE=$?
check "3 demo servers with a check a minute" '[ $CODE -eq 0 ] && [ "$(sql "select count(*) from servers s join users u on u.id = s.user_id where u.email = '"'"'own.demo@example.com'"'"'")" = 3 ] && [[ "$OUT" == *"43,200 checks"* ]]'
OUT=$(inphp php bin/seed-demo.php nobody.demo@example.com 2>&1)
CODE=$?
check "unknown account: error, exit 1" '[ $CODE -eq 1 ] && [[ "$OUT" == *"No account with the email"* ]]'

cleanup
check "cleanup: test accounts gone, other accounts untouched" '[ "$(sql "select count(*) from users where not ($DEMO)")" = "$OTHERS_BEFORE" ]'
finish
