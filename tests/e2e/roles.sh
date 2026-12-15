#!/usr/bin/env bash
# Roles: bin/make-admin.php, the administrator's users page, 403 for ordinary users, 401 for JSON
# without a session, no-store on signed-in pages. Accounts: *.roles@example.com.
source "$(dirname "$0")/lib.sh"

ADMIN=admin.roles@example.com
USER=user.roles@example.com
PW='Roles!Password-1'
AJ=$(jar admin)
UJ=$(jar user)
make_admin() { inphp php bin/make-admin.php "$@" 2>&1; }
cleanup() {
    sql "delete from users where email ilike '%.roles@example.com'; delete from login_attempts where email ilike '%.roles@example.com'" > /dev/null
    mail_delete "to:roles@example.com"
}
cleanup
START=$(date -u +%Y-%m-%dT%H:%M:%SZ)

register "$AJ" "Ada <b>Admin</b>" $ADMIN "$PW" > /dev/null
register "$UJ" "Ulla User" $USER "$PW" > /dev/null
UID_A=$(sql "select id from users where email = '$ADMIN'")
UID_U=$(sql "select id from users where email = '$USER'")
check "new accounts get the user role" '[ "$(sql "select string_agg(role, '"'"','"'"') from users where id in ($UID_A, $UID_U)")" = "user,user" ]'

section "bin/make-admin.php"
out=$(make_admin nobody.roles@example.com)
code=$?
check "unknown email: error, exit 1" '[ $code -ne 0 ] && [[ "$out" == *"No account with the email"* ]]'
out=$(make_admin)
code=$?
check "no email: usage, exit 1" '[ $code -ne 0 ] && [[ "$out" == *"Usage:"* ]]'
GRANT_OUT=$(make_admin ADMIN.Roles@example.com)
check "grants the role (email in any letter case)" '[[ "$GRANT_OUT" == *"is now: Administrator."* ]] && [ "$(sql "select role from users where id = $UID_A")" = admin ]'
check "running it again changes nothing" '[[ "$(make_admin $ADMIN)" == *"already: Administrator"* ]]'
# Command-line scripts log to their own stderr (the terminal that ran them), not to the php container
check "change is written to the security log" 'echo "$GRANT_OUT" | grep -q "security: role_changed.*\"user_id\":$UID_A.*\"role\":\"admin\",\"by\":\"cli\""'

section "servers of the ordinary user (one down, one paused)"
login "$UJ" $USER "$PW" > /dev/null
T=$(csrf "$UJ" /)
req "$UJ" POST /servers -d "_csrf=$T" -d "name=Ulla failing" -d protocol=http --data-urlencode "endpoint=http://testtarget:8000/status/500" -d interval=30 > /dev/null
T=$(csrf "$UJ" /)
req "$UJ" POST /servers -d "_csrf=$T" -d "name=Ulla <i>paused</i>" -d protocol=tcp --data-urlencode "endpoint=testtarget:8000" -d interval=1800 > /dev/null
SID_DOWN=$(sql "select id from servers where user_id = $UID_U and name = 'Ulla failing'")
SID_PAUSED=$(sql "select id from servers where user_id = $UID_U and name like 'Ulla <i>%'")
T=$(csrf "$UJ" /servers/$SID_PAUSED)
req "$UJ" POST /servers/$SID_PAUSED/pause -d "_csrf=$T" > /dev/null
check "worker marks the failing server down" 'wait_for 45 "select status = '"'"'down'"'"' from servers where id = $SID_DOWN"'

section "ordinary user: 403"
code=$(req "$UJ" GET /admin/users)
check "GET /admin/users → 403 page" '[ "$code" = 403 ] && grep -q "Error 403" "$B" && grep -q "You don’t have access to this page." "$B"'
check "  the page lists nobody" '! grep -q "$ADMIN" "$B"'
check "  attempt logged as access_denied" 'sleep 1; docker compose logs --since "$START" php 2>&1 | grep -q "access_denied.*\"user_id\":$UID_U.*\"path\":\"/admin/users\""'
code=$(json "$UJ" GET /admin/users)
check "same request asking for JSON → 403 JSON" '[ "$code" = 403 ] && [ "$(header content-type)" = "application/json; charset=UTF-8" ] && grep -q "\"error\":\"forbidden\"" "$B"'
check "HEAD /admin/users → 403" '[ "$(curl -sk -I -o /dev/null -w "%{http_code}" -b "$UJ" "$BASE/admin/users")" = 403 ]'
req "$UJ" GET / > /dev/null
check "no Users link in the navigation, role shown as Workspace owner" '! grep -q "href=\"/admin/users\"" "$B" && grep -q "Workspace owner" "$B"'

