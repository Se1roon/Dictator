#!/usr/bin/env bash
# Profile pictures: upload, serving, access control, rejected files, replacing and removing.
# Accounts: *.avatar@example.com. Deletes their rows and their files in the uploads volume at the end.
source "$(dirname "$0")/lib.sh"

OWNER=owner.avatar@example.com
OTHER=other.avatar@example.com
ADMIN=admin.avatar@example.com
PW='Avatar!Password-1'
UPLOADS=/var/lib/dictator/uploads/avatars
OJ=$(jar owner)
XJ=$(jar other)
AJ=$(jar admin)
GJ=$(jar guest)
in_uploads() { inphp sh -c "$1"; }
# upload <jar> <file> <file name sent>: prints the status code
upload() {
    local t
    t=$(csrf "$1" /account)
    req "$1" POST /account/avatar -F "_csrf=$t" -F "avatar=@$2;filename=$3"
}
# account_flash <jar>: the message on the account page
account_flash() { req "$1" GET /account > /dev/null; flash; }
avatar_of() { sql "select coalesce(avatar, '') from users where email = '$1'"; }
files() { in_uploads "ls $UPLOADS | wc -l"; }
# picture <php code> <file>: a test picture drawn by GD in the php container
picture() { inphp php -r "$1" > "$2"; }
cleanup() {
    for name in $(sql "select avatar from users where email ilike '%.avatar@example.com' and avatar is not null"); do
        in_uploads "rm -f $UPLOADS/$name"
    done
    sql "delete from users where email ilike '%.avatar@example.com'; delete from login_attempts where email ilike '%.avatar@example.com'" > /dev/null
    mail_delete "to:avatar@example.com"
}
cleanup
FILES_BEFORE=$(files)
START=$(date -u +%Y-%m-%dT%H:%M:%SZ)

section "test pictures"
P="$TMP/pictures"
mkdir -p "$P"
picture '$i=imagecreatetruecolor(640,480); imagefill($i,0,0,imagecolorallocate($i,30,120,200)); imagepng($i);' "$P/pic.png"
picture '$i=imagecreatetruecolor(300,500); imagefill($i,0,0,imagecolorallocate($i,200,80,30)); imagejpeg($i);' "$P/pic.jpg"
picture '$i=imagecreatetruecolor(50,50); imagegif($i);' "$P/pic.gif"
printf 'just text\n' > "$P/text.png"
printf '<?php echo "pwned"; ?>' > "$P/shell.php"
printf '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>' > "$P/evil.svg"
cp "$P/pic.png" "$P/poly.png"
printf '<?php system($_GET["c"]); ?>' >> "$P/poly.png"
head -c $((6 * 1024 * 1024)) /dev/zero > "$P/big6.png"
head -c $((8 * 1024 * 1024 + 300000)) /dev/zero > "$P/big8.png"
head -c $((12 * 1024 * 1024)) /dev/zero > "$P/big12.png"
check "test pictures exist" '[ -s "$P/pic.png" ] && [ -s "$P/pic.jpg" ] && [ -s "$P/pic.gif" ]'

register "$OJ" "Olive Owner" $OWNER "$PW" > /dev/null
register "$XJ" "Otto Other" $OTHER "$PW" > /dev/null
register "$AJ" "Ada Admin" $ADMIN "$PW" > /dev/null
inphp php bin/make-admin.php $ADMIN > /dev/null 2>&1
login "$OJ" $OWNER "$PW" > /dev/null
login "$XJ" $OTHER "$PW" > /dev/null
login "$AJ" $ADMIN "$PW" > /dev/null
OID=$(sql "select id from users where email = '$OWNER'")
XID=$(sql "select id from users where email = '$OTHER'")

section "account page"
code=$(req "$OJ" GET /account)
check "GET /account → 200" '[ "$code" = 200 ]'
check "  multipart form with an accept list" 'grep -q "enctype=\"multipart/form-data\"" "$B" && grep -q "accept=\".jpg,.jpeg,.png,.webp\"" "$B"'
check "  client-side size limit attribute" 'grep -q "data-max-bytes=\"5242880\"" "$B"'
check "  initials, no picture yet; no remove button" 'grep -q ">OO</span>" "$B" && ! grep -q "avatar-delete-form" "$B"'
check "  sidebar links to /account (current page)" 'grep -q "class=\"user__profile\" href=\"/account\"" "$B" && grep -A1 "user__profile" "$B" | grep -q "aria-current=\"page\""'
check "  not cached" '[ "$(header Cache-Control)" = no-store ]'
code=$(req "$GJ" GET /account)
check "guest → sign-in page" '[ "$code" = 303 ] && [ "$(header Location)" = /login ]'

