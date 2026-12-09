#!/usr/bin/env bash
set -u

BASE="${BASE_URL:-http://localhost/BEEDSBERRY-Web-development}"
ADMIN_EMAIL="${ADMIN_EMAIL:-}"
ADMIN_PASS="${ADMIN_PASS:-}"

STAMP="$(date +%Y%m%d-%H%M%S)"
HERE="$(cd "$(dirname "$0")" && pwd)"
OUT_DIR="$HERE/evidence"
OUT="$OUT_DIR/results-$STAMP.txt"
WORK="$(mktemp -d)"
HDR="$WORK/headers"
BODY="$WORK/body"
mkdir -p "$OUT_DIR"
trap 'rm -rf "$WORK"' EXIT

PASS_COUNT=0
FAIL_COUNT=0
SKIP_COUNT=0
CODE=""
LOC=""

PASSWORD_OK="Secure123"
EMAIL_A="sectest.a.$STAMP@example.com"
EMAIL_B="sectest.b.$STAMP@example.com"
EMAIL_C="sectest.c.$STAMP@example.com"
EMAIL_LOCK="sectest.lock.$STAMP@example.com"
EMAIL_CONTACT="sectest.contact.$STAMP@example.com"
NAME_SQLI="Robert'); DROP TABLE users;--"
NAME_XSS="<script>alert(1)</script>"
XSS_ENCODED="%3Cscript%3Ealert(1)%3C/script%3E"

log() { printf '%s\n' "$*" | tee -a "$OUT"; }

record() {
  local id="$1" desc="$2" expected="$3" actual="$4" verdict="$5"
  case "$verdict" in
    PASS) PASS_COUNT=$((PASS_COUNT + 1)) ;;
    FAIL) FAIL_COUNT=$((FAIL_COUNT + 1)) ;;
    *) SKIP_COUNT=$((SKIP_COUNT + 1)) ;;
  esac
  log "[$verdict] $id  $desc"
  log "          expected: $expected"
  log "          actual:   $actual"
}

request() {
  local method="$1" path="$2" jar="$3"
  shift 3
  local args=(-s -m 20 -D "$HDR" -o "$BODY" -w '%{http_code}' -X "$method")
  if [ -n "$jar" ]; then
    args+=(-b "$jar" -c "$jar")
  fi
  CODE="$(curl "${args[@]}" "$@" "$BASE/$path")"
  LOC="$(grep -i '^location:' "$HDR" 2>/dev/null | tail -1 | sed 's/^[Ll]ocation: *//' | tr -d '\r')"
}

check_redirect() {
  local id="$1" desc="$2" pattern="$3" verdict="FAIL"
  if { [ "$CODE" = "302" ] || [ "$CODE" = "303" ]; } && [[ "$LOC" =~ $pattern ]]; then
    verdict="PASS"
  fi
  record "$id" "$desc" "redirect matching /$pattern/" "HTTP $CODE ${LOC:+-> $LOC}" "$verdict"
}

check_status() {
  local id="$1" desc="$2" wanted="$3" verdict="FAIL"
  if [ "$CODE" = "$wanted" ]; then
    verdict="PASS"
  fi
  record "$id" "$desc" "HTTP $wanted" "HTTP $CODE ${LOC:+-> $LOC}" "$verdict"
}

check_body_absent() {
  local id="$1" desc="$2" needle="$3" verdict="PASS" actual="not present in response (HTTP $CODE)"
  if grep -qF -- "$needle" "$BODY"; then
    verdict="FAIL"
    actual="FOUND in response (HTTP $CODE)"
  fi
  record "$id" "$desc" "raw text absent: $needle" "$actual" "$verdict"
}

check_body_present() {
  local id="$1" desc="$2" needle="$3" verdict="FAIL" actual="not present in response (HTTP $CODE)"
  if grep -qF -- "$needle" "$BODY"; then
    verdict="PASS"
    actual="present in response (HTTP $CODE)"
  fi
  record "$id" "$desc" "text present: $needle" "$actual" "$verdict"
}

cookie_value() {
  awk -v n="$2" '$6 == n { print $7 }' "$1" 2>/dev/null | tail -1
}

cookie_header() {
  grep -i "^set-cookie: $1=" "$HDR" 2>/dev/null | tail -1 | tr -d '\r'
}

