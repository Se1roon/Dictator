# Shared helpers of the end-to-end suites in tests/e2e. Sourced by each suite, not run on its own.
#
# The suites use the running app like a browser does (curl over HTTPS, with cookies and CSRF tokens),
# read and plant rows with psql in the db container and read emails from Mailpit. Each suite uses only
# its own accounts (*.<suite>@example.com) and deletes them, their files and their emails at the end.
# Servers point at the test server's /status/... paths, never at /health, which you may be using.
set -u
export MSYS_NO_PATHCONV=1 # Git Bash on Windows: keep container paths such as /var/lib/... as they are

E2E_ROOT=$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)
cd "$E2E_ROOT" || exit 2

# A setting from the environment, else from .env, else the default of docker-compose.yaml
setting() {
    local value=${!1:-}
    if [ -z "$value" ] && [ -f .env ]; then
        value=$(sed -n "s/^$1=//p" .env | tail -1 | tr -d "\r\"'")
    fi
    printf '%s' "${value:-$2}"
}
BASE=https://localhost:$(setting HTTPS_HOST_PORT 8443)
HTTP_BASE=http://localhost:$(setting HTTP_HOST_PORT 8080)
MAILPIT=http://localhost:$(setting MAILPIT_HOST_PORT 8025)

if [ "$(curl -sk -o /dev/null -w '%{http_code}' "$BASE/login")" != 200 ]; then
    echo "The app doesn't answer at $BASE/login. Start it first: docker compose up -d" >&2
    exit 2
fi
if [ "$(curl -s -o /dev/null -w '%{http_code}' "$MAILPIT/api/v1/info")" != 200 ]; then
    echo "Mailpit doesn't answer at $MAILPIT. Start it first: docker compose up -d" >&2
    exit 2
fi

TMP=$(mktemp -d)
# Git Bash: curl is a Windows program, so it needs C:/... instead of /tmp/...
command -v cygpath > /dev/null && TMP=$(cygpath -m "$TMP")
trap 'rm -rf "$TMP"' EXIT
B="$TMP/body"    # body of the last response
H="$TMP/headers" # headers of the last response

# ---- results
PASS=0
FAIL=0
# check <label> <condition, evaluated as shell code>
check() { if eval "$2"; then echo "PASS $1"; PASS=$((PASS + 1)); else echo "FAIL $1"; FAIL=$((FAIL + 1)); fi; }
section() { echo "--- $1"; }
finish() { echo "== $PASS passed, $FAIL failed"; exit $((FAIL > 0)); }

# ---- HTTP
# jar <name>: a new, empty cookie jar (one per simulated browser)
jar() { : > "$TMP/$1.jar"; printf '%s' "$TMP/$1.jar"; }
# req <jar> <method> <path> [curl options]: prints the status code; body in $B, headers in $H
req() {
    local jar=$1 method=$2 path=$3
    shift 3
    curl -sk -o "$B" -D "$H" -w '%{http_code}' -c "$jar" -b "$jar" -X "$method" "$BASE$path" "$@"
}
# json <jar> <method> <path> [curl options]: the same, asking for JSON like the page's fetch() calls
json() {
    local jar=$1 method=$2 path=$3
    shift 3
    req "$jar" "$method" "$path" -H 'Accept: application/json' "$@"
}
token() { grep -o 'name="_csrf" value="[a-f0-9]*"' "$B" | head -1 | sed 's/.*value="//;s/"//'; }
# csrf <jar> <path>: opens the page and prints its CSRF token
csrf() { req "$1" GET "$2" > /dev/null; token; }
header() { grep -i "^$1:" "$H" | tail -1 | tr -d '\r' | sed 's/^[^:]*: //'; }
# flash: the success or error message shown on the last page
flash() { grep -o 'class="alert alert--[a-z]*"[^>]*>[^<]*' "$B" | sed 's/.*>//; s/&#039;/'"'"'/g'; }
# lang_cookie <jar> <locale>: as if the language had been chosen in this browser before
lang_cookie() { printf 'localhost\tFALSE\t/\tTRUE\t0\tdictator_lang\t%s\n' "$2" >> "$1"; }
# forget_cookie <jar> <name>
forget_cookie() { grep -v "	$2	" "$1" > "$TMP/jar.tmp"; cp "$TMP/jar.tmp" "$1"; }

# ---- accounts
# register <jar> <name> <email> <password>: prints the status code of the form post
register() {
    : > "$1"
    req "$1" GET /register > /dev/null
    local t
    t=$(token)
    req "$1" POST /register -d "_csrf=$t" --data-urlencode "name=$2" --data-urlencode "email=$3" \
        --data-urlencode "password=$4" -d terms=1
}
# login <jar> <email> <password> [curl options]: a fresh session; prints the status code
login() {
    : > "$1"
    req "$1" GET /login > /dev/null
    local t
    t=$(token)
    req "$1" POST /login -d "_csrf=$t" --data-urlencode "email=$2" --data-urlencode "password=$3" "${@:4}"
}

# ---- containers
sql() { docker compose exec -T db sh -c "psql -U \"\$POSTGRES_USER\" -d \"\$POSTGRES_DB\" -tA -c \"$1\""; }
# wait_for <seconds> <query returning t or f>
wait_for() {
    local i
    for i in $(seq 1 $(($1 * 2))); do
        [ "$(sql "$2")" = t ] && return 0
        sleep 0.5
    done
    return 1
}
inphp() { docker compose exec -T php "$@"; }
# field <a.b.c>: a value from the JSON body of the last response (read by PHP, so no jq is needed)
field() {
    inphp php -r '$v = json_decode(stream_get_contents(STDIN), true);
        foreach (explode(".", $argv[1]) as $k) $v = is_array($v) ? ($v[$k] ?? null) : null;
        echo is_bool($v) ? ($v ? "true" : "false") : (is_array($v) ? json_encode($v) : (string) $v);' "$1" < "$B"
}
isjson() { inphp php -r 'json_decode(stream_get_contents(STDIN)); exit(json_last_error() === JSON_ERROR_NONE ? 0 : 1);' < "$B"; }

# ---- Mailpit
mail_count() { curl -s -G "$MAILPIT/api/v1/search" --data-urlencode "query=$1" | grep -o '"messages_count":[0-9]*' | cut -d: -f2; }
# mail_delete <search>: deletes only the emails matching the search, never the whole mailbox
mail_delete() { curl -s -G -X DELETE "$MAILPIT/api/v1/search" --data-urlencode "query=$1" > /dev/null; }
