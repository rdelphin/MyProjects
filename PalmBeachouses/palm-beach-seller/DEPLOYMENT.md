# Deployment Guide — Palm Beach Realty

How to deploy the Palm Beach Realty theme on a live WordPress site (Hostinger or any standard WordPress host).

## What's in the package

- `palm-beach-realty/` — the theme folder (upload as a zip)
- `ADMIN-GUIDE.md` — plain-language admin instructions
- `README.md` — overview and requirements

## Requirements

- WordPress 6.x
- PHP 7.4+
- No required plugins. The theme is self-contained:
  - CPTs (lead, market_report, neighborhood) are registered by the theme
  - The valuation form, lead dashboard, and SEO are all built in
  - An SMTP plugin is **recommended** (not required) for reliable email

## Deploy to a live host (e.g. Hostinger)

1. **Back up** the site first (database + files).
2. In the host's **File Manager**, go to `wp-content/themes/`.
3. **Delete** any existing `palm-beach-realty` folder (stale PHP files cause bugs after updates).
4. Upload `palm-beach-realty.zip` via **Appearance → Themes → Add New Theme → Upload Theme**.
5. **Activate** the theme.
6. Follow **ADMIN-GUIDE.md** §1 to set up pages, agent details, and permalinks.
7. **Clear** any caching plugin and the server cache.
8. Test the valuation form end-to-end.

## Deploy locally (Docker)

A `docker-compose.yml` is provided for a fresh local WordPress instance on its own port (does not conflict with other local sites).

```bash
cd C:/Users/Roger D/wordpress-local/palm-beach-seller
docker compose up -d
```

This starts:
- `pbs-site` — WordPress on **http://localhost:8090**
- `pbs-db` — MariaDB

The theme is auto-mounted into `wp-content/themes/palm-beach-realty`.

After it's up:
1. Go to **http://localhost:8090** and run the WordPress installer.
2. Log in to the admin.
3. Activate **Palm Beach Realty**.
4. Follow **ADMIN-GUIDE.md** §1.

## Updating

1. Edit theme files locally.
2. Re-zip as `palm-beach-realty.zip` (zip root = `palm-beach-realty/`).
3. On the live host: delete the old theme folder first, then upload + activate the new zip.
4. Clear caches.

## Notes

- No paid subscriptions, API keys, MLS/IDX/Spark integrations, or automatic valuation are required.
- The CMA workflow is fully manual: agent researches, prepares a PDF, uploads it to the lead, and sends it personally.
- Lead data and CMA PDFs are private and admin-only.
