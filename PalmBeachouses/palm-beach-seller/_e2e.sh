#!/bin/bash
# E2E: drive the seller-valuation + lead-dashboard workflow over HTTP.
set -e
BASE="http://localhost:8082"
SCR="/tmp/e2e"
mkdir -p "$SCR"

echo "===== STEP 1: log in as admin ====="
# Get login page + cookies
curl -s -c "$SCR/cookies.txt" "$BASE/wp-login.php" -o "$SCR/login.html"
NONCE=$(grep -o 'name="wp-login" value="[^"]*"' "$SCR/login.html" | head -1 | sed 's/.*value="//;s/"//')
echo "login nonce: $NONCE"

# POST credentials
curl -s -b "$SCR/cookies.txt" -c "$SCR/cookies.txt" \
  --data-urlencode "log=admin" \
  --data-urlencode "pwd=PbrE2eTest!2026" \
  --data-urlencode "wp-submit=Log In" \
  --data-urlencode "redirect_to=$BASE/wp-admin/" \
  --data-urlencode "testcookie=1" \
  "$BASE/wp-login.php" -o "$SCR/login_resp.html" -w "login HTTP %{http_code} -> redirect %{redirect_url}\n"

# Verify we're authenticated
curl -s -b "$SCR/cookies.txt" "$BASE/wp-admin/" -o "$SCR/admin.html" -w "wp-admin HTTP %{http_code}\n"
grep -qi "dashboard" "$SCR/admin.html" && echo "AUTH OK: wp-admin dashboard reached" || echo "AUTH FAIL"

echo
echo "===== STEP 2: open the Leads dashboard (Tools -> Leads) ====="
curl -s -b "$SCR/cookies.txt" "$BASE/wp-admin/tools.php?page=pbr-leads" -o "$SCR/leads.html" -w "leads page HTTP %{http_code}\n"
# Extract a list-table nonce for CSV export (if present)
echo "leads page bytes: $(wc -c < "$SCR/leads.html")"
grep -o 'data-nonce="[^"]*"' "$SCR/leads.html" | head -1

echo
echo "===== STEP 3: confirm the valuation form is on the front page ====="
curl -s "$BASE/" -o "$SCR/home.html" -w "home HTTP %{http_code}\n"
grep -q 'name="pbr_address"' "$SCR/home.html" && echo "FORM OK: valuation form present" || echo "FORM MISSING"
grep -qi "Discover What Your Home Is Worth" "$SCR/home.html" && echo "HEADLINE OK" || echo "HEADLINE MISSING"

echo
echo "===== STEP 4: submit a valuation request (front channel) ====="
# Grab form nonce if present
FN=$(grep -o 'name="pbr_nonce" value="[^"]*"' "$SCR/home.html" | head -1 | sed 's/.*value="//;s/"//')
echo "form nonce: $FN"
curl -s -c "$SCR/pub.txt" "$BASE/" -o /dev/null  # warm cookies
curl -s -b "$SCR/pub.txt" -c "$SCR/pub.txt" \
  --data-urlencode "pbr_address=123 Ocean Drive" \
  --data-urlencode "pbr_name=Jordan Test" \
  --data-urlencode "pbr_email=jordan.test@example.com" \
  --data-urlencode "pbr_phone=561-555-0142" \
  --data-urlencode "pbr_property_type=Single Family" \
  --data-urlencode "pbr_bedrooms=4" \
  --data-urlencode "pbr_bathrooms=3" \
  --data-urlencode "pbr_sqft=2800" \
  --data-urlencode "pbr_timeframe=1-3 months" \
  --data-urlencode "pbr_comments=E2E test submission" \
  --data-urlencode "pbr_hp=" \
  --data-urlencode "pbr_submit=Request My Free Home Valuation" \
  "$BASE/?pbr_submit=1" -o "$SCR/submit.html" -w "submit HTTP %{http_code}\n"
grep -qi "thank you\|received\|confirmation" "$SCR/submit.html" && echo "SUBMIT OK: confirmation shown" || echo "SUBMIT: no confirmation text found (check)"

echo
echo "===== STEP 5: find the lead in the dashboard ====="
curl -s -b "$SCR/cookies.txt" "$BASE/wp-admin/tools.php?page=pbr-leads" -o "$SCR/leads2.html" -w "leads2 HTTP %{http_code}\n"
grep -qi "123 Ocean Drive" "$SCR/leads2.html" && echo "LEAD OK: new lead visible in dashboard" || echo "LEAD MISSING from dashboard"
# Grab lead edit URL (post ID)
LEAD_ID=$(grep -o 'tools.php?page=pbr-lead-edit&lead=[0-9]*' "$SCR/leads2.html" | head -1 | grep -o 'lead=[0-9]*' | head -1)
echo "lead edit ref: $LEAD_ID"

echo
echo "===== DONE ====="
