#!/usr/bin/env bash
set -u
cd "$(dirname "$0")"
set -a; source .env; set +a
WP_PORT="${WP_PORT:-8082}"
BASE="http://localhost:${WP_PORT}"
JAR=$(mktemp)

# 1. Log in and grab a session cookie
curl -s -c "$JAR" -o /dev/null "$BASE/wp-login.php"
curl -s -b "$JAR" -c "$JAR" -o /dev/null \
  --data-urlencode "log=$WP_ADMIN_USER" \
  --data-urlencode "pwd=$WP_ADMIN_PASS" \
  --data-urlencode "redirect_to=$BASE/wp-admin/" \
  --data-urlencode "testcookie=1" \
  --data-urlencode "submit=Log+In" \
  "$BASE/wp-login.php"

# 2. Use the session to create an Application Password via REST (no nonce needed for this)
APP_PW=$(curl -s -b "$JAR" -X POST "$BASE/wp-json/wp/v2/users/me/application-passwords" \
  -H "Content-Type: application/json" \
  -d '{"name":"e2e-test","context":"edit"}' \
  | grep -o '"application_password":"[^"]*"' | sed 's/.*"application_password":"//;s/"//')

echo "APP_PW=${APP_PW:0:4}... (len ${#APP_PW})"
rm -f "$JAR"

if [ -z "$APP_PW" ]; then
  echo "FAIL: could not create application password"
  exit 1
fi

# 3. Verify REST auth works
REST_OK=$(curl -s -u "$WP_ADMIN_USER:$APP_PW" "$BASE/wp-json/wp/v2/users/me?context=edit" | grep -o '"id":[0-9]*' | head -1)
echo "REST users/me: $REST_OK"

# Store for other scripts
echo "E2E_APP_PW=$APP_PW" > .e2e_token