signup() {
  request POST process_signup.php "" \
    --data-urlencode "firstName=$2" --data-urlencode "lastName=Tester" \
    --data-urlencode "email=$1" --data-urlencode "password=$3" \
    --data-urlencode "confirmPassword=$3"
}

login_customer() {
  local jar="$1" email="$2" pass="$3"
  shift 3
  request POST process_login.php "$jar" \
    --data-urlencode "email=$email" --data-urlencode "password=$pass" "$@"
}

login_admin() {
  request POST process_admin_login.php "$1" \
    --data-urlencode "email=$2" --data-urlencode "password=$3"
}

place_order() {
  local jar="$1" theme="$2"
  request POST process_order.php "$jar" \
    --data-urlencode "series=Pink" --data-urlencode "layers=3" \
    --data-urlencode "beads=Glass" --data-urlencode "theme=$theme" \
    --data-urlencode "letterChoice=no"
}

: > "$OUT"
log "BEEDSBERRY security test run"
log "Date:   $(date '+%Y-%m-%d %H:%M:%S')"
log "Target: $BASE"
log "Curl:   $(curl --version | head -1)"
log "Admin tests: $([ -n "$ADMIN_EMAIL" ] && [ -n "$ADMIN_PASS" ] && echo enabled || echo skipped, set ADMIN_EMAIL and ADMIN_PASS to enable)"
log ""

request GET beedsberryHome.php ""
if [ "$CODE" = "000" ] || [ "$CODE" = "500" ]; then
  log "Cannot reach the site (HTTP $CODE). Check Apache, MySQL, config.local.php and BASE_URL, then run again."
  exit 2
fi

log "== 1. Access control: guest (no session) =="
request GET shop.php ""
check_redirect AC-01 "Guest opens shop.php" 'custlogin\.php'
request GET order.php ""
check_redirect AC-02 "Guest opens order.php" 'custlogin\.php'
request GET "order-success.php?order=1" ""
check_redirect AC-03 "Guest opens order-success.php?order=1" 'custlogin\.php'
request POST process_order.php "" --data-urlencode "series=Pink" --data-urlencode "layers=3" --data-urlencode "beads=Glass" --data-urlencode "theme=x"
check_redirect AC-04 "Guest posts an order to process_order.php" 'custlogin\.php'
request GET dashboard.php ""
check_redirect AC-05 "Guest opens admin dashboard.php" '(^|/)login\.php($|\?)'
request POST delete_message.php "" --data-urlencode "id=0"
check_redirect AC-06 "Guest posts to delete_message.php" '(^|/)login\.php($|\?)'
request GET clear_messages.php ""
check_redirect AC-07 "Guest opens clear_messages.php" '(^|/)login\.php($|\?)'
log ""

log "== 2. Test accounts =="
JAR_A="$WORK/a.jar"
JAR_B="$WORK/b.jar"
A_OK=0
B_OK=0

request GET custlogin.php "$JAR_A"
SID_BEFORE="$(cookie_value "$JAR_A" BEEDSBERRY_CUST_SESS)"

signup "$EMAIL_A" "$NAME_SQLI" "$PASSWORD_OK"
check_redirect SQ-04a "Signup with SQL-injection text in the first name is accepted as plain data" 'signup=success'

login_customer "$JAR_A" "$EMAIL_A" "$PASSWORD_OK"
if [[ "$LOC" =~ shop\.php ]]; then A_OK=1; fi
check_redirect SQ-04b "Customer A logs in after that signup (users table intact)" 'shop\.php'
COOKIE_LINE="$(cookie_header BEEDSBERRY_CUST_SESS)"
SID_AFTER="$(cookie_value "$JAR_A" BEEDSBERRY_CUST_SESS)"

signup "$EMAIL_B" "$NAME_XSS" "$PASSWORD_OK"
login_customer "$JAR_B" "$EMAIL_B" "$PASSWORD_OK"
if [[ "$LOC" =~ shop\.php ]]; then B_OK=1; fi
check_redirect SETUP-B "Customer B signs up with script tags in the first name and logs in" 'shop\.php'
log ""

log "== 3. SQL injection =="
JAR_X="$WORK/x.jar"
login_customer "$JAR_X" "'or'1'='1@example.com" "x"
check_redirect SQ-01a "Customer login with SQL payload as email" 'custlogin\.php\?error=invalid'
request GET shop.php "$JAR_X"
check_redirect SQ-01b "That session cannot open shop.php" 'custlogin\.php'

