#!/usr/bin/env bash
# Main flows end to end: HTTPS, registration, sign-in with "remember me", servers, alert settings,
# the test email, logout and password reset by email. Account: user.smoke@example.com.
source "$(dirname "$0")/lib.sh"

A=user.smoke@example.com
PW='Smoke!Password-1'
NEW_PW='Smoke!Password-2'
J=$(jar smoke)
cleanup() {
    sql "delete from users where email ilike '%.smoke@example.com'; delete from login_attempts where email ilike '%.smoke@example.com'; delete from password_reset_requests where email ilike '%.smoke@example.com'" > /dev/null
    mail_delete "to:smoke@example.com"
}
cleanup

section "transport"
check "HTTP redirects to HTTPS" '[ "$(curl -s -o /dev/null -D "$H" -w "%{http_code}" "$HTTP_BASE/login")" = 301 ] && [ "$(header location)" = "$BASE/login" ]'
c=$(curl -sk -o /dev/null -D - "$BASE/login" | grep -i "^set-cookie: dictator_session" | tr -d '\r')
check "session cookie Secure + HttpOnly + SameSite=Lax" 'echo "$c" | grep -qi "; secure" && echo "$c" | grep -qi "; httponly" && echo "$c" | grep -qi "samesite=lax"'
curl -sk -o /dev/null -D "$H" "$BASE/login"
check "security headers (frames, sniffing, browser features)" '[ "$(header x-frame-options)" = DENY ] && [ "$(header x-content-type-options)" = nosniff ] && [ -n "$(header permissions-policy)" ]'

section "registration"
check "register → 303 /login with the generic message" '[ "$(register "$J" "Smoke Tester" $A "$PW")" = 303 ] && req "$J" GET /login > /dev/null && [[ "$(flash)" == "Check $A, we have sent you an email."* ]]'
UID_A=$(sql "select id from users where email = '$A'")
register "$J" "Someone" $A "$NEW_PW" > /dev/null
req "$J" GET /login > /dev/null
check "existing email: same answer, no second account" '[[ "$(flash)" == "Check $A, we have sent you an email."* ]] && [ "$(sql "select count(*) from users where lower(email) = '"'"'$A'"'"'")" = 1 ]'
check "new accounts are ordinary users" '[ "$(sql "select role from users where id = $UID_A")" = user ]'

section "sign-in"
check "wrong password → 422, generic message" '[ "$(login "$J" $A Wrong!Password-9)" = 422 ] && grep -q "Incorrect email or password." "$B"'
check "sign in with remember me → 303 /" '[ "$(login "$J" $A "$PW" -d remember=1)" = 303 ] && [ "$(header location)" = / ]'
forget_cookie "$J" dictator_session
check "remember-me cookie alone signs back in" '[ "$(req "$J" GET /)" = 200 ] && grep -q "Smoke Tester" "$B"'
check "signed-in page is no-store" '[ "$(header cache-control)" = no-store ]'

section "servers"
T=$(token)
check "add server → 303" '[ "$(req "$J" POST /servers -d "_csrf=$T" -d "name=Smoke <b>API</b>" -d protocol=http --data-urlencode "endpoint=http://testtarget:8000/status/200" -d interval=1800)" = 303 ]'
SID=$(sql "select id from servers where user_id = $UID_A")
check "server page 200, name escaped" '[ "$(req "$J" GET /servers/$SID)" = 200 ] && grep -qF "Smoke &lt;b&gt;API&lt;/b&gt;" "$B" && ! grep -qF "Smoke <b>API</b>" "$B"'
check "checks and incidents tabs 200" '[ "$(req "$J" GET /servers/$SID/checks)" = 200 ] && [ "$(req "$J" GET /servers/$SID/incidents)" = 200 ]'
T=$(csrf "$J" /servers/$SID/edit)
check "edit → 303, saved" '[ "$(req "$J" POST /servers/$SID -d "_csrf=$T" -d "name=Smoke API" -d protocol=http --data-urlencode "endpoint=http://testtarget:8000/status/204" -d interval=600)" = 303 ] && [ "$(sql "select name || '"'"' '"'"' || check_interval_seconds from servers where id = $SID")" = "Smoke API 600" ]'
T=$(csrf "$J" /servers/$SID)
check "pause and resume" '[ "$(req "$J" POST /servers/$SID/pause -d "_csrf=$T")" = 303 ] && [ "$(sql "select paused_at is not null from servers where id = $SID")" = t ] && T=$(csrf "$J" /servers/$SID) && [ "$(req "$J" POST /servers/$SID/resume -d "_csrf=$T")" = 303 ] && [ "$(sql "select paused_at is null from servers where id = $SID")" = t ]'
check "missing CSRF token: nothing deleted" 'req "$J" POST /servers/$SID/delete > /dev/null; [ "$(sql "select count(*) from servers where id = $SID")" = 1 ]'
check "wrong method → 405 with Allow" '[ "$(req "$J" DELETE /servers/$SID)" = 405 ] && [ "$(header allow)" = "GET, HEAD, POST" ]'
check "unknown server → 404" '[ "$(req "$J" GET /servers/999999999)" = 404 ]'

