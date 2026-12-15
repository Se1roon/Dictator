#!/usr/bin/env bash
# JSON endpoints used by fetch(): server status, alerts switch, alert settings, test email; the hooks the
# scripts need in the pages. Accounts: *.fetch@example.com.
source "$(dirname "$0")/lib.sh"

OWNER=owner.fetch@example.com
OTHER=other.fetch@example.com
PW='Fetch!Password-1'
OJ=$(jar owner)
XJ=$(jar other)
GJ=$(jar guest)
cleanup() {
    sql "delete from users where email ilike '%.fetch@example.com'; delete from login_attempts where email ilike '%.fetch@example.com'" > /dev/null
    mail_delete "to:fetch@example.com"
}
cleanup

register "$OJ" "Fern Fetch" $OWNER "$PW" > /dev/null
register "$XJ" "Otto Other" $OTHER "$PW" > /dev/null
login "$OJ" $OWNER "$PW" > /dev/null
login "$XJ" $OTHER "$PW" > /dev/null
OID=$(sql "select id from users where email = '$OWNER'")
T=$(csrf "$OJ" /)
req "$OJ" POST /servers -d "_csrf=$T" -d "name=Fetch failing" -d protocol=http --data-urlencode "endpoint=http://testtarget:8000/status/500" -d interval=30 > /dev/null
SID=$(sql "select id from servers where user_id = $OID and name = 'Fetch failing'")
check "test server created" '[ -n "$SID" ]'

section "GET /servers/{id}/status"
code=$(json "$OJ" GET /servers/$SID/status)
check "owner → 200 JSON" '[ "$code" = 200 ] && [[ "$(header Content-Type)" == application/json* ]] && isjson'
check "  never cached" '[ "$(header Cache-Control)" = no-store ]'
check "  id, status and label" '[ "$(field id)" = "$SID" ] && [ -n "$(field status)" ] && [ -n "$(field statusLabel)" ]'
check "  lastCheck block (summary, failed, responseText)" '[ -n "$(field lastCheck.summary)" ] && [ -n "$(field lastCheck.failed)" ] && [ -n "$(field lastCheck.responseText)" ]'
code=$(req "$OJ" GET /servers/$SID/status -H 'Accept: text/html')
check "  JSON even when asked for HTML" '[ "$code" = 200 ] && isjson'
code=$(req "$GJ" GET /servers/$SID/status)
check "guest → 401 JSON with WWW-Authenticate (no redirect)" '[ "$code" = 401 ] && isjson && [ "$(field error)" = unauthenticated ] && [ -n "$(header WWW-Authenticate)" ]'
code=$(json "$XJ" GET /servers/$SID/status)
check "another user's server → 404 JSON" '[ "$code" = 404 ] && [ "$(field error)" = not_found ] && [ -n "$(field message)" ]'
check "unknown server → 404 JSON" '[ "$(json "$OJ" GET /servers/999999999/status)" = 404 ] && isjson'
check "non-numeric id → 404" '[ "$(json "$OJ" GET /servers/abc/status)" = 404 ]'
check "POST → 405 with Allow: GET" '[ "$(json "$OJ" POST /servers/$SID/status)" = 405 ] && [[ "$(header Allow)" == *GET* ]]'
check "worker marks it down; JSON follows" 'wait_for 60 "select status = '"'"'down'"'"' from servers where id = $SID"'
json "$OJ" GET /servers/$SID/status > /dev/null
check "  status down, label Down, failed check, HTTP 500 shown" '[ "$(field status)" = down ] && [ "$(field statusLabel)" = Down ] && [ "$(field lastCheck.failed)" = true ] && [[ "$(field lastCheck.responseText)" == *500* ]]'
check "  ongoing incident id present" '[ "$(field ongoingIncidentId)" = "$(sql "select id from incidents where server_id = $SID and resolved_at is null")" ]'

section "POST /servers/{id}/alerts"
T=$(csrf "$OJ" /servers/$SID)
code=$(json "$OJ" POST /servers/$SID/alerts -d "_csrf=$T" -d enabled=0)
check "turn off → 200 {alertsEnabled:false, message}" '[ "$code" = 200 ] && [ "$(field alertsEnabled)" = false ] && [ -n "$(field message)" ]'
check "  saved" '[ "$(sql "select alerts_enabled from servers where id = $SID")" = f ]'
code=$(json "$OJ" POST /servers/$SID/alerts -d "_csrf=$T" -d enabled=1)
check "turn on again → alertsEnabled:true" '[ "$code" = 200 ] && [ "$(field alertsEnabled)" = true ] && [ "$(sql "select alerts_enabled from servers where id = $SID")" = t ]'
code=$(json "$OJ" POST /servers/$SID/alerts -d "_csrf=wrong" -d enabled=0)
check "wrong CSRF token → 403 JSON, nothing changed" '[ "$code" = 403 ] && [ "$(field error)" = invalid_csrf_token ] && [ "$(sql "select alerts_enabled from servers where id = $SID")" = t ]'
T2=$(csrf "$XJ" /)
code=$(json "$XJ" POST /servers/$SID/alerts -d "_csrf=$T2" -d enabled=0)
check "another user → 404 JSON, nothing changed" '[ "$code" = 404 ] && [ "$(sql "select alerts_enabled from servers where id = $SID")" = t ]'
code=$(json "$GJ" POST /servers/$SID/alerts -d enabled=0)
check "guest → 401 JSON" '[ "$code" = 401 ] && isjson'
code=$(req "$OJ" POST /servers/$SID/alerts -d "_csrf=$T" -d enabled=0)
check "without JavaScript: 303 back to the page (unchanged behaviour)" '[ "$code" = 303 ] && [ "$(header Location)" = /servers/$SID ] && [ "$(sql "select alerts_enabled from servers where id = $SID")" = f ]'

