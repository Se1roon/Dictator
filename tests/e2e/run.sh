#!/usr/bin/env bash
# Runs the end-to-end suites against the running app (start it first: docker compose up -d).
#
#   tests/e2e/run.sh                  every suite, about 6 minutes
#   tests/e2e/run.sh smoke roles      only these
#
# Needs bash, curl and docker on your computer; the browser suite also Node 22+ and Chrome or Edge
# (skipped without them). Ports come from .env, like docker compose.
set -u
cd "$(dirname "$0")" || exit 2

ALL=(smoke roles fetch avatar translations demo import cleanup-job browser)
if [ $# -gt 0 ]; then SUITES=("$@"); else SUITES=("${ALL[@]}"); fi

passed=()
failed=()
skipped=()
for suite in "${SUITES[@]}"; do
    echo "===== $suite"
    if [ "$suite" = browser ]; then
        if command -v node > /dev/null; then node browser.mjs; else echo "SKIP Node.js not found"; (exit 77); fi
    elif [ -f "$suite.sh" ]; then
        bash "$suite.sh"
    else
        echo "No suite called \"$suite\". Suites: ${ALL[*]}"
        (exit 1)
    fi
    case $? in
        0) passed+=("$suite") ;;
        77) skipped+=("$suite") ;;
        2) echo "Stopped: the app isn't running."; exit 2 ;;
        *) failed+=("$suite") ;;
    esac
    echo
done

echo "===== summary"
echo "passed:  ${passed[*]:-none}"
[ ${#skipped[@]} -gt 0 ] && echo "skipped: ${skipped[*]}"
[ ${#failed[@]} -gt 0 ] && echo "FAILED:  ${failed[*]}"
[ ${#failed[@]} -eq 0 ]
