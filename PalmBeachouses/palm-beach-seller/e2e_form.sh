#!/usr/bin/env bash
set -u
BASE="http://localhost:8082"
PAGE="/free-home-valuation/"
UA="Mozilla/5.0 (E2E) palm-beach-realty"

# 1) Fetch the form page and extract the nonce + ts token.
html=$(curl -s -A "$UA" "${BASE}${PAGE}")
nonce=$(printf '%s' "$html" | grep -o 'name="pbr_valuation_nonce" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//')
echo "nonce_len=${#nonce}"
if [ -z "$nonce" ]; then echo "FAIL: no nonce found"; exit 1; fi

# 2) POST a valid submission.
resp=$(curl -s -A "$UA" -X POST "${BASE}${PAGE}" \
  --data-urlencode "pbr_action=submit_valuation" \
  --data-urlencode "pbr_valuation_nonce=${nonce}" \
  --data-urlencode "pbr_website=" \
  --data-urlencode "pbr_address=1200 Ocean Drive, Manalapan, FL 33462" \
  --data-urlencode "pbr_name=E2E Test Homeowner" \
  --data-urlencode "pbr_email=e2e.test@example.com" \
  --data-urlencode "pbr_phone=561-555-0142" \
  --data-urlencode "pbr_property_type=Single Family" \
  --data-urlencode "pbr_bedrooms=4" \
  --data-urlencode "pbr_bathrooms=3" \
  --data-urlencode "pbr_sqft=2800" \
  --data-urlencode "pbr_timeframe=Within 3 months" \
  --data-urlencode "pbr_comments=E2E automated submission")

# 3) Inspect the response.
if printf '%s' "$resp" | grep -q 'pbr-valuation-success'; then
  echo "RESULT: SUCCESS confirmation rendered"
else
  echo "RESULT: no success block; errors present:"
  printf '%s' "$resp" | grep -o 'pbr-valuation-error[^<]*<' | head -5
  exit 1
fi

# 4) Verify the lead post was created via wp-cli.
echo "--- lead list ---"
docker exec pbs-site wp post list --post_type=lead --allow-root --fields=ID,title,post_status 2>&1 | head -8
echo "--- lead meta (last lead) ---"
lid=$(docker exec pbs-site wp post list --post_type=lead --allow-root --fields=ID 2>/dev/null | tail -1 | tr -d '[:space:]')
echo "lead_id=${lid}"
docker exec pbs-site wp post meta list "${lid}" --allow-root 2>&1 | head -30