section "signed out: redirect for pages, 401 for JSON"
GJ=$(jar guest)
code=$(req "$GJ" GET /admin/users)
check "GET /admin/users → 303 to /login" '[ "$code" = 303 ] && [ "$(header location)" = /login ]'
code=$(json "$GJ" GET /admin/users)
check "asking for JSON → 401 with WWW-Authenticate and a JSON error" '[ "$code" = 401 ] && [ -n "$(header www-authenticate)" ] && grep -q "\"error\":\"unauthenticated\"" "$B"'
check "other protected routes too (GET /servers/{id} as JSON → 401)" '[ "$(json "$GJ" GET /servers/$SID_DOWN)" = 401 ]'
check "POST /admin/users → 405, Allow: GET, HEAD" '[ "$(req "$GJ" POST /admin/users)" = 405 ] && [ "$(header allow)" = "GET, HEAD" ]'

section "administrator"
login "$AJ" $ADMIN "$PW" > /dev/null
code=$(req "$AJ" GET /admin/users)
check "GET /admin/users → 200" '[ "$code" = 200 ]'
check "  Users link marked current, sidebar says Administrator" 'grep -A1 "href=\"/admin/users\"" "$B" | grep -q "aria-current=\"page\"" && grep -q ">Administrator<" "$B"'
check "  lists both test accounts with their roles" 'grep -q "$ADMIN" "$B" && grep -q "$USER" "$B" && grep -q "role-badge--admin" "$B" && grep -q "role-badge--user" "$B"'
check "  marks the admin's own row (you)" 'grep -q "(you)" "$B"'
row=$(awk "/id=\"user-$UID_U\"/,/<\/tr>/" "$B")
check "  Ulla's servers with status: 2 servers · 1 down · 1 paused" 'echo "$row" | grep -q "2 servers · 1 down · 1 paused" && echo "$row" | grep -q "Ulla failing" && echo "$row" | grep -q "badge--down" && echo "$row" | grep -q "badge--paused"'
check "  names are escaped (no injected markup)" 'grep -qF "Ada &lt;b&gt;Admin&lt;/b&gt;" "$B" && grep -qF "Ulla &lt;i&gt;paused&lt;/i&gt;" "$B" && ! grep -qF "<i>paused</i>" "$B"'
check "  account with no servers says so" 'awk "/id=\"user-$UID_A\"/,/<\/tr>/" "$B" | grep -q "No servers yet"'
check "  matches the database: every account is listed" '[ "$(grep -c "<tr id=\"user-" "$B")" = "$(sql "select count(*) from users")" ]'
check "  admin still can't open someone else's server (read-only overview) → 404" '[ "$(req "$AJ" GET /servers/$SID_DOWN)" = 404 ]'

section "no-store on signed-in pages"
for p in / /admin/users /incidents /alert-settings; do
    req "$AJ" GET "$p" > /dev/null
    check "Cache-Control: no-store on $p" '[ "$(header cache-control)" = no-store ]'
done
check "  but not on the public sign-in page" '[ "$(req "$GJ" GET /login)" = 200 ] && [ "$(header cache-control)" != no-store ]'

section "losing the role takes effect at once"
make_admin $ADMIN --revoke > /dev/null
check "revoked → the same session now gets 403" '[ "$(req "$AJ" GET /admin/users)" = 403 ] && [ "$(sql "select role from users where id = $UID_A")" = user ]'

section "logout"
T=$(csrf "$UJ" /)
req "$UJ" POST /logout -d "_csrf=$T" > /dev/null
check "after logout the old cookies get the sign-in page, not the overview" '[ "$(req "$UJ" GET /)" = 303 ]'

cleanup
finish
