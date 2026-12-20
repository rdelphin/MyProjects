# Palm Beach Realty — WordPress Theme

A fresh, professional, mobile-friendly WordPress website built for a Palm Beach County, Florida real-estate agent whose primary goal is **generating seller leads through a free, personalized home valuation**.

This is a **self-contained theme** — it requires no paid subscriptions, no API credentials, no MLS/IDX/Spark integrations, no scraping, and no automatic valuation system. Everything runs on standard free WordPress features. The CMA (Comparative Market Analysis) process is **manual**: the agent researches, prepares the CMA, uploads the finished PDF, and personally sends the valuation.

---

## What's Included

### Front-end (what homeowners see)
- **Home** — seller-valuation landing page with the headline *"Discover What Your Home Is Worth"* and the primary CTA *"Request My Free Home Valuation."*
- **Free Home Valuation** — the full valuation form (address, name, email, phone, property type, beds/baths, square footage, selling timeframe, comments).
- **Selling Your Home** — a 6-step explanation of how the manual CMA process works.
- **Market Insights** — Palm Beach County real estate market insights (backed by a `Market Report` content type).
- **Neighborhoods** — neighborhood information (backed by a `Neighborhood` content type).
- **About Me** — agent bio, license, and contact details.
- **Contact** — contact form with validation and spam protection.
- **Privacy Policy** — consent and privacy notice for homeowner data.
- Blog/article template and a 404 page.

### Private lead dashboard (admin only)
- **Tools → Leads** — a private dashboard that never appears to the public.
- View and search all homeowner valuation requests.
- Review contact information and property details.
- Add private notes.
- Enter a preliminary estimated value or price range.
- Upload and attach the completed **CMA report as a PDF** (via the WordPress media picker).
- Record the date a valuation was sent.
- Track follow-ups and appointments.
- Change lead status through 8 stages (New → Reviewing → CMA in Progress → CMA Sent → Follow-Up → Appointment Scheduled → Listing Signed → Closed).
- **Export leads to CSV** securely (admin only).

### Email notifications
- On a successful valuation request, the **homeowner** gets an automatic confirmation email.
- The **agent** gets a notification email with the full request details.
- No CMA is ever sent automatically — the agent reviews and sends it personally.

### Security & reliability
- Server-side form validation on every field.
- Honeypot field + per-IP rate limiting to block spam bots.
- Nonce protection on all form submissions and admin actions.
- Lead data is stored in a **private** content type — never publicly listed, never rendered on the front end.
- CMA PDFs and homeowner details are kept private; the dashboard requires the `manage_options` capability (administrator).
- All homeowner information and CMA reports are kept private; valuations are **never displayed publicly**.

### Local SEO
- Built-in head meta, Open Graph, and structured data (no third-party SEO plugin required, though one can be added).
- Targeted copy for *"What is my home worth in Palm Beach County?"* and *"Home valuation in Palm Beach County, Florida."*
- Breadcrumbs, semantic headings, and a clean URL structure.

---

## File Structure

```
palm-beach-seller/
├── palm-beach-realty/            # the theme (this is what you upload)
│   ├── style.css                 # theme header + design system
│   ├── functions.php             # theme bootstrap, module loading, setup
│   ├── header.php                # site header (logo, nav, phone CTA)
│   ├── footer.php                # site footer (brand, links, license)
│   ├── front-page.php            # Home / seller-valuation landing page
│   ├── index.php                 # blog / generic archive
│   ├── page.php                  # generic page (fallback)
│   ├── page-valuation.php        # Free Home Valuation page (form)
│   ├── page-selling.php          # Selling Your Home page
│   ├── page-market.php           # Market Insights page
│   ├── page-neighborhoods.php    # Neighborhoods page
│   ├── page-about.php            # About Me page
│   ├── page-contact.php          # Contact page (contact form)
│   ├── page-privacy.php          # Privacy Policy page
│   ├── single.php                # single post / article
│   ├── single-market_report.php  # Market Report single view
│   ├── single-neighborhood.php   # Neighborhood single view
│   ├── archive-market_report.php # Market Report archive
│   ├── archive-neighborhood.php  # Neighborhood archive
│   ├── 404.php                   # not found page
│   ├── inc/
│   │   ├── cpts.php              # lead, market_report, neighborhood content types
│   │   ├── options.php           # Settings → Palm Beach Realty options page
│   │   ├── valuation-form.php    # valuation form, validation, honeypot, emails
│   │   ├── leads.php             # private lead dashboard (Tools → Leads)
│   │   ├── contact-form.php      # contact form + validation
│   │   ├── seo.php               # head meta, Open Graph, structured data
│   │   └── template-tags.php     # shared helpers (breadcrumbs, excerpts, agents)
│   └── assets/
│       ├── css/main.css          # component styles (forms, cards, dashboard)
│       └── js/main.js            # mobile nav, form UX, media picker wiring
├── palm-beach-realty.zip         # uploadable theme package
├── docker-compose.yml            # local test environment
├── site-seed.php                 # seeds pages, options, and permalinks
├── README.md                     # this file
├── ADMIN-GUIDE.md                # how to run the site and manage leads
├── DEPLOYMENT.md                 # how to put it on a live host
└── E2E-TEST-PLAN.md              # end-to-end test checklist
```

---

## Quick Start (local)

1. **Start the environment:**
   ```bash
   cd C:/Users/Roger D/wordpress-local/palm-beach-seller
   docker compose up -d
   ```
   The site is available at **http://localhost:8082/**.

2. **Install the theme** (if not already active) from **Appearance → Themes**, or upload `palm-beach-realty.zip`.

3. **Seed the pages** (creates all the section pages, sets options, and flushes permalinks):
   ```bash
   docker exec pbs-site php site-seed.php
   ```

4. **Configure the agent details** under **Settings → Palm Beach Realty** (name, phone, email, license, bio, notification email).

5. **Open the front page** — the hero and valuation form are live.

> See **ADMIN-GUIDE.md** for full day-to-day instructions and **DEPLOYMENT.md** for going live.

---

## Key Design Decisions

- **No automatic valuation.** The form only captures the request. The agent does the research and prepares the CMA by hand.
- **Private by default.** Leads and CMA PDFs are never exposed to the public; the dashboard is admin-only.
- **No paid dependencies.** Standard WordPress only — no premium plugins, no API keys, no third-party valuation services.
- **Manual CMA workflow preserved end to end:** request → agent notified → agent reviews Flexmls → agent prepares CMA → agent uploads PDF → agent sends valuation personally → follow-up tracked.

---

## Requirements

- WordPress 6.x
- PHP 8.1+ (the local test environment uses PHP 8.3)
- No required plugins. A standard SMTP plugin is recommended for reliable email delivery on a live host (see ADMIN-GUIDE.md).
