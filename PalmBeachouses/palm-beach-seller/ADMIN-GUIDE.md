# Administrator Guide — Palm Beach Realty

This guide is written in plain language for a non-developer. It covers how to set up the site, how to manage seller leads, how to prepare and send a CMA, and how to keep the site safe.

---

## 1. First-Time Setup (do this once)

### 1.1 Install the theme
1. In WordPress, go to **Appearance → Themes**.
2. Click **Add New Theme → Upload Theme**.
3. Choose `palm-beach-realty.zip` and click **Install Now**, then **Activate**.

> If you get a "file does not exist" or zip error, delete any old `palm-beach-realty` folder in `wp-content/themes/` first, then re-upload.

### 1.2 Create the pages
The pages (Home, Free Home Valuation, Selling Your Home, Market Insights, Neighborhoods, About Me, Contact, Privacy Policy) are created automatically when the site is seeded. If you're starting from a blank WordPress install, create them manually:

1. Go to **Pages → Add New**.
2. For each page, enter the title, then in the **Page Attributes** panel (right side) choose the matching **Template**:
   - **Free Home Valuation** → *Free Home Valuation*
   - **Selling Your Home** → *Selling Your Home*
   - **Market Insights** → *Market Insights*
   - **Neighborhoods** → *Neighborhoods*
   - **About Me** → *About Me*
   - **Contact** → *Contact*
   - **Privacy Policy** → *Privacy Policy*
3. Set **Home** as the front page: **Settings → Reading → Your homepage displays → A static page**, and pick **Home**.

### 1.3 Set the agent details
Go to **Settings → Palm Beach Realty** and fill in:
- **Agent name** and **title**
- **Phone number** (shown in the header and About page)
- **Email**
- **License number** (shown in the footer)
- **Bio** (About page)
- **Notification email** — where the agent gets lead notifications
- **Consent / privacy text** — the notice shown under the valuation form

Click **Save Changes**.

### 1.4 Check permalinks
Go to **Settings → Permalinks** and choose **Post name** (or any structure with `%postname%`). Click **Save** to flush permalinks. This makes the page and article URLs clean.

### 1.5 Reliable email (recommended)
WordPress's built-in email can be unreliable on a live host. For dependable delivery of confirmation and notification emails:
1. Install a free SMTP plugin (for example **WP Mail SMTP**).
2. Connect it to your email provider (Gmail, Outlook, your host's mail, etc.).
3. Send a test email and confirm it arrives.

The theme sends two emails per valuation request:
- A **confirmation** to the homeowner.
- A **notification** to the agent (the notification email set above).

---

## 2. Managing Seller Leads (the core workflow)

Leads appear under **Tools → Leads**. This area is **private** — only administrators can see it, and it never appears to visitors.

### 2.1 The lead list
- **Tools → Leads** shows every valuation request.
- **Search** by name, email, phone, or address.
- **Filter by status** (New, Reviewing, CMA in Progress, CMA Sent, Follow-Up, Appointment Scheduled, Listing Signed, Closed).
- **Export to CSV** — click **Export CSV** to download the lead data securely. Only administrators can do this.

### 2.2 Working a single lead
Click a lead to open its detail page. From here you can:

1. **Read the request** — contact info and property details (address, beds/baths, square footage, selling timeframe, comments).
2. **Add private notes** — anything you want to remember. These are never shown to the homeowner.
3. **Enter a preliminary estimate** — a value or price range while you research.
4. **Upload the CMA PDF** — click the CMA upload area and choose the finished PDF from your media library (or upload a new one). This attaches the report to the lead.
5. **Record the send date** — note the date you personally sent the valuation to the homeowner.
6. **Log follow-ups** — record each call, email, or meeting with the date and a note.
7. **Track appointments** — set appointment dates for in-person meetings.
8. **Change status** — move the lead through the 8 stages as the relationship progresses.

### 2.3 The 8 lead statuses
| Status | Meaning |
|---|---|
| **New** | A fresh request, not yet reviewed |
| **Reviewing** | You're looking into the property |
| **CMA in Progress** | You're preparing the CMA |
| **CMA Sent** | You've sent the valuation to the homeowner |
| **Follow-Up** | You're following up after sending |
| **Appointment Scheduled** | An in-person meeting is set |
| **Listing Signed** | The homeowner signed a listing agreement |
| **Closed** | The process is complete |

### 2.4 The manual CMA process (important)
The site **never** auto-generates or auto-sends a valuation. The workflow is:
1. Homeowner submits the form → you get a notification email.
2. You review the request under **Tools → Leads**.
3. You research comparable homes (for example, in Flexmls) and prepare the CMA yourself.
4. You save the CMA as a PDF and **upload it** to the lead.
5. You **personally send** the valuation to the homeowner (email, call, etc.).
6. You record the send date and log your follow-ups.

---

## 3. Content Types for SEO

Two extra content types support the local SEO pages:

- **Market Report** — create entries under **Market Reports** for Palm Beach County market insights. Each can have a source and a report date. These feed the **Market Insights** page.
- **Neighborhood** — create entries under **Neighborhoods** for each area you serve. Each can have a featured image. These feed the **Neighborhoods** page and get their own SEO-friendly URLs.

Add a featured image to each for better search results and a richer layout.

---

## 4. Security & Privacy

- **Lead data is private.** The `lead` content type is not publicly listed and never renders on the front end.
- **The dashboard is admin-only.** Only users with the **Administrator** role (the `manage_options` capability) can see **Tools → Leads**.
- **CMA PDFs stay private.** They're attached to leads and not exposed publicly.
- **Valuations are never displayed publicly.** No estimate is shown on any public page.
- **Forms are protected** with server-side validation, a honeypot field, and per-IP rate limiting to block spam.
- **All form and admin actions are nonce-protected** to prevent tampering.

**Do not** give administrator access to anyone who shouldn't see lead data. Use a separate, limited role (for example, Editor) for people who only need to write content.

---

## 5. Backups

- The site is a standard WordPress install, so any standard backup method works:
  - **Database** (posts, leads, options) — back up regularly.
  - **Files** (theme, uploads including CMA PDFs) — back up regularly.
- The CMA PDFs live in the standard **uploads** folder (`wp-content/uploads/`), so they're included in any file backup.
- On a live host, most hosting providers offer automatic daily backups. Confirm yours is enabled.

---

## 6. Updating the Theme

1. Make your changes in the theme files.
2. Re-package `palm-beach-realty.zip` (the zip's root must be the `palm-beach-realty/` folder).
3. On the live site, **delete the old `wp-content/themes/palm-beach-realty` folder** first (via the host's File Manager), then upload and activate the new zip.
4. Clear any caching plugin and server cache.

> Deleting the old folder first prevents stale PHP files from lingering after an update.

---

## 7. Troubleshooting

| Problem | Fix |
|---|---|
| Theme won't upload | Delete the old `wp-content/themes/palm-beach-realty` folder first, then re-upload the fresh zip. |
| Pages show the generic layout | Make sure each page has the correct **Template** assigned in Page Attributes. |
| No emails arriving | Install/configure an SMTP plugin and send a test. |
| Broken active theme (blank site) | Rename the theme folder, activate a default theme (e.g., Twenty Twenty-Five), re-upload the fresh zip, activate it, then **Settings → Permalinks → Save** to flush permalinks. |
| Valuation form not creating leads | Confirm the **Free Home Valuation** page uses the *Free Home Valuation* template and the agent details are saved. |