if [ "$A_OK" = "1" ]; then
  JAR_Y="$WORK/y.jar"
  login_customer "$JAR_Y" "$EMAIL_A" "' OR '1'='1"
  check_redirect SQ-02 "Customer login with SQL payload as password" 'custlogin\.php\?error=invalid'
  request GET shop.php "$JAR_A"
  check_body_present SQ-04c "Stored SQL-injection name is shown as literal text" "DROP TABLE users;--"
  place_order "$JAR_A" "x'); DROP TABLE orders;--"
  check_redirect SQ-06a "Order with SQL payload in the theme is accepted as plain data" 'order-success\.php\?order=[0-9]+'
  SQLI_ORDER="$(printf '%s' "$LOC" | sed -n 's/.*order=\([0-9][0-9]*\).*/\1/p')"
  request GET "order-success.php?order=$SQLI_ORDER" "$JAR_A"
  check_body_present SQ-06b "Orders table still works afterwards" "Order #$SQLI_ORDER"
else
  record SQ-02 "Customer login with SQL payload as password" "needs customer A" "customer A could not log in" SKIP
  record SQ-06a "Order with SQL payload in the theme" "needs customer A" "customer A could not log in" SKIP
fi

JAR_Z="$WORK/z.jar"
request POST process_admin_login.php "$JAR_Z" --data-urlencode "email='or'1'='1@example.com" --data-urlencode "password=x"
check_redirect SQ-03 "Admin login with SQL payload as email" '(^|/)login\.php\?error=invalid'

request POST process_contact.php "" \
  --data-urlencode "firstName=Sec" --data-urlencode "lastName=Test" \
  --data-urlencode "email=$EMAIL_CONTACT" --data-urlencode "concern=Other" \
  --data-urlencode "message='); DELETE FROM messages;--"
check_redirect SQ-05 "Contact message with SQL payload is accepted as plain data" '(^|/)contact\.php$'
log ""

log "== 4. Cross-site scripting =="
JAR_C="$WORK/c.jar"
request POST process_contact.php "$JAR_C" \
  --data-urlencode "firstName=\"><img src=x onerror=alert(1)>" --data-urlencode "lastName=Test" \
  --data-urlencode "email=$EMAIL_CONTACT" --data-urlencode "concern=Other" \
  --data-urlencode "message=<script>alert('XSS-$STAMP')</script>"
request GET contact.php "$JAR_C"
check_body_absent XS-01a "Contact success note does not echo a raw img tag" "<img src=x onerror"
check_body_present XS-01b "Contact success note shows it escaped" "&lt;img src=x onerror"

if [ "$B_OK" = "1" ]; then
  request GET shop.php "$JAR_B"
  check_body_absent XS-03a "Shop greeting does not output raw script tags from the name" "<script>alert(1)</script>"
  check_body_present XS-03b "Shop greeting shows the name escaped" "&lt;script&gt;alert(1)&lt;/script&gt;"
else
  record XS-03 "Shop greeting escaping" "needs customer B" "customer B could not log in" SKIP
fi

request GET "contact.php?error=$XSS_ENCODED" ""
check_body_absent XS-04a "contact.php?error= does not reflect input" "<script>alert(1)</script>"
request GET "custsignup.php?error=$XSS_ENCODED" ""
check_body_absent XS-04b "custsignup.php?error= does not reflect input" "<script>alert(1)</script>"
request GET "custlogin.php?error=$XSS_ENCODED" ""
check_body_absent XS-04c "custlogin.php?error= does not reflect input" "<script>alert(1)</script>"
if [ "$A_OK" = "1" ]; then
  request GET "order.php?series=$XSS_ENCODED" "$JAR_A"
  check_body_absent XS-04d "order.php?series= does not reflect input" "<script>alert(1)</script>"
  request GET "order-success.php?order=$XSS_ENCODED" "$JAR_A"
  check_body_absent XS-04e "order-success.php?order= does not reflect input" "<script>alert(1)</script>"
fi