section "upload"
code=$(upload "$OJ" "$P/pic.png" "me.png")
check "POST png → 303 back to /account" '[ "$code" = 303 ] && [ "$(header Location)" = /account ]'
check "  success message" '[[ "$(account_flash "$OJ")" == *"profile picture has been updated"* ]]'
NAME1=$(avatar_of $OWNER)
check "  random file name saved" '[[ "$NAME1" =~ ^[0-9a-f]{32}\.webp$ ]]'
check "  file in the uploads volume, owned by www-data, not world-readable" '[ "$(in_uploads "stat -c %U:%a $UPLOADS/$NAME1")" = "www-data:640" ]'
check "  nothing written under public/" '[ -z "$(find public -newer "$P/pic.png" -type f -name "*.webp")" ]'
req "$OJ" GET /account > /dev/null
check "  page shows the picture (sidebar and preview)" '[ "$(grep -c "src=\"/avatars/$OID?v=${NAME1:0:8}\"" "$B")" -ge 2 ] && grep -q "avatar-delete-form" "$B"'

section "serving"
code=$(req "$OJ" GET "/avatars/$OID?v=${NAME1:0:8}")
check "owner GET /avatars/{id} → 200 image/webp" '[ "$code" = 200 ] && [ "$(header Content-Type)" = image/webp ]'
check "  RIFF/WEBP bytes, 256×256" '[ "$(head -c 4 "$B")" = RIFF ] && [ "$(dd if="$B" bs=1 skip=8 count=4 2> /dev/null)" = WEBP ] && [ "$(inphp php -r "echo implode(\"x\", array_slice(getimagesizefromstring(stream_get_contents(STDIN)), 0, 2));" < "$B")" = 256x256 ]'
check "  nosniff, private cache, sandboxed CSP" '[ "$(header X-Content-Type-Options)" = nosniff ] && [ "$(header Cache-Control)" = "private, max-age=86400" ] && [[ "$(header Content-Security-Policy)" == *sandbox* ]]'
check "  HEAD works too" '[ "$(req "$OJ" HEAD "/avatars/$OID" --head)" = 200 ]'
code=$(req "$XJ" GET "/avatars/$OID")
check "another user → 404 (not 403: doesn't reveal the picture exists)" '[ "$code" = 404 ] && [ "$(header Content-Type)" != image/webp ]'
code=$(req "$GJ" GET "/avatars/$OID")
check "guest → sign-in page" '[ "$code" = 303 ] && [ "$(header Location)" = /login ]'
check "guest asking for JSON → 401" '[ "$(json "$GJ" GET "/avatars/$OID")" = 401 ]'
code=$(req "$AJ" GET "/avatars/$OID")
check "administrator → 200" '[ "$code" = 200 ] && [ "$(header Content-Type)" = image/webp ]'
req "$AJ" GET /admin/users > /dev/null
check "  admin users page shows it" 'grep -q "src=\"/avatars/$OID?v=${NAME1:0:8}\"" "$B"'
check "  user without a picture → 404" '[ "$(req "$AJ" GET "/avatars/$XID")" = 404 ]'
check "  unknown user → 404" '[ "$(req "$AJ" GET "/avatars/999999999")" = 404 ]'
code=$(req "$OJ" GET "/avatars/..%2f..%2fetc%2fpasswd")
check "path tricks are refused (400 from Nginx or 404)" '[ "$code" = 400 ] || [ "$code" = 404 ]'
check "POST /avatars/{id} → 405" '[ "$(req "$OJ" POST "/avatars/$OID")" = 405 ]'