section "POST /alert-settings"
T=$(csrf "$OJ" /alert-settings)
code=$(json "$OJ" POST /alert-settings -d "_csrf=$T" -d "recipient=not-an-email" -d notify_down=1 -d threshold=2)
check "invalid recipient → 422 with errors.recipient" '[ "$code" = 422 ] && [ "$(field error)" = validation_failed ] && [ -n "$(field errors.recipient)" ] && [ -n "$(field message)" ]'
code=$(json "$OJ" POST /alert-settings -d "_csrf=$T" -d "recipient=" -d threshold=999)
check "empty recipient and bad threshold → 422 with both fields" '[ "$code" = 422 ] && [ -n "$(field errors.recipient)" ] && [ -n "$(field errors.threshold)" ]'
check "  nothing saved" '[ "$(sql "select count(*) from alert_settings where user_id = $OID and recipient_email = '"'"'not-an-email'"'"'")" = 0 ]'
code=$(json "$OJ" POST /alert-settings -d "_csrf=$T" -d "recipient=alerts.fetch@example.com" -d notify_down=1 -d notify_recovery=1 -d threshold=3)
check "valid → 200 with the saved settings" '[ "$code" = 200 ] && [ "$(field settings.recipientEmail)" = alerts.fetch@example.com ] && [ "$(field settings.failureThreshold)" = 3 ] && [ "$(field settings.notifyRecovery)" = true ]'
check "  saved" '[ "$(sql "select recipient_email || '"'"','"'"' || failure_threshold from alert_settings where user_id = $OID")" = "alerts.fetch@example.com,3" ]'
code=$(req "$OJ" POST /alert-settings -d "_csrf=$T" -d "recipient=bad" -d threshold=2)
check "without JavaScript: 303 back with the errors flashed" '[ "$code" = 303 ] && [ "$(header Location)" = /alert-settings ]'
lang_cookie "$OJ" pl
code=$(json "$OJ" POST /alert-settings -d "_csrf=$T" -d "recipient=bad" -d threshold=2)
check "Polish visitor → Polish messages in JSON" '[ "$code" = 422 ] && grep -q "Popraw zaznaczone pola" "$B" && grep -q "Wpisz poprawny adres" "$B"'
forget_cookie "$OJ" dictator_lang

section "POST /alert-settings/test"
T=$(csrf "$OJ" /alert-settings)
code=$(json "$OJ" POST /alert-settings/test -d "_csrf=$T")
check "send → 200 with a message naming the recipient" '[ "$code" = 200 ] && [[ "$(field message)" == *alerts.fetch@example.com* ]]'
check "  the email arrived (Mailpit)" 'for i in $(seq 1 20); do [ "$(mail_count to:alerts.fetch@example.com)" -ge 1 ] && break; sleep 0.5; done; [ "$(mail_count to:alerts.fetch@example.com)" -ge 1 ]'
code=$(json "$OJ" POST /alert-settings/test -d "_csrf=$T")
retry=$(header Retry-After)
check "again at once → 429 with Retry-After 1–10 s" '[ "$code" = 429 ] && [ "$(field error)" = too_many_requests ] && [ "$retry" -ge 1 ] && [ "$retry" -le 10 ]'
code=$(json "$OJ" POST /alert-settings/test -d "_csrf=wrong")
check "wrong CSRF token → 403 JSON" '[ "$code" = 403 ] && [ "$(field error)" = invalid_csrf_token ]'

section "pages carry the hooks for the scripts"
req "$OJ" GET /servers/$SID > /dev/null
check "server page: status URL, badge, last check, response, script messages" 'grep -q "data-server-status=\"/servers/$SID/status\"" "$B" && grep -q "data-server-badge" "$B" && grep -q "data-server-last-check" "$B" && grep -q "data-server-response" "$B" && grep -q "id=\"script-messages\"" "$B"'
check "  alerts switch is a fetch form; both texts present" 'grep -q "data-fetch data-alerts-switch" "$B" && grep -q "data-alerts-details=\"on\"" "$B" && grep -q "data-alerts-details=\"off\"" "$B"'
check "  scripts load as modules" 'grep -q "<script type=\"module\" src=\"/scripts/app.js\">" "$B"'
check "  edit dialog validates; endpoint rule tied to its protocol field" 'grep -q "data-rule=\"endpoint\" data-rule-protocol=\"edit-server-protocol\"" "$B"'
for path in /scripts/app.js /scripts/auth.js /scripts/modules/validation.js /scripts/modules/fetch-form.js; do
    code=$(req "$GJ" GET $path)
    check "$path served as JavaScript" '[ "$code" = 200 ] && [[ "$(header Content-Type)" == *javascript* ]]'
done
req "$GJ" GET /register > /dev/null
check "register: validated, password rules from PHP, terms has an id" 'grep -q "data-validate" "$B" && grep -q "minlength=\"12\" maxlength=\"256\" data-rule=\"password\"" "$B" && grep -q "id=\"terms\"" "$B" && grep -q "<script type=\"module\" src=\"/scripts/auth.js\">" "$B"'

cleanup
check "cleanup" '[ "$(sql "select count(*) from users where email ilike '"'"'%.fetch@example.com'"'"'")" = 0 ]'
finish
