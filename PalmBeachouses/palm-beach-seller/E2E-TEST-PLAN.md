# E2E Test Plan — Palm Beach Realty (pbr)

Run against the fresh Docker environment (`pb-site`, `http://localhost:9080`, WP admin `admin` / `pbr-9080-testpass`).
All steps use `curl` from the host shell. Cookie jar: `pb-cookies.txt`.

## 0. Prerequisites
- [ ] `docker compose up -d` in `palm-beach-seller/` — site returns 200 at `http://localhost:9080/`
- [ ] Theme activated: `docker exec pb-site wp theme is-active palm-beach-realty`
- [ ] Site seeded: `docker exec pb-site php site-seed.php` (pages, options, permalinks)
- [ ] A tiny PDF exists for the CMA upload test (any 1-page PDF)

## 1. Front pages render (no 500s)
| URL | Expect |
|---|---|
| `/` | 200, contains `Discover What Your Home Is Worth` |
| `/free-home-valuation/` | 200, contains `Request My Free Home Valuation` (form) |
| `/selling-your-home/` | 200, 6-step process copy |
| `/market-insights/` | 200, Market Insights copy |
| `/neighborhoods/` | 200, Neighborhood copy |
| `/about/` | 200, agent name |
| `/contact/` | 200, contact form fields |
| `/privacy-policy/` | 200, privacy copy |
| `/nonexistent-page/` | 404 |

## 2. Valuation form E2E
1. `GET /free-home-valuation/` → save cookie + extract `pbr_valuation_nonce` from the form.
2. `POST` with valid data (unique email per run, e.g. `e2e-<ts>@example.com`):
   - `pbr_action=submit_valuation`, nonce, `pbr_address`, `pbr_name`, `pbr_email`, `pbr_phone`,
     `pbr_property_type=Single-Family Home`, `pbr_timeframe=Within 3 months`,
     `pbr_bedrooms=4`, `pbr_bathrooms=2.5`, `pbr_sqft=2400`, `pbr_comments=E2E test`.
   - Expect: 302 → `/free-home-valuation/?pbr_done=1&lead=<ID>` with `lead` numeric.
3. `GET` the redirect URL (follow) → page contains `your request is in!` confirmation panel.
4. Verify lead in DB: `docker exec pb-site wp post list --post_type=lead --fields=ID,title` → new lead titled `Valuation: <address> — <name>`.
5. Verify meta: `wp post meta get <id> pbr_email` matches submitted email; `pbr_status` = `new`.
6. **Validation test:** POST with an invalid email → 302 to `?pbr_errors=1`; no new lead created.
7. **Honeypot test:** POST valid data with `pbr_website=spam` → 302 to `?pbr_done=1&lead=0`; no new lead.
8. **Rate-limit test:** immediate re-submit with the same email → 302 to `?pbr_done=1&lead=0`; no new lead.
9. **Emails:** Docker test container — `wp_mail` returns true when valid (check via `wp eval` or
   confirm no PHP errors in `docker logs pb-site` after the POST). For a live SMTP test, configure a
   real notification email in Settings → Palm Beach Realty and confirm both emails arrive
   (homeowner confirmation + agent notification with dashboard link).

## 3. Lead dashboard E2E (admin session)
1. `POST /wp-login.php` (log, pwd, redirect_to) → save admin cookies.
2. `GET /wp-admin/admin.php?page=pbr-leads` → 200, contains the test lead's address; page contains
   filter controls and an Export CSV button.
3. `GET /wp-admin/admin.php?page=pbr-leads&s=<address fragment>` → list filtered to the test lead.
4. `GET /wp-admin/admin.php?page=pbr-leads&status=new` → shows only `New` leads.
5. `GET /wp-admin/admin.php?page=pbr-leads&export=1` → CSV download; header row includes
   `Name,Email,Phone,Address,Property Type,Bedrooms,Bathrooms,Sq Ft,Timeframe,Status,Submitted`;
   row contains the test lead.
6. `GET /wp-admin/admin.php?page=pbr-lead-edit&lead=<ID>` → 200, lead detail with notes, estimated
   value, CMA upload, follow-ups, appointment, status form.
7. Update lead (POST with nonce from the edit page):
   - status → `reviewing`, notes → "E2E note", estimated value → "650,000–700,000"
   - Verify via `wp post meta get <id> pbr_status` etc.
8. **CMA PDF upload:** POST multipart `pbr_cma_file` (the test PDF) to the lead-edit form with nonce
   → response contains success; `wp post meta get <id> pbr_cma_pdf` returns a URL;
   `curl -I` that URL → 200 (file served from uploads).
9. Record CMA sent date → `wp post meta get <id> pbr_cma_sent_date` non-empty; status → `cma_sent`.
10. Add follow-up → follow-up log in DB (`pbr_followups` meta) contains the entry.
11. Add appointment → `pbr_appointment_date` / `pbr_appointment_notes` set.
12. Walk status through `follow_up` → `appointment` → `listing_signed` → `closed`; verify each.
13. **Access control:** with NO admin cookies, `GET /wp-admin/admin.php?page=pbr-leads` → 302 to
    wp-login.php (dashboard never public).

## 4. CPT + SEO checks
- `wp post create` a `market_report` and a `neighborhood` (or via admin) → archive pages
  `/market-insights/` and `/neighborhoods/` list them; single URLs render 200.
- `GET /` and section pages: `<title>` and meta description present (theme `pbr_head_meta()`).
- Local SEO copy present on `/free-home-valuation/` (Palm Beach County phrasing).

## 5. Regression / security
- Theme files pass `php -l` (run in container: `docker exec pb-site find /var/www/html/wp-content/themes/palm-beach-realty -name '*.php' -exec php -l {} \;`).
- No PHP notices/warnings in `docker logs pb-site` after the above traffic.
- Lead CPT not publicly listable: `GET /?post_type=lead` → no lead titles exposed.
- `.env` values never printed in output; no secrets in theme source (`grep -ri "password\|api_key" theme/` → only form-field names).

## Pass criteria
All of sections 1–5 pass. Record results in `E2E-RESULTS.md` with timestamps and lead IDs.
