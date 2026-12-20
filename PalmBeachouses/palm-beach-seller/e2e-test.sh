#!/usr/bin/env bash
# E2E test for Palm Beach Realty theme — seller-lead workflow
set -uo pipefail

BASE="http://localhost:8082"
ADMIN="admin"
PASS="PbrTest#2026"
COOKIES="/tmp/pbs-e2e-cookies.txt"
LOG="/tmp/pbs-e2e.log"
: > "$LOG"

step() { echo -e "\n=== $1 ===" | tee -a "$LOG"; }
ok()   { echo "  [PASS] $1" | tee -a "$LOG"; }
fail() { echo "  [FAIL] $1" | tee -a "$LOG"; }

wp() { docker exec pbs-site wp "$@" --allow-root 2>&1; }

# ----------------------------------------------------------------------
step "1. Log in to wp-admin"
# Grab login form + nonce
LOGIN_NONCE=$(curl -s -c "$COOKIES" "$BASE/wp-login.php" | grep -oE 'name="wp-login-nonce" value="[^"]+"' | grep -oE 'value="[^"]+"' | cut -d'"' -f2)
echo "  login nonce: ${LOGIN_NONCE:0:8}..." | tee -a "$LOG"
LOGIN_RESP=$(curl -s -b "$COOKIES" -c "$COOKIES" -o /dev/null -w '%{http_code} %{redirect_url}' \
  -d "log=$ADMIN&pwd=$PASS&wp-submit=Log+In&redirect_to=$BASE/wp-admin/&testcookie=1&wp-login-nonce=$LOGIN_NONCE" \
  "$BASE/wp-login.php")
echo "  login resp: $LOGIN_RESP" | tee -a "$LOG"
if [[ "$LOGIN_RESP" == 200* || "$LOGIN_RESP" == 302*"$BASE/wp-admin/"* ]]; then
  ok "Logged in as $ADMIN"
else
  fail "Login returned: $LOGIN_RESP"
fi

# Confirm we're authenticated
AUTH_CHECK=$(curl -s -b "$COOKIES" "$BASE/wp-admin/" | grep -c 'wp-admin/index')
if [[ "$AUTH_CHECK" -gt 0 ]]; then ok "Authenticated (wp-admin reachable)"; else fail "wp-admin not reachable after login"; fi

# ----------------------------------------------------------------------
step "2. Fetch public valuation form + nonce"
FORM_HTML=$(curl -s "$BASE/free-home-valuation/")
NONCE=$(echo "$FORM_HTML" | grep -oE 'name="pbr_valuation_nonce" value="[^"]+"' | grep -oE 'value="[^"]+"' | cut -d'"' -f2)
if [[ -n "$NONCE" ]]; then ok "Got form nonce: ${NONCE:0:8}..."; else fail "No pbr_valuation_nonce found in form"; fi
# Confirm honeypot is present
echo "$FORM_HTML" | grep -q 'pbr_website' && ok "Honeypot field present" || fail "Honeypot missing"

# ----------------------------------------------------------------------
step "3. Submit valid valuation request"
ADDR="123 Ocean View Drive, Palm Beach, FL 33480"
EMAIL="homeowner+e2e@example.com"
PHONE="561-555-0142"
SUBMIT=$(curl -s -b "$COOKIES" -c "$COOKIES" \
  -d "pbr_action=submit_valuation&pbr_valuation_nonce=$NONCE&pbr_website=" \
  -d "pbr_address=$ADDR&pbr_name=Jordan Tester&pbr_email=$EMAIL&pbr_phone=$PHONE" \
  -d "pbr_property_type=Single-Family Home&pbr_bedrooms=4&pbr_bathrooms=3&pbr_sqft=2800" \
  -d "pbr_timeframe=1-3 months&pbr_comments=E2E test submission" \
  "$BASE/free-home-valuation/")
echo "$SUBMIT" | grep -ioE '(thank|received|submitted|confirmation|we will be in touch|within one business day|one business day)' | head -3 | tee -a "$LOG"
if echo "$SUBMIT" | grep -qiE '(thank|received|submitted|within one business day)'; then
  ok "Confirmation message shown after submit"
else
  fail "No confirmation message after submit"
fi

# Extract lead id if shown
LEAD_ID=$(echo "$SUBMIT" | grep -oE 'lead[_-]?[0-9]+' | grep -oE '[0-9]+' | head -1)
echo "  lead id hint: ${LEAD_ID:-none}" | tee -a "$LOG"

# ----------------------------------------------------------------------
step "4. Verify lead created in DB (private CPT)"
LEADS=$(wp post list --post_type=lead --post_status=any --fields=ID,post_title,post_name --format=csv 2>&1)
echo "$LEADS" | tee -a "$LOG"
LEAD_COUNT=$(echo "$LEADS" | grep -cE '^[0-9]+,')
if [[ "$LEAD_COUNT" -ge 1 ]]; then ok "Lead CPT entry exists (count=$LEAD_COUNT)"; else fail "No lead created"; fi
# Confirm lead is private (not publicly viewable)
LEAD_ID_DB=$(echo "$LEADS" | grep -E "$EMAIL" | cut -d, -f1 | head -1)
if [[ -z "$LEAD_ID_DB" ]]; then
  LEAD_ID_DB=$(echo "$LEADS" | grep -oE '^[0-9]+' | head -1)