JAR_ADMIN="$WORK/admin.jar"
ADMIN_OK=0
if [ -n "$ADMIN_EMAIL" ] && [ -n "$ADMIN_PASS" ]; then
  login_admin "$JAR_ADMIN" "$ADMIN_EMAIL" "$ADMIN_PASS"
  ADMIN_COOKIE_LINE="$(cookie_header BEEDSBERRY_ADMIN_SESS)"
  if [[ "$LOC" =~ dashboard\.php ]]; then ADMIN_OK=1; fi
  check_redirect AD-00 "Admin logs in with the supplied credentials" 'dashboard\.php'
fi
if [ "$ADMIN_OK" = "1" ]; then
  request GET dashboard.php "$JAR_ADMIN"
  check_body_absent XS-02a "Admin dashboard does not output the stored script tag" "<script>alert('XSS-$STAMP')</script>"
  check_body_present XS-02b "Admin dashboard shows the stored message escaped" "&lt;script&gt;alert("
else
  record XS-02 "Stored XSS on the admin dashboard" "needs admin credentials" "skipped" SKIP
fi
log ""

log "== 5. Forged forms and tampered parameters =="
if [ "$A_OK" = "1" ]; then
  request POST process_order.php "$JAR_A" \
    -H "Origin: http://evil.example" -H "Referer: http://evil.example/attack.html" \
    --data-urlencode "series=Bad" --data-urlencode "layers=0"
  check_status FF-01 "Cross-site POST to process_order.php without a CSRF token is rejected (Task 2)" 403

  login_customer "$WORK/esc.jar" "$EMAIL_A" "$PASSWORD_OK" --data-urlencode "role=admin" --data-urlencode "admin_id=1" --data-urlencode "user_id=1"
  request GET dashboard.php "$WORK/esc.jar"
  check_redirect FF-03 "Extra role/admin_id/user_id fields at login do not open the dashboard" '(^|/)login\.php($|\?)'

  request POST process_order.php "$JAR_A" \
    --data-urlencode "series=Hacker" --data-urlencode "layers=99" --data-urlencode "beads=Gold" \
    --data-urlencode "theme=x" --data-urlencode "total=1" --data-urlencode "unit_price=1"
  check_redirect FF-05 "Order with invalid series, layers, bead and a forged price is refused" 'error=invalid'
else
  record FF-01 "Cross-site POST to process_order.php" "needs customer A" "customer A could not log in" SKIP
fi

if [ "$ADMIN_OK" = "1" ]; then
  request POST delete_message.php "$JAR_ADMIN" \
    -H "Origin: http://evil.example" -H "Referer: http://evil.example/attack.html" \
    --data-urlencode "id=0"
  check_status FF-02 "Cross-site POST to delete_message.php without a CSRF token is rejected (Task 2)" 403
else
  record FF-02 "Cross-site POST to delete_message.php" "needs admin credentials" "skipped" SKIP
fi
log ""

log "== 6. URL and session tampering =="
if [ "$A_OK" = "1" ]; then
  request GET dashboard.php "$JAR_A"
  check_redirect UT-01 "Customer A opens the admin dashboard" '(^|/)login\.php($|\?)'
  request POST delete_message.php "$JAR_A" --data-urlencode "id=0"
  check_redirect UT-02 "Customer A posts to delete_message.php" '(^|/)login\.php($|\?)'
  request GET clear_messages.php "$JAR_A"
  check_redirect UT-03 "Customer A opens clear_messages.php" '(^|/)login\.php($|\?)'

  place_order "$JAR_A" "security test order"
  check_redirect UT-04 "Customer A places a valid order" 'order-success\.php\?order=[0-9]+'
  ORDER_A="$(printf '%s' "$LOC" | sed -n 's/.*order=\([0-9][0-9]*\).*/\1/p')"

  request GET "order-success.php?order=$ORDER_A" "$JAR_A"
  check_body_present UT-05 "Customer A sees own order number" "Order #$ORDER_A"

  if [ "$B_OK" = "1" ] && [ -n "$ORDER_A" ]; then
    request GET "order-success.php?order=$ORDER_A" "$JAR_B"
    check_body_absent UT-06 "Customer B cannot see customer A's order number" "Order #$ORDER_A"
  fi

  request GET "order-success.php?order=999999" "$JAR_A"
  check_body_absent UT-07 "Unknown order number is not echoed" "Order #999999"

  CUST_SID="$(cookie_value "$JAR_A" BEEDSBERRY_CUST_SESS)"
  request GET dashboard.php "" -H "Cookie: BEEDSBERRY_ADMIN_SESS=$CUST_SID"
  check_redirect UT-08 "Customer session id replayed as an admin cookie does not open the dashboard" '(^|/)login\.php($|\?)'
