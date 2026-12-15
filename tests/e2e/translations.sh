#!/usr/bin/env bash
# Both languages: every page answers and shows no untranslated keys (such as "servers.page.edit" in place
# of a text); the PL/EN switch (cookie, safe return address, CSRF, saved to the account); the language
# from the browser's Accept-Language. Account: user.lang@example.com (an administrator, to see every page).
source "$(dirname "$0")/lib.sh"

EMAIL=user.lang@example.com
PW='Lang!Password-1'
cleanup() {
    sql "delete from users where email ilike '%.lang@example.com'; delete from login_attempts where email ilike '%.lang@example.com'" > /dev/null
    mail_delete "to:lang@example.com"
}
cleanup

# A key is "<area>.<name>[.<more>]"; the areas are read from the catalogue, so new ones are covered too
AREAS=$(grep -hoE "^\s*'[a-z_]+\." lang/en/*.php | sed "s/^ *'//; s/\.$//" | sort -u | paste -sd'|' -)
KEYS="($AREAS)\.[a-z_]+(\.[a-z0-9_]+)*"
# Untranslated keys in the visible text and attribute values of the last page (scripts, links and
# addresses left out: "/scripts/app.js" or "user@example.com" are not keys)
leaks() {
    sed -e 's/<script[^>]*>.*<\/script>//g' "$B" | grep -oE "(>|\")[^<\"]*\b$KEYS\b[^<\"]*(<|\")" |
        grep -vE 'href=|src=|example\.com|@|\.(css|js|svg|png|webp)"' | head -3
}
check "keys of the catalogue found (${AREAS//|/, })" '[ -n "$AREAS" ]'

section "guest and error pages"
for locale in en pl; do
    GJ=$(jar "guest-$locale")
    lang_cookie "$GJ" $locale
    while read -r method path expected; do
        code=$(req "$GJ" "$method" "$path")
        found=$(leaks)
        check "$locale: $method $path → $expected, translated" '[ "$code" = "$expected" ] && [ -z "$found" ] && grep -q "<html lang=\"$locale\"" "$B"'
        [ -n "$found" ] && echo "     $found"
    done << 'EOF'
GET /login 200
GET /register 200
GET /forgot-password 200
GET /reset-password?token=nope 410
GET /no-such-page 404
GET /logout 405
GET /servers/abc 404
EOF
done

section "signed-in pages"
J=$(jar user)
register "$J" "Lena Lang" $EMAIL "$PW" > /dev/null
inphp php bin/make-admin.php $EMAIL > /dev/null 2>&1
login "$J" $EMAIL "$PW" > /dev/null
UID_L=$(sql "select id from users where email = '$EMAIL'")
# A server with an hour of history and a past incident, so every part of its pages is shown
SID=$(sql "insert into servers (user_id, name, protocol, endpoint, check_interval_seconds, timeout_seconds) values ($UID_L, 'Lang check', 'http', 'http://testtarget:8000/status/200', 1800, 10) returning id" | head -1)
sql "insert into checks (server_id, checked_at, is_up, response_ms, status_code, error) select $SID, now() - (n || ' minutes')::interval, n % 20 <> 0, 100 + n, case when n % 20 = 0 then 500 else 200 end, case when n % 20 = 0 then 'HTTP 500' end from generate_series(1, 60) n" > /dev/null
sql "insert into incidents (server_id, started_at, resolved_at, close_reason, cause) values ($SID, now() - interval '40 minutes', now() - interval '39 minutes', 'recovered', 'HTTP 500')" > /dev/null
for locale in en pl; do
    forget_cookie "$J" dictator_lang
    lang_cookie "$J" $locale
    for path in / /incidents /alert-settings /account /admin/users /servers/new /servers/$SID \
        "/servers/$SID?range=7d" /servers/$SID/checks /servers/$SID/incidents /servers/$SID/edit; do
        code=$(req "$J" GET "$path")
        found=$(leaks)
        check "$locale: $path → 200, translated" '[ "$code" = 200 ] && [ -z "$found" ] && grep -q "<html lang=\"$locale\"" "$B"'
        [ -n "$found" ] && echo "     $found"
    done
done

section "the language switch"
SJ=$(jar switch)
T=$(csrf "$SJ" /login)
code=$(req "$SJ" POST /language -d "_csrf=$T" -d locale=pl --data-urlencode "return_to=/register?x=1")
cookie=$(grep -i "^set-cookie: dictator_lang=" "$H" | tr -d '\r')
check "POST /language → 303 back to the page it came from" '[ "$code" = 303 ] && [ "$(header location)" = "/register?x=1" ]'
check "  cookie dictator_lang=pl: Secure, HttpOnly, SameSite=Lax, for a year" '[[ "$cookie" == *"dictator_lang=pl"* ]] && grep -qi "; secure" <<< "$cookie" && grep -qi "; httponly" <<< "$cookie" && grep -qi "samesite=lax" <<< "$cookie" && grep -qi "max-age=31536000" <<< "$cookie"'
req "$SJ" GET /register > /dev/null
check "  the next page is in Polish" 'grep -q "<html lang=\"pl\"" "$B" && grep -q "auth-card__title\">Tu zaczyna si" "$B"'
T=$(token)
code=$(req "$SJ" POST /register -d "_csrf=$T" -d "name=" -d "email=zly-adres" -d "password=krotkie")
check "  the server's validation messages too" '[ "$code" = 422 ] && grep -q "Wpisz imi" "$B" && ! grep -q "Enter your name" "$B"'
for unsafe in '//evil.test/x' 'https://evil.test' '/\evil' 'javascript:alert(1)' ''; do
    T=$(csrf "$SJ" /login)
    req "$SJ" POST /language -d "_csrf=$T" -d locale=en --data-urlencode "return_to=$unsafe" > /dev/null
    check "return_to '$unsafe' → back to / (never another site)" '[ "$(header location)" = / ]'
done
GJ=$(jar no-token)
req "$GJ" POST /language -d locale=pl -d return_to=/login > /dev/null
check "without a CSRF token: no cookie, nothing changes" '! grep -qi "^set-cookie: dictator_lang" "$H" && [ "$(header location)" = /login ]'
T=$(csrf "$GJ" /login)
req "$GJ" POST /language -d "_csrf=$T" -d locale=de -d return_to=/login > /dev/null
check "unknown language (de): no cookie" '! grep -qi "^set-cookie: dictator_lang" "$H"'

section "saved to the account; browser language"
forget_cookie "$J" dictator_lang
T=$(csrf "$J" /account)
req "$J" POST /language -d "_csrf=$T" -d locale=pl -d return_to=/account > /dev/null
check "signed in: the choice is saved to the account (emails follow it)" '[ "$(sql "select locale from users where id = $UID_L")" = pl ]'
T=$(csrf "$J" /account)
req "$J" POST /language -d "_csrf=$T" -d locale=en -d return_to=/account > /dev/null
check "  and changed back" '[ "$(sql "select locale from users where id = $UID_L")" = en ]'
AJ=$(jar accept)
req "$AJ" GET /login -H "Accept-Language: pl-PL,pl;q=0.9,en;q=0.8" > /dev/null
check "no choice yet: Accept-Language pl-PL → Polish" 'grep -q "<html lang=\"pl\"" "$B"'
req "$AJ" GET /login -H "Accept-Language: de-DE,de;q=0.9" > /dev/null
check "  an unsupported language → English" 'grep -q "<html lang=\"en\"" "$B"'

cleanup
finish