section "pages and alert settings"
check "overview, incidents, alert settings → 200" '[ "$(req "$J" GET /)" = 200 ] && [ "$(req "$J" GET /incidents)" = 200 ] && [ "$(req "$J" GET /alert-settings)" = 200 ]'
T=$(token)
check "save alert settings → 303" '[ "$(req "$J" POST /alert-settings -d "_csrf=$T" --data-urlencode "recipient=$A" -d notify_down=1 -d threshold=3)" = 303 ] && [ "$(sql "select failure_threshold from alert_settings where user_id = $UID_A")" = 3 ]'
T=$(csrf "$J" /alert-settings)
req "$J" POST /alert-settings/test -d "_csrf=$T" > /dev/null
check "test email sent by the worker" 'wait_for 20 "select count(*) = 1 from notifications where user_id = $UID_A and kind = '"'"'test'"'"' and status = '"'"'sent'"'"'"'
T=$(csrf "$J" /servers/$SID)
check "delete server via its form → 303, gone" '[ "$(req "$J" POST /servers/$SID/delete -d "_csrf=$T")" = 303 ] && [ "$(sql "select count(*) from servers where id = $SID")" = 0 ]'

section "logout and password reset"
T=$(csrf "$J" /)
check "logout → 303, the old session no longer works" '[ "$(req "$J" POST /logout -d "_csrf=$T")" = 303 ] && [ "$(req "$J" GET /)" = 303 ]'
T=$(csrf "$J" /forgot-password)
check "forgot password → 303 with the generic message" '[ "$(req "$J" POST /forgot-password -d "_csrf=$T" --data-urlencode "email=$A")" = 303 ]'
wait_for 20 "select count(*) = 1 from notifications where user_id = $UID_A and kind = 'password_reset' and status = 'sent'"
# The link is read inside the php container, which reaches Mailpit by its service name
link=$(curl -s -G "$MAILPIT/api/v1/search" --data-urlencode "query=to:$A subject:\"Reset your password\"" | inphp php -r '
    $d = json_decode(stream_get_contents(STDIN), true);
    if (empty($d["messages"])) exit;
    $m = json_decode(file_get_contents("http://mailpit:8025/api/v1/message/" . $d["messages"][0]["ID"]), true);
    if (preg_match("~https://\S+/reset-password\?token=[0-9a-f]{64}~", $m["Text"], $x)) echo $x[0];')
TOKEN=${link##*token=}
check "reset email arrives with an HTTPS link" '[ ${#TOKEN} -eq 64 ]'
check "  the link points at this app (APP_URL)" '[[ "$link" == "$BASE/reset-password?token="* ]]'
: > "$J"
T=$(csrf "$J" "/reset-password?token=$TOKEN")
check "choose a new password → 303; the new one works, the old one doesn't" '[ "$(req "$J" POST /reset-password -d "_csrf=$T" -d "token=$TOKEN" --data-urlencode "password=$NEW_PW")" = 303 ] && [ "$(login "$J" $A "$NEW_PW")" = 303 ] && [ "$(login "$J" $A "$PW")" = 422 ]'

section "logs"
check "sign-ins logged without passwords" 'docker compose logs --since 5m php 2>&1 | grep -q "login_succeeded.*user.smoke@example.com" && ! docker compose logs --since 5m php 2>&1 | grep -qF "Smoke!Password"'

cleanup
finish
