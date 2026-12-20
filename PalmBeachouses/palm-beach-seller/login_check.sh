#!/usr/bin/env bash
set -u
cd "$(dirname "$0")"
set -a; source .env; set +a
WP_PORT="${WP_PORT:-8082}"
BASE="http://localhost:${WP_PORT}"
JAR=$(mktemp)

curl -s -c "$JAR" -o /dev/null "$BASE/wp-login.php"
NONCE=$(curl -s -b "$JAR" "$BASE/wp-login.php" | grep -o 'name="wp-login-nonce" value="[^"]*"' | sed 's/.*value="//;s/"//')
echo "nonce: ${NONCE:0:8}..."
curl -s -b "$JAR" -c "$JAR" -o /dev/null \
  --data-urlencode "log=$WP_ADMIN_USER" \
  --data-urlencode "pwd=$WP_ADMIN_PASS" \
  --data-urlencode "wp-login-nonce=$NONCE" \
  --data-urlencode "redirect_to=$BASE/wp-admin/" \
  --data-urlencode "submit=Log+In" \
  "$BASE/wp-login.php"
echo "final URL after login:"
curl -s -b "$JAR" -o /dev/null -w "%{url_effective}\n" -L "$BASE/wp-admin/"
rm -f "$JAR"