section "rejected uploads (the picture stays as it was)"
# reject <label> <file> <file name sent> <part of the expected message>
reject() {
    local expected=$4 code msg
    code=$(upload "$OJ" "$2" "$3")
    msg=$(account_flash "$OJ")
    check "$1" '[ "$code" = 303 ] && [[ "$msg" == *"$expected"* ]] && [ "$(avatar_of $OWNER)" = "$NAME1" ]'
}
reject "text renamed .png → not a picture" "$P/text.png" "me.png" "isn't a JPG, PNG or WebP"
reject "php script → not a picture" "$P/shell.php" "shell.php" "isn't a JPG, PNG or WebP"
reject "php script named .png → not a picture" "$P/shell.php" "shell.png" "isn't a JPG, PNG or WebP"
reject "svg with a script → not a picture" "$P/evil.svg" "evil.svg" "isn't a JPG, PNG or WebP"
reject "gif → not accepted" "$P/pic.gif" "pic.gif" "isn't a JPG, PNG or WebP"
reject "png named .jpg → name doesn't match" "$P/pic.png" "pic.jpg" "doesn't match"
reject "png named .png.php → name doesn't match" "$P/pic.png" "pic.png.php" "doesn't match"
reject "6 MB → app limit" "$P/big6.png" "big.png" "too large. Pictures can be up to 5 MB"
reject "8.3 MB → upload_max_filesize" "$P/big8.png" "big.png" "too large"
T=$(csrf "$OJ" /account)
code=$(req "$OJ" POST /account/avatar -F "_csrf=$T")
check "no file chosen → message" '[ "$code" = 303 ] && [[ "$(account_flash "$OJ")" == *"Choose a picture"* ]]'
code=$(req "$OJ" POST /account/avatar -F "_csrf=bad" -F "avatar=@$P/pic.jpg;filename=pic.jpg")
check "wrong CSRF token → refused, nothing saved" '[ "$code" = 303 ] && [[ "$(account_flash "$OJ")" == *"session"* ]] && [ "$(avatar_of $OWNER)" = "$NAME1" ]'
code=$(req "$OJ" POST /account/avatar -F "avatar=@$P/big12.png;filename=big.png")
check "12 MB → refused by Nginx (413) before PHP" '[ "$code" = 413 ] && [ "$(avatar_of $OWNER)" = "$NAME1" ]'
check "  rejects are in the security log" 'docker compose logs --since "$START" php 2>&1 | grep -q "avatar_rejected.*\"user_id\":$OID.*\"reason\":\"type\""'
check "no stray files from rejects" '[ "$(files)" = "$((FILES_BEFORE + 1))" ]'

section "polyglot and replace"
code=$(upload "$OJ" "$P/poly.png" "poly.png")
NAME2=$(avatar_of $OWNER)
check "png with appended PHP is accepted as a picture" '[ "$code" = 303 ] && [[ "$NAME2" =~ ^[0-9a-f]{32}\.webp$ ]] && [ "$NAME2" != "$NAME1" ]'
check "  …and the PHP is gone from the stored file" '! in_uploads "grep -q system $UPLOADS/$NAME2"'
check "  replaced file is deleted" '! in_uploads "test -e $UPLOADS/$NAME1"'
code=$(upload "$OJ" "$P/pic.jpg" "Portrait.JPG")
NAME3=$(avatar_of $OWNER)
check "jpeg (capital extension) replaces it" '[ "$code" = 303 ] && [ "$NAME3" != "$NAME2" ] && ! in_uploads "test -e $UPLOADS/$NAME2"'
req "$OJ" GET /account > /dev/null
check "  address changes with the picture (cache busting)" 'grep -q "/avatars/$OID?v=${NAME3:0:8}" "$B" && ! grep -q "v=${NAME2:0:8}" "$B"'
check "one file per account" '[ "$(files)" = "$((FILES_BEFORE + 1))" ]'

section "remove"
code=$(req "$OJ" POST /account/avatar/delete -d "_csrf=bad")
check "remove with a wrong CSRF token → nothing removed" '[ "$code" = 303 ] && [ "$(avatar_of $OWNER)" = "$NAME3" ]'
T=$(csrf "$OJ" /account)
code=$(req "$OJ" POST /account/avatar/delete -d "_csrf=$T")
check "remove → 303, message" '[ "$code" = 303 ] && [[ "$(account_flash "$OJ")" == *"has been removed"* ]]'
check "  column cleared, file deleted" '[ -z "$(avatar_of $OWNER)" ] && ! in_uploads "test -e $UPLOADS/$NAME3" && [ "$(files)" = "$FILES_BEFORE" ]'
check "  /avatars/{id} → 404" '[ "$(req "$OJ" GET "/avatars/$OID")" = 404 ]'
check "GET /account/avatar → 405" '[ "$(req "$OJ" GET /account/avatar)" = 405 ]'

section "Polish"
T=$(csrf "$OJ" /account)
req "$OJ" POST /language -d "_csrf=$T" -d locale=pl -d return_to=/account > /dev/null
upload "$OJ" "$P/text.png" "me.png" > /dev/null
msg=$(account_flash "$OJ")
check "error message in Polish" 'grep -q "Ten plik nie jest zdj" <<< "$msg"'
check "  page in Polish" 'grep -q "profilowe" "$B" && grep -q "Wybierz zdj" "$B"'

cleanup
check "cleanup: accounts and files gone" '[ "$(sql "select count(*) from users where email ilike '"'"'%.avatar@example.com'"'"'")" = 0 ] && [ "$(files)" = "$FILES_BEFORE" ]'
finish