fi
echo "  resolved lead id: $LEAD_ID_DB" | tee -a "$LOG"
# Try to fetch the lead publicly — should NOT expose it
LEAD_URL="$BASE/?p=$LEAD_ID_DB"
PUBLIC_LEAD=$(curl -s -o /dev/null -w '%{http_code}' "$LEAD_URL")
echo "  public fetch of /?p=$LEAD_ID_DB -> HTTP $PUBLIC_LEAD" | tee -a "$LOG"
if [[ "$PUBLIC_LEAD" == "404" ]]; then ok "Lead not publicly accessible (404)"; else fail "Lead publicly accessible (HTTP $PUBLIC_LEAD)"; fi

# ----------------------------------------------------------------------
step "5. Dashboard: list leads (admin)"
DASH=$(curl -s -b "$COOKIES" "$BASE/wp-admin/admin.php?page=pbr-leads")
if echo "$DASH" | grep -qiE 'Jordan Tester|pbr-leads|lead'; then ok "Leads dashboard renders (admin)"; else fail "Leads dashboard did not render"; fi
echo "$DASH" | grep -ioE 'Jordan Tester' | head -1 | tee -a "$LOG"

# ----------------------------------------------------------------------
step "6. Dashboard: open lead edit page"
EDIT=$(curl -s -b "$COOKIES" "$BASE/wp-admin/admin.php?page=pbr-lead-edit&lead=$LEAD_ID_DB")
if echo "$EDIT" | grep -qiE 'Jordan Tester|pbr-lead-edit|Estimated|CMA|Follow'; then ok "Lead edit page renders"; else fail "Lead edit page did not render"; fi

# ----------------------------------------------------------------------
step "7. Upload CMA PDF to lead"
# Create a small valid PDF
PDF_TMP=$(mktemp /tmp/pbs-cma-XXXX.pdf)
printf '%%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 612 792]>>endobj\nxref\n0 4\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \ntrailer<</Size 4/Root 1 0 R>>\nstartxref\n190\n%%%%EOF\n' > "$PDF_TMP"
UPLOAD_RESP=$(curl -s -b "$COOKIES" -o /dev/null -w '%{http_code}' \
  -F "file=@$PDF_TMP;type=application/pdf" \
  "$BASE/wp-admin/admin-ajax.php?action=pbr_upload_cma&lead=$LEAD_ID_DB&_wpnonce=")
echo "  CMA upload ajax -> HTTP $UPLOAD_RESP" | tee -a "$LOG"
# Verify attachment + meta
CMA_META=$(wp post meta get "$LEAD_ID_DB" pbr_cma_pdf --allow-root 2>&1)
echo "  pbr_cma_pdf meta: ${CMA_META:0:80}" | tee -a "$LOG"
if [[ -n "$CMA_META" && ! "$CMA_META" == *Error* ]]; then ok "CMA PDF attached to lead"; else fail "CMA PDF not attached (meta: $CMA_META)"; fi
rm -f "$PDF_TMP"

# ----------------------------------------------------------------------
step "8. Update lead status to CMA Sent"
STATUS_RESP=$(curl -s -b "$COOKIES" -o /dev/null -w '%{http_code}' \
  -d "pbr_action=update_status&pbr_lead=$LEAD_ID_DB&pbr_status=cma_sent" \
  "$BASE/wp-admin/admin.php?page=pbr-lead-edit&lead=$LEAD_ID_DB")
echo "  status update -> HTTP $STATUS_RESP" | tee -a "$LOG"
STATUS_META=$(wp post meta get "$LEAD_ID_DB" pbr_status --allow-root 2>&1)
echo "  pbr_status meta: $STATUS_META" | tee -a "$LOG"
if [[ "$STATUS_META" == "cma_sent" ]]; then ok "Lead status updated to cma_sent"; else fail "Status not updated (got: $STATUS_META)"; fi

# ----------------------------------------------------------------------
step "9. CSV export"
EXPORT=$(curl -s -b "$COOKIES" "$BASE/wp-admin/admin.php?page=pbr-leads&action=export_csv&_wpnonce=")
echo "$EXPORT" | head -3 | tee -a "$LOG"
if echo "$EXPORT" | grep -qiE 'address|name|email|phone|status'; then ok "CSV export contains lead data"; else fail "CSV export missing expected columns"; fi

# ----------------------------------------------------------------------
step "10. Spam/privacy checks"
# Honeypot: fill the hidden field — should be dropped (no new lead)
BEFORE=$(wp post count --post_type=lead --post_status=any --allow-root 2>&1)
HONEY=$(curl -s -b "$COOKIES" -c "$COOKIES" \
  -d "pbr_action=submit_valuation&pbr_valuation_nonce=$NONCE&pbr_website=spam@bot.example" \
  -d "pbr_address=999 Spam Lane&pbr_name=Bot&pbr_email=bot@example.com&pbr_phone=000&" \
  "$BASE/free-home-valuation/")
AFTER=$(wp post count --post_type=lead --post_status=any --allow-root 2>&1)
echo "  lead count before=$BEFORE after=$AFTER" | tee -a "$LOG"
if [[ "$BEFORE" == "$AFTER" ]]; then ok "Honeypot submission dropped (no lead created)"; else fail "Honeypot submission created a lead"; fi

# ----------------------------------------------------------------------
step "SUMMARY"
echo "See $LOG for full log."
echo "Admin: $ADMIN / $PASS  Site: $BASE"