fi
request GET dashboard.php "" -H "Cookie: BEEDSBERRY_ADMIN_SESS=forgedsessionid1234567890abcdef"
check_redirect UT-09 "Made-up admin session id does not open the dashboard" '(^|/)login\.php($|\?)'
request GET shop.php "" -H "Cookie: BEEDSBERRY_CUST_SESS=forgedsessionid1234567890abcdef"
check_redirect UT-10 "Made-up customer session id does not open shop.php" 'custlogin\.php'
log ""

log "== 7. Session hardening and lockout (Task 3 evidence) =="
if [ "$A_OK" = "1" ]; then
  if grep -qi 'HttpOnly' <<<"$COOKIE_LINE" && grep -qi 'SameSite=Lax' <<<"$COOKIE_LINE"; then
    record SS-01 "Customer session cookie flags" "BEEDSBERRY_CUST_SESS with HttpOnly and SameSite=Lax" "$COOKIE_LINE" PASS
  else
    record SS-01 "Customer session cookie flags" "BEEDSBERRY_CUST_SESS with HttpOnly and SameSite=Lax" "${COOKIE_LINE:-no cookie header found}" FAIL
  fi
  if [ -n "$SID_BEFORE" ] && [ -n "$SID_AFTER" ] && [ "$SID_BEFORE" != "$SID_AFTER" ]; then
    record SS-02 "Session id changes at login" "different id before and after login" "changed" PASS
  else
    record SS-02 "Session id changes at login" "different id before and after login" "before=${SID_BEFORE:-none} after=${SID_AFTER:-none}" FAIL
  fi
fi
if [ "$ADMIN_OK" = "1" ]; then
  if grep -qi 'HttpOnly' <<<"$ADMIN_COOKIE_LINE" && grep -qi 'SameSite=Strict' <<<"$ADMIN_COOKIE_LINE"; then
    record SS-03 "Admin session cookie flags" "BEEDSBERRY_ADMIN_SESS with HttpOnly and SameSite=Strict" "$ADMIN_COOKIE_LINE" PASS
  else
    record SS-03 "Admin session cookie flags" "BEEDSBERRY_ADMIN_SESS with HttpOnly and SameSite=Strict" "${ADMIN_COOKIE_LINE:-no cookie header found}" FAIL
  fi
fi

for n in 1 2 3 4; do
  login_customer "$WORK/lock.jar" "$EMAIL_LOCK" "wrong-password-$n"
done
check_redirect SS-04a "Fourth wrong password is still a normal failure" 'error=invalid'
login_customer "$WORK/lock.jar" "$EMAIL_LOCK" "wrong-password-5"
check_redirect SS-04b "Fifth wrong password locks the account" 'error=locked'
login_customer "$WORK/lock.jar" "$EMAIL_LOCK" "wrong-password-6"
check_redirect SS-04c "Further attempts stay locked" 'error=locked'
request GET "custlogin.php?error=locked" "$WORK/lock.jar"
check_body_present SS-04d "Lock message shows remaining time" "Please try again in"

for weak in "abcdefg1" "abcdefgh" "12345678" "abc12"; do
  signup "sectest.c.$STAMP.$RANDOM@example.com" "Weak" "$weak"
  case "$weak" in
    abcdefg1) record SS-05a "Password abcdefg1 (8 chars, letter and number) is accepted" "signup=success" "HTTP $CODE -> $LOC" "$([[ "$LOC" =~ signup=success ]] && echo PASS || echo FAIL)" ;;
    *) check_redirect "SS-05-$weak" "Weak password $weak is rejected" 'error=weak' ;;
  esac
done
log ""

log "== Summary =="
log "Passed:  $PASS_COUNT"
log "Failed:  $FAIL_COUNT"
log "Skipped: $SKIP_COUNT"
log "Results saved to: $OUT"
log "Clean up the test data with security/cleanup_test_data.sql (rows use sectest.*@example.com)."

if [ "$FAIL_COUNT" -gt 0 ]; then exit 1; fi
exit 0
