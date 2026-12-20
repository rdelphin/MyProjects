#!/usr/bin/env bash
# E2E test: submit valuation form -> verify lead created -> dashboard actions
set -u
BASE="http://localhost:8082"
ACTION_URL="$BASE/free-home-valuation/"
JAR="$(mktemp /tmp/pbr-cookies.XXXXXX)"
trap 'rm -f "$JAR"' EXIT

echo "=== 1. Fetch homepage, extract nonce ==="
HOME_HTML="$(curl -s "$BASE/")"
NONCE="$(printf '%s' "$HOME_HTML" | grep -o 'name="pbr_valuation_nonce" value="[^"]*"' | sed 's/.*value="//; s/"//')"
echo "nonce: ${NONCE:-<NOT FOUND>}"
if [ -z "${NONCE:-}" ]; then echo "FAIL: no nonce"; exit 1; fi

echo "=== 2. Submit valuation form ==="
RESP="$(curl -s -c "$JAR" -b "$JAR" \
  -d "pbr_action=submit_valuation" \
  -d "pbr_valuation_nonce=$NONCE" \
  -d "pbr_address=123 Coconut Ln, Palm Beach, FL 33480" \
  -d "pbr_name=Test Homeowner" \
  -d "pbr_email=homeowner@example.com" \
  -d "pbr_phone=5615550123" \
  -d "pbr_property_type=Single Family" \
  -d "pbr_bedrooms=4" \
  -d "pbr_bathrooms=3" \
  -d "pbr_sqft=2800" \
  -d "pbr_timeframe=1-3 Months" \
  -d "pbr_comments=E2E test submission" \
  -d "pbr_website=" \
  "$ACTION_URL")"

echo "--- confirmation check ---"
if printf '%s' "$RESP" | grep -qi "thank you"; then
  echo "PASS: confirmation message present"
else
  echo "NOTE: no 'thank you' text; dumping relevant part of response:"
  printf '%s' "$RESP" | grep -i -A2 -B2 "valuation\|lead\|error\|thank" | head -30
fi

echo "=== 3. Verify a lead CPT post exists (via WP-CLI not available; use REST/admin? use PHP) ==="
echo "Done submitting. Lead verification via PHP next."
