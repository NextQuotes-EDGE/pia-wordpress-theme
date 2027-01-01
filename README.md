# Property Investors Awards WordPress Theme

> **Web Developer Trial Task — Assessment Implementation.** This theme is a technical assessment submission recreating the Property Investors Awards homepage and gala ticket experience. It is **not** the official production website of Property Investors Awards and is not affiliated with or endorsed as a live commercial release.

## 1. Project Overview

**Property Investors Awards WordPress Theme** is a custom classic WordPress theme that wraps a client-rendered React / TypeScript / Three.js single-page application in standard WordPress templates, backed by native WordPress features:

- Customizer settings for ceremony dates, venue, contact details, and Stripe keys.
- Custom Post Types (CPTs) and WP Admin list views for **Nominations** and **Ticket Orders**.
- REST API endpoints under `pia/v1` for nominations, ticket reservations, payment confirmation, and Stripe webhooks.
- **Stripe card checkout** (PaymentElement + server-side PaymentIntent verification + signed webhook handling), **Pay by Invoice (BACS)** reservations, and a clearly separated **Demo checkout** when no Stripe keys are configured.

The repository ships with the **compiled Vite frontend bundle pre-built in `property-investors-awards/dist/`**, so the theme can be zipped, uploaded, and activated in WordPress **without running Node.js or a build step on the server**.

## 2. Assessment Purpose

This project was built for the **Property Investors Awards — Web Developer Trial Task**. It demonstrates:

- Translating a bespoke, animation-heavy awards website design into a working WordPress theme.
- Integrating a modern React + Vite frontend into WordPress templates and enqueues.
- Building server-authoritative business logic in PHP (custom post types, custom REST routes, server-side VAT calculation, payment verification, nonces, and transactional emails).
- Delivering a testable, self-contained installable WordPress theme package with honest documentation of what is finished and what still needs development.

## 3. Key Features

- **Immersive Homepage & 3D Scene**: React-rendered landing experience with a Three.js WebGL canvas (`AwardsCanvas`), scroll sections (`#hero`, `#about`, `#categories`, `#experience`, `#gallery`, `#sponsors`, `#nominate`), and info drawers for **Winners** (`#winners`), **Judges** (`#judges`), and **News** (`#news`).
- **Gallery Photo Viewer**: Full-screen lightbox over the official event photo grid with previous/next controls (buttons and Arrow keys), a visible **Close** button, click-outside-to-close on the dark backdrop and surrounding image area, and Escape to close. The lightbox is portaled to `document.body` at `z-[100]` so the fixed navbar cannot cover its controls; focus moves to Close on open and returns to the chosen thumbnail on close.
- **Editable Event Details via Customizer**: Appearance → Customize → **PIA Event Details** controls 13 date, venue, format, deadline, and contact fields exposed to React through `window.PIA_WP_DATA.eventConfig`.
- **Full Ticket Booking Flow**: Tickets page with ticket/table quantity selection (Standard, VIP, Premium Table), buyer details form with validation, and server-reserved orders.
- **Dedicated Checkout Popout Modal**: Payment and confirmation steps open in a modal (`CheckoutModal`) layered above the Tickets page, with an `inert` background, focus trap, Escape/backdrop/X close back to Details, and a sticky Pay / Confirm footer so payment buttons are reachable without page scrolling.
- **Three Payment Paths**:
  - **Stripe Card Payment** (when keys are configured): Stripe PaymentElement mounted from `https://js.stripe.com/v3/`, `confirmPayment` with `redirect: 'if_required'`, 3D Secure redirect recovery via `sessionStorage`, and server-side PaymentIntent verification.
  - **Pay by Invoice (BACS)**: Reserves allocation with `invoice_requested` status and sends summary/notification emails to buyer and events desk.
  - **Demo Card Checkout** (when Stripe keys are absent): Explicitly labelled demo flow recording `demo_paid` (never `paid`) with test card `4242 4242 4242 4242` and decline simulation for cards ending in `0002`.
- **Reload & Back/Forward Persistence**: View state is reflected in URL hash fragments (never sent to the server, so no WordPress 404s) plus a tab-scoped `sessionStorage` draft of ticket quantities and buyer contact details.
- **WP Admin Management**: Custom list columns and payment status badges for both CPTs, plus a read-only **Reservation & Payment Details** metabox on Ticket Orders showing totals, VAT, card brand/last4, payment reference, and line items.

## 4. Architecture Overview

```
Visitor Browser
   │
   ├─ GET / (or front page / any non-file URL via index.php fallback)
   │     ├─ header.php  → emits <!doctype html>, favicon, window.PIA_WP_DATA, wp_head()
   │     │                 wp_head() loads style.css + dist/assets/index-*.css (via Vite manifest)
   │     ├─ front-page.php / index.php → outputs a single <div id="root"></div>
   │     └─ footer.php  → wp_footer() outputs <script type="module" src=".../dist/assets/index-*.js">
   │
   ├─ React SPA boots inside #root (3D canvas, sections, drawers, Tickets page, checkout popout)
   │     ├─ Reads window.PIA_WP_DATA (themeUri, restUrl, nonce, eventConfig, paymentConfig)
   │     ├─ Resolves static images/logos via themeUri + /assets/...
   │     └─ In Stripe mode, injects https://js.stripe.com/v3/ to mount PaymentElement
   │
   └─ REST calls to /wp-json/pia/v1/* (functions.php callbacks)
         ├─ X-WP-Nonce verified (wp_rest nonce) on nominations, tickets, confirm-payment
         ├─ CPT writes (pia_nomination, pia_ticket_order) + post meta
         ├─ Server-side prices & 20% VAT calculation (never trusts client totals)
         ├─ Stripe API calls via wp_remote_request() to https://api.stripe.com (no Composer SDK)
         ├─ Stripe webhook authenticated by Stripe-Signature HMAC-SHA256 (5-min tolerance)
         └─ Transactional emails via wp_mail()
```

This is a **classic (non-block) PHP theme**: PHP renders the initial document shell and runtime configuration; React mounts on `#root` and takes over rendering the interface and handling navigation via client-side drawers and hash fragments.

## 5. Technology Stack

| Layer | Technologies |
|---|---|
| CMS / Backend | WordPress 6.4+ (classic PHP theme architecture, `theme.json` v3 settings), PHP 8.0+ |
| WordPress APIs | Customizer API (`theme_mod`), Custom Post Types + Post Meta (`register_post_type`, `get_posts`), Admin columns & Meta Boxes, REST API (`register_rest_route`), Nonces (`wp_verify_nonce`), HTTP API (`wp_remote_request`), Mail (`wp_mail`), Shortcode API (`add_shortcode`) |
| Frontend | React 19, TypeScript, Tailwind CSS v4, Framer Motion, Three.js (WebGL), Lucide icons |
| Build Tooling (upstream workspace) | Vite 8 (`@vitejs/plugin-react`, `@tailwindcss/vite`, `build.manifest = true`) |
| Payments | Stripe.js v3 loaded dynamically from `https://js.stripe.com/v3/` (typed via local TypeScript interfaces, no `@stripe/stripe-js` package), PaymentElement (`elements.create('payment', { layout: 'tabs' })`), Stripe REST API via form-encoded HTTP requests |

## 6. WordPress Integration

- **Theme setup** (`after_setup_theme`): `title-tag`, `post-thumbnails`, `html5` form markup support, `custom-logo`, and a registered menu location `primary` (note: the on-page header is rendered by React, not `wp_nav_menu()` — see [Known Limitations](#17-known-limitations-and-unfinished-features)).
- **Asset loading** (`wp_enqueue_scripts` → `pia_enqueue_assets()`):
  - Enqueues `style.css`.
  - Reads `dist/.vite/manifest.json` for the `index.html` entry to enqueue the hashed CSS and JS bundle (with a `glob()` fallback over `dist/assets/*.css` and `dist/assets/*.js` if the manifest is missing).
  - Converts the `pia-awards-app` script tag to `type="module"` via the `script_loader_tag` filter.
- **Runtime bootstrap** (`header.php`): prints `window.PIA_WP_DATA = {...}` before the module bundle executes:
  - `isWordPress` (`true`), `themeUri`, `restUrl` (`rest_url()`), `nonce` (`wp_create_nonce('wp_rest')`), `eventConfig` (`pia_get_event_config()`), and `paymentConfig` (`mode` + `stripePublishableKey` only — never secret keys).
- **Templates**: `front-page.php` (site front page) and `index.php` (fallback for all other queries, since no `page.php`/`single.php` exist) both include `header.php`, output `<div id="root"></div>`, and include `footer.php`.
- **Custom Post Types** (registered on `init`):
  - `pia_nomination` — `public: false`, `show_ui: true`, `capability_type: post`, menu icon `dashicons-awards`. Admin columns: Applicant, Reference, Category, Company, Email, Date.
  - `pia_ticket_order` — `public: false`, `show_ui: true`, `capability_type: post`, menu icon `dashicons-tickets-alt`. Admin columns: Order Reference, Buyer, Company, Guests, Total (inc. VAT), Payment badge (`Paid`, `Paid (Test)`, `Demo Paid`, `Invoice Requested`, `Awaiting Payment`, `Payment Failed`, plus `brand ···· last4`), Date. Also includes the read-only **Reservation & Payment Details** metabox.
- **Theme JSON**: `theme.json` (schema v3) defines color presets (Obsidian `#111013`, Deep Burgundy `#64152F`, Champagne Gold `#C5A15A`, Light Gold `#E2C88B`, Warm Ivory `#F7F4EF`, Muted Slate `#B8B2B5`), serif/sans font stacks, and layout widths (`1240px` / `1440px`).
- **Direct access protection**: Every PHP template and `functions.php` begins with `defined( 'ABSPATH' ) || exit;`.

## 7. React / Vite Integration

- **Pre-built bundle**: `dist/` contains the production Vite output (`index-Qwl_4sBq.js`, `index-CldN4NPO.css`, `.vite/manifest.json`, and copied static assets). PHP never runs Node or Vite at request time.
- **Bridge layer**: The frontend's bridge module checks `window.PIA_WP_DATA?.isWordPress`. Inside WordPress it calls the PHP REST endpoints with JSON bodies, `credentials: 'same-origin'`, and the `X-WP-Nonce` header using `PIA_WP_DATA.nonce`. Outside WordPress (e.g., standalone Vite preview) it runs in an in-browser standalone/demo mode.
- **Nonce recovery for cached pages**: If `PIA_WP_DATA.nonce` is missing or stale (page cache, CDN cache, back/forward cache, or changed login state), `postJsonWithNonceRetry()` fetches a fresh nonce from `GET /wp-json/pia/v1/form-context`, updates `window.PIA_WP_DATA`, and retries the POST **once** on `401`/`403` nonce/origin errors (`pia_invalid_nonce`, `rest_cookie_invalid_nonce`, `rest_forbidden`, `pia_invalid_origin`). This covers nominations, ticket reservations, and payment confirmation without weakening server-side nonce verification.
- **Image & logo resolution**: Static URLs such as `/assets/pia/real_1_1.jpg` are resolved against `window.PIA_WP_DATA.themeUri` (falling back to the directory of the loaded `/dist/assets/` script). Because `scripts/build-wp.mjs` copies `public/assets` into `property-investors-awards/assets/`, all images resolve under `/wp-content/themes/property-investors-awards/assets/...` regardless of page permalink depth.
- **Hash-based view state** (so reloads do not reset to Home and never 404 on WordPress):
  - Drawers: `#tickets`, `#winners`, `#judges`, `#news`.
  - Home sections: `#hero`, `#about`, `#categories`, `#experience`, `#gallery`, `#sponsors`, `#nominate`.
  - Opening a drawer uses `history.pushState` (browser Back closes it, Forward reopens it); closing via X/Escape uses `history.replaceState` to strip only the drawer hash; section links use `replaceState` + smooth scroll.
  - Query strings such as `?p=123` are preserved because only the URL hash is changed.
  - Stripe 3D Secure return URLs are built from `location.origin + location.pathname`; on return with `redirect_status`, the app gives 3DS recovery precedence over hashes and rewrites `#tickets` into the URL once recovery is detected.
- **Browser storage (`sessionStorage`, per tab only — no cookies or `localStorage`)**:
  - `pia_tickets_draft_v1` — selected `quantities` and buyer contact strings (`fullName`, `email`, `phone`, `company`, `notes`) while on the Details step. 24-hour expiry; cleared on confirmed payment/invoice, on **New Booking**, or when emptied. Reloading with the checkout popout open returns the user to the Tickets Details step with the draft restored.
  - `pia_checkout_recovery_v1` — short-lived Stripe 3D Secure recovery snapshot (`bookingRef`, `checkoutToken`, `paymentIntentId`, method, etc.) used only when Stripe redirects the browser away and back. Removed once recovery completes or is no longer applicable.
  - **Card numbers and CVCs are never written to `sessionStorage` or `localStorage`**, and are never sent to WordPress (demo mode sends only card brand and last 4 digits).

## 8. Nomination Submission Workflow

1. Visitor completes the Nomination form on the React page (applicant first/last name, email, phone, company, category, supporting statement, consent checkbox).
2. Frontend `POST`s JSON to `/wp-json/pia/v1/nominations` with header `X-WP-Nonce: <wp_rest nonce>`.
3. `pia_verify_public_rest_nonce()` enforces three checks before the handler runs: same-origin `Origin`/`Referer` signal when present (`403 pia_invalid_origin`), a per-IP transient rate limit of 20 writes per 10 minutes (`429 pia_rate_limited`), and `wp_verify_nonce( $nonce, 'wp_rest' )` reading `X-WP-Nonce` or `_wpnonce` (`403 pia_invalid_nonce`). On a nonce/origin rejection, the React client refreshes context via `GET /wp-json/pia/v1/form-context` and retries once.
4. `pia_handle_nomination_submission()` sanitizes fields (`sanitize_text_field`, `sanitize_email`, `sanitize_textarea_field`) and validates:
   - `firstName`, `lastName`, `company`, `category` non-empty; `email` passes `is_email()`; `details` length ≥ 40 characters; `consent` truthy.
   - Invalid payloads receive HTTP `400` with a user-facing message.
5. Generates a reference ID `PIA-YYYY-NNNNNN` and creates a `pia_nomination` post (`post_status: publish`, `post_content` = statement) with meta keys `_pia_reference`, `_pia_first_name`, `_pia_last_name`, `_pia_email`, `_pia_phone`, `_pia_company`, `_pia_category`.
6. Sends an admin notification email via `wp_mail()` to the **Enquiries Email** Customizer setting (`pia_email`, falling back to `admin_email`).
7. Returns HTTP `201` with `{ "referenceId": "PIA-..." }`, which the UI displays as the submission reference.
8. Staff review submissions in **WP Admin → Nominations** (custom columns + custom fields metabox).

*Note:* A confirmation/acknowledgement email is currently sent **only to the admin**, not to the nominator.

## 9. Ticket Reservation Workflow

### Ticket Catalog & Pricing (Server-Authoritative)

Prices are defined in `pia_get_ticket_catalog()` in `functions.php` **excluding 20% UK VAT** and are never taken from the browser:

| Tier ID | Title | Price (exc. VAT) | UK VAT (20%) | Price (inc. VAT) | Guests per unit |
|---|---|---|---|---|---|
| `standard` | Standard Admission | £349.00 | £69.80 | £418.80 | 1 |
| `vip` | VIP Admission | £449.00 | £89.80 | £538.80 | 1 |
| `table` | Premium Table | £3,990.00 | £798.00 | £4,788.00 | 10 |

Per-order quantity for each tier is clamped to integers `0–20` server-side; only positive quantities of known tier IDs are included.

### Step-by-Step Flow

1. **Details Step**: Buyer selects quantities and enters name, email, phone, company, and optional notes on the Tickets page. Clicking **Confirm Reservation** validates buyer fields client-side and calls `POST /wp-json/pia/v1/tickets` (`X-WP-Nonce` verified).
2. **Reservation Created (`awaiting_payment`)**: `pia_handle_ticket_submission()` calculates subtotal, 20% VAT, grand total, and guest count server-side, generates a unique `PIA-TKT-NNNNNN` booking reference and a 128-bit random `checkoutToken` (`bin2hex(random_bytes(16))`), and creates a `pia_ticket_order` CPT post with `_pia_payment_status = awaiting_payment` and all totals/items meta. **No emails are sent at this stage.**
   - **If Stripe is configured**: the server creates a GBP PaymentIntent (`payment_method_types: ['card']`, `receipt_email`, `metadata.booking_ref` / `order_id` / `company`) with an `Idempotency-Key` (`pia_pi_<post_id>`) and returns its `clientSecret` and `paymentIntentId` to the browser.
   - **If PaymentIntent creation fails** (e.g. bad key or Stripe outage): it **never falls back silently to demo mode**. It keeps Stripe mode with `clientSecret: null` and a `paymentNotice` advising **Pay by Invoice**.
   - **If Stripe is not configured**: returns `paymentMode: 'demo'` and `clientSecret: null`.
3. **Secure Checkout Popout**: The UI moves to a modal popout with a sticky total + Pay / Confirm footer:
   - **Stripe card**: mounts Stripe `PaymentElement` with the PaymentIntent `clientSecret` and calls `stripe.confirmPayment` with `redirect: 'if_required'` and `return_url` set to the current origin + pathname.
     - If the bank requires a full-page 3D Secure redirect, a recovery snapshot is written to `sessionStorage` (`pia_checkout_recovery_v1`). On return (`redirect_status` in URL query), `App.tsx` opens Tickets and `TicketsPage` verifies the PaymentIntent with `confirm-payment` on the server, then cleans `redirect_status` / `payment_intent*` query parameters from the URL.
     - Once `confirmPayment` returns a PaymentIntent to the browser, the client calls `POST /wp-json/pia/v1/tickets/confirm-payment` (`paymentMethod: 'card'`, `bookingRef`, `checkoutToken`, `paymentIntentId`).
     - Server-side `pia_handle_confirm_payment()` verifies `hash_equals` on `checkoutToken`, validates the `pi_…` format and matches stored `_pia_payment_intent_id`, then **re-fetches the PaymentIntent directly from Stripe's API** and checks:
       - `metadata.booking_ref` matches the order's `bookingRef` (`hash_equals`).
       - `amount` equals stored server grand total in pence and `currency` is `gbp` (mismatch → HTTP `409` and meta flag).
       - `status === 'succeeded'` → records `paid` (`livemode` tracked as `_pia_payment_mode = live` or `test`) and returns `200` (`Payment Status: Paid`, with `(Test)` badge in admin when in Stripe test mode).
       - `status === 'processing'` → returns `202` with `pending: true` and leaves status `awaiting_payment` until the webhook settles it.
       - Otherwise records `payment_failed` and returns `402` with the decline message.
   - **Demo card** (no Stripe keys): client-side Luhn/expiry/CVC validation; server `confirm-payment` receives only `brand` and `last4` (plus token/nonce). Cards ending in `0002` receive `402` and `payment_failed`; otherwise status becomes `demo_paid` (never `paid`) and emails are clearly prefixed/marked `[DEMO CHECKOUT — NO PAYMENT WAS CAPTURED]` / `Demo`.
   - **Pay by Invoice** (`paymentMethod: 'invoice'`): calls `pia_mark_invoice_requested()` which sets `invoice_requested`, emails the buyer a reservation summary (stating formal VAT invoice/BACS details follow and payment is due within 14 days), and emails the events desk `[PIA Invoice Requested]` so staff can issue the invoice manually.
4. **Idempotency & Receipts**:
   - `pia_mark_order_paid()` returns immediately if the order is already `paid` or `demo_paid`, and uses `_pia_receipt_email_sent` so receipts are never emailed twice. Paid/demo receipts go to both buyer and events desk.
   - `pia_mark_invoice_requested()` uses `_pia_invoice_email_sent` so invoice emails are sent once.
   - Once `paid` or `demo_paid`, further `confirm-payment` calls short-circuit and return the stored result (HTTP `200`) without charging or flipping status.
5. **Confirmed Step**: The confirmation receipt renders inside the checkout popout (`Reservation Confirmed` with `Paid`, `Demo Paid`, or `Invoice Requested`) and also remains in the Tickets summary panel, with **Return to Awards** and **New Booking** actions.
6. **Stripe Webhook** (`POST /wp-json/pia/v1/stripe/webhook`):
   - No `X-WP-Nonce` (Stripe servers are external); instead requires a configured webhook secret (otherwise `503`) and verifies `Stripe-Signature` HMAC-SHA256 over `timestamp.raw_body` with `hash_equals` and a 300-second timestamp tolerance.
   - `payment_intent.succeeded`: re-fetches the PaymentIntent from Stripe, verifies `status === 'succeeded'` and `amount_received` equals the stored server total in pence, then marks `paid` idempotently.
   - `payment_intent.payment_failed`: sets `payment_failed` **only** if the order is not already `paid` or `demo_paid` (protects against late failure webhooks from earlier attempts overwriting a settled payment).

## 10. Event Configuration

### Customizer: Appearance → Customize → PIA Event Details

| Setting ID | Label | Default |
|---|---|---|
| `pia_edition_label` | Edition Label | Fourteenth Annual Ceremony |
| `pia_event_date` | Event Date (Full) | Saturday 13 November 2027 |
| `pia_event_date_short` | Event Date (Short) | 13 November 2027 |
| `pia_event_date_compact` | Event Date (Compact) | 13 Nov 2027 |
| `pia_venue` | Venue Name | London Hilton on Park Lane |
| `pia_venue_short` | Venue (Short) | Park Lane, London |
| `pia_location` | Location | Mayfair, London |
| `pia_address` | Full Address | 22 Park Lane, Mayfair, London W1K 1BE |
| `pia_dress_code` | Dress Code | Black Tie |
| `pia_reception_time` | Evening Format | 18:00 Champagne Reception · 19:15 Gala Dinner |
| `pia_nomination_deadline` | Nomination Deadline | 17 September 2027 |
| `pia_email` | Enquiries Email | `enquiries@propertyinvestorsawards.co.uk` |
| `pia_phone` | Enquiries Phone | `+44 (0)20 7946 0821` |

All 13 values are read by `pia_get_event_config()` into `window.PIA_WP_DATA.eventConfig` (and `GET /wp-json/pia/v1/event`) and used by the React UI. `pia_email` is also the notification recipient for nominations and paid/demo/invoice order alerts (falling back to WordPress `admin_email` if not a valid email).

### Customizer: Appearance → Customize → PIA Payments (Stripe)

- `pia_stripe_publishable_key` (text input — safe for browser exposure)
- `pia_stripe_secret_key` (password-masked input — used only in server-side `wp_remote_request`)
- `pia_stripe_webhook_secret` (password-masked input — used to verify `Stripe-Signature`)

**Credential precedence** (`pia_get_stripe_config()`): `wp-config.php` constant → environment variable → Customizer `theme_mod`.
- Constants / env names: `PIA_STRIPE_PUBLISHABLE_KEY`, `PIA_STRIPE_SECRET_KEY`, `PIA_STRIPE_WEBHOOK_SECRET`.
- Stripe mode is enabled **only** when both publishable and secret keys are non-empty.

### What Is *Not* Configurable in WP Admin

Ticket tier prices and names (`pia_get_ticket_catalog()`), the 20% VAT rate, award categories, judges, past winners, news items, navigation labels, and general marketing copy are **compiled into the React/PHP code**, not stored as editable CMS content. Changing them requires editing source (`functions.php` for ticket catalog/VAT) and rebuilding the frontend bundle for UI data.

## 11. Installation Instructions

### Requirements Before You Start

- A running WordPress site (6.4+) on PHP 8.0+.
- Pretty permalinks enabled (**Settings → Permalinks → Post name**, or any non-plain structure that resolves `/wp-json/...` paths). See [Environment & Permalinks](#14-required-php-and-wordpress-environment) for why plain `?rest_route=` permalinks are not supported by the frontend's URL builder.

### Option A — Upload the Release ZIP (Recommended)

1. Download **`property-investors-awards.zip`** from the GitHub Release `v1.0.0` assets.
   - Use this attached asset, **not** GitHub's auto-generated "Source code (zip)" (GitHub's source archive wraps files in an extra `pia-wordpress-theme-<sha>/` folder, which WordPress will not recognize as a theme folder named `property-investors-awards`).
   - Verify the ZIP's root contains a single folder `property-investors-awards/` with `style.css` directly inside it.
2. In WordPress Admin go to **Appearance → Themes → Add New Theme → Upload Theme**.
3. Choose `property-investors-awards.zip`, click **Install Now**, then **Activate**.

### Option B — Manual SFTP / Filesystem Install

1. Extract the release ZIP so that `property-investors-awards/` sits directly inside `wp-content/themes/` (i.e., `wp-content/themes/property-investors-awards/style.css`).
2. In WordPress Admin, activate **Property Investors Awards** under **Appearance → Themes**.

### Post-Activation Setup

1. **Permalinks**: Go to **Settings → Permalinks**, choose **Post name** (`/%postname%/`), and click **Save Changes** to flush rewrite rules so `/wp-json/pia/v1/...` routes resolve.
2. **Front page**: `front-page.php` automatically renders for the site's front page in WordPress. If you set a static page under **Settings → Reading**, that page's editor content is not displayed (the React app mounts full-screen).
3. **Event details**: Review **Appearance → Customize → PIA Event Details** (dates, venue, deadline, notification email, phone) and publish.
4. **Payments**: Leave Stripe keys blank for Demo checkout, or configure Stripe keys as described below.
5. **Email deliverability**: Install and configure an SMTP plugin (e.g. WP Mail SMTP) so `wp_mail()` notifications and receipts reach inboxes.

## 12. Configuration Instructions

### Stripe Configuration

**Option A — Customizer:** **Appearance → Customize → PIA Payments (Stripe)** and paste the publishable key, secret key, and webhook signing secret, then click **Publish**.

**Option B — `wp-config.php` constants (recommended so keys are not stored in database theme mods):**

```php
define( 'PIA_STRIPE_PUBLISHABLE_KEY', 'pk_test_...' ); // or pk_live_...
define( 'PIA_STRIPE_SECRET_KEY',      'sk_test_...' ); // or sk_live_... (server-only)
define( 'PIA_STRIPE_WEBHOOK_SECRET',  'whsec_...' );   // from Stripe webhook settings
```

Environment variables with the same names are also read if constants are not defined.

**Webhook endpoint in the Stripe Dashboard (Developers → Webhooks → Add endpoint):**

- URL: `https://your-site.example/wp-json/pia/v1/stripe/webhook` (the exact URL is also shown in the Customizer webhook field description via `rest_url('pia/v1/stripe/webhook')`).
- Events to select:
  - `payment_intent.succeeded`
  - `payment_intent.payment_failed`
- Copy the signing secret (`whsec_...`) into `PIA_STRIPE_WEBHOOK_SECRET` or the Customizer field. Without it, the webhook route returns `503` (online card checkout and `confirm-payment` verification still work, but delayed/async bank payments that rely on webhooks will not auto-settle until `confirm-payment` is called).

### Demo Mode Testing (No Stripe Keys)

- Use **Fill test card** (or enter `4242 4242 4242 4242`, any future expiry, any CVC, any postcode) to complete a Demo Paid reservation. Amex test numbers (15 digits, 4-digit CVC) are supported by client-side formatting/Luhn checks.
- Use a card ending in `0002` (e.g. `4000 0000 0000 0002`) to trigger a simulated decline (`402`, `payment_failed`).
- **Pay by Invoice** works in both Demo mode and Stripe mode.

### Editing Ticket Prices or VAT

Displayed prices on the Tickets page come from the compiled frontend `TICKET_TIERS` data in the React bundle (`header.php` does not pass `ticketTiers` in `PIA_WP_DATA`), while authoritative charging totals come from `pia_get_ticket_catalog()` in `functions.php`. The two currently match (`£349` / `£449` / `£3,990`), but **changing prices requires updating both `pia_get_ticket_catalog()` in PHP and `TICKET_TIERS` in the upstream React data source and rebuilding the bundle** (and adjusting the `0.20` VAT multiplier in `pia_handle_ticket_submission()` if VAT changes) so displayed and charged totals never diverge.

## 13. Build Instructions & Packaging

### Building from This Theme Repository (Packaging Only)

**No build step is needed to install or run the theme.** All required compiled assets are committed under `property-investors-awards/dist/` and `property-investors-awards/assets/`.

To package an installable ZIP from a checkout of this repository:

```bash
# From the repository root:
rm -f property-investors-awards.zip
zip -qr property-investors-awards.zip property-investors-awards

# Verify the top-level folder inside the archive:
unzip -l property-investors-awards.zip | head -n 20
```

### Rebuilding the React/Vite Frontend From Source

**The React/TypeScript source code is not included in this theme-only repository.** This repository contains only the WordPress theme directory (PHP templates + pre-compiled `dist/` + static `assets/`). Rebuilding the JS/CSS bundle from React source requires the upstream frontend workspace from which this theme was built, which contains `package.json`, `src/`, `vite.config.ts`, and `scripts/build-wp.mjs`. `npm run build:wp` **cannot** be run inside this theme-only repository alone.

In that upstream workspace, the build pipeline is:

1. `npm run build:wp` runs `node scripts/build-wp.mjs`, which executes `npx vite build --base=./` (with `build.manifest: true` in `vite.config.ts`) and then:
   - Replaces `property-investors-awards/dist/` with the fresh Vite `dist/` output.
   - Copies `public/assets` into `property-investors-awards/assets/` so runtime image URLs (`themeUri + '/assets/...'`) resolve to the theme's static asset folder.
2. Vite config in the upstream workspace also includes a custom `copy-unbundled-src-assets` plugin that copies `src/assets` into `dist/src/assets` (present in `dist/` for compatibility with root-relative `/src/assets/...` URLs; the current bundle loads its gallery photography from `/assets/pia/...` instead).

The committed bundle in this release (`index-Qwl_4sBq.js`, `index-CldN4NPO.css`) was produced from the upstream React source with `npm run build:wp` (`vite build --base=./` followed by the theme asset sync). PHP syntax linting, `tsc --noEmit`, and the Vite/WP build all pass for this release.

## 14. Required PHP and WordPress Environment

- **WordPress**: `6.4` or newer (`Requires at least: 6.4`, `Tested up to: 6.7` in `style.css`). Tested against WordPress REST/CPT APIs via PHP integration harnesses (WordPress 6.x conventions; no WordPress core files are bundled).
- **PHP**: `8.0` or newer (`Requires PHP: 8.0` in `style.css`; syntax linted and unit-tested with PHP `8.4.29` CLI).
- **Database**: Standard WordPress MySQL/MariaDB database (uses core `wp_posts` and `wp_postmeta` tables via CPTs; creates **no custom database tables** and has no activation/migration hook).
- **PHP extensions / settings**: Standard WordPress extensions (JSON, cURL via WordPress HTTP API for Stripe calls, OpenSSL/random source for `random_bytes()`).
- **Permalinks**: Must be **non-plain** (e.g., Post name `/%postname%/`), and `/wp-json/` must be reachable over HTTP(S). The frontend builds REST URLs by appending `pia/v1/...` to `rest_url()` (`.../wp-json/`), which works for pretty permalinks but does **not** work with Plain permalinks (`?rest_route=/`), where `rest_url()` has a query-string format. Note that browser page reload persistence via `#hash` works even on `?p=123` URLs, but form/payment REST calls require pretty permalinks.
- **Network / Browser**:
  - For **Stripe mode**: server must reach `https://api.stripe.com` over outbound HTTPS (port 443); visitors' browsers must reach `https://js.stripe.com` (and Stripe's hosted payment/3DS frames/domains).
  - For **Demo / Invoice modes**: no external payment network calls are made.
  - **Email**: working `wp_mail()` transport (strongly recommended: SMTP plugin with authenticated SMTP credentials).

## 15. Project Directory Structure

Repository root (`wordpress-theme/` when working in the parent workspace):

```
.
├── .gitignore
├── README.md                                 # This document (also copied inside the theme)
└── property-investors-awards/                # WordPress theme directory (ZIP root folder)
    ├── style.css                             # Theme header metadata (v1.0.0) + base body styles
    ├── theme.json                            # Palette, typography stacks & layout settings (v3)
    ├── functions.php                         # CPTs, Customizer, REST API, Stripe, emails, enqueue logic
    ├── header.php                            # <!doctype html>, favicon, window.PIA_WP_DATA, wp_head()
    ├── footer.php                            # wp_footer() + closing </body></html>
    ├── front-page.php                        # Front page mount template (#root)
    ├── index.php                             # Fallback mount template (#root)
    ├── screenshot.png                        # 1200×900 preview shown in Appearance → Themes
    ├── README.md                             # Copy of documentation bundled with the theme
    ├── assets/                               # Theme static assets (served via themeUri + /assets/...)
    │   ├── logos/                            # PIA logo/favicon SVGs & partner logos (10 files)
    │   ├── london/                           # canary_wharf_night.jpg skyline backdrop
    │   ├── pia/                              # 8 ceremony photography JPEGs
    │   └── aistudio/                         # 4 generated concept PNG images
    └── dist/                                 # Compiled Vite production output (committed)
        ├── .vite/
        │   └── manifest.json                 # Entry manifest read by pia_enqueue_assets()
        ├── assets/
        │   ├── index-Qwl_4sBq.js             # Minified React/Three.js application (~1.38 MB)
        │   ├── index-CldN4NPO.css            # Compiled Tailwind CSS (~58 KB)
        │   └── ...                           # Vite publicDir copy of assets/* (same files as assets/)
        ├── src/assets/images/                # Copied src/assets images by Vite plugin (not used by current JS)
        └── index.html                        # Standalone Vite HTML shell (not used by WP PHP templates)
```

When packaged for WordPress upload (`property-investors-awards.zip`), the archive contains **only** the `property-investors-awards/` directory tree shown above (no `.git/`, `.gitignore`, `node_modules/`, or release zips). The theme's own `.gitignore` is not inside `property-investors-awards/`.

## 16. Security Considerations

- **Server-side pricing & VAT**: Ticket line totals, guest counts, subtotals, and 20% VAT are computed exclusively in PHP from `pia_get_ticket_catalog()`. Client-supplied prices or totals are ignored. Mismatched PaymentIntent amounts/currencies are rejected (`409`) and logged in post meta.
- **CSRF / Nonce protection**: All browser-initiated mutation endpoints (`/nominations`, `/tickets`, `/tickets/confirm-payment`) require a valid `X-WP-Nonce` (or `_wpnonce`) with the `wp_rest` action verified via `wp_verify_nonce()`. Defense-in-depth adds a same-origin `Origin`/`Referer` check (`403 pia_invalid_origin` when a foreign origin is present) and a per-IP transient rate limit of 20 writes per 10 minutes (`429 pia_rate_limited`) shared across public form endpoints. `GET /wp-json/pia/v1/form-context` emits a fresh `wp_rest` nonce with `Cache-Control: no-store` so cached pages can recover from `403 pia_invalid_nonce` without disabling nonce verification. The `rest_authentication_errors` filter maps core's `rest_cookie_invalid_nonce` to `null` **only** on PIA form routes so the route's own permission callback returns an explicit `403 pia_invalid_nonce`; it does not bypass verification. Scope/limitation: for logged-out visitors a WordPress REST nonce is public in page HTML, so it prevents cross-site request forgery but is not a bot/CAPTCHA solution (see limitations). Caching/CDN rules must never cache `/wp-json/pia/v1/form-context`.
- **Checkout session authorization**: Confirmation requires a high-entropy 128-bit `checkoutToken` checked with `hash_equals()` against `_pia_checkout_token`, protecting against unauthorized confirmation of orders given only a `PIA-TKT-NNNNNN` reference.
- **Payment authenticity**:
  - The browser is never trusted to declare a payment successful. `confirm-payment` re-fetches the PaymentIntent from `https://api.stripe.com` with the secret key and verifies status, `metadata.booking_ref`, currency (`gbp`), and exact amount, and checks the PaymentIntent ID against the one stored for the order.
  - Stripe webhook requests are authenticated with `Stripe-Signature` HMAC-SHA256 (`hash_equals`) and a 5-minute timestamp tolerance to limit replay, then re-fetch state from Stripe.
  - Stripe API calls use `Idempotency-Key` on PaymentIntent creation and local status/receipt-email guards for idempotent state updates.
- **Strict separation of demo and real money**:
  - Demo checkouts only ever write `demo_paid` (never `paid`), label admin badges and emails as Demo, and record no real payment reference.
  - If Stripe is configured but PaymentIntent creation fails, the app stays in Stripe mode and offers invoice payment — it does **not** silently fall back to demo payment.
- **Card data hygiene (PCI scope reduction)**:
  - In **Stripe mode**, card data goes directly into Stripe Elements hosted iframes via Stripe.js from `js.stripe.com`; card numbers never touch WordPress servers or theme JavaScript state.
  - In **Demo mode**, full card numbers and CVCs are validated in the browser and **never sent to the WordPress server, never logged, and never written to `localStorage`/`sessionStorage`** — only card brand and last 4 digits are sent and stored.
  - `sessionStorage` ticket drafts store only quantities and buyer contact text.
- **Secret key isolation**: Secret and webhook keys live only on the server (constants, environment variables, or Customizer `theme_mods`) and are used only in server-side `Authorization: Bearer …` headers. Only `mode` and `stripePublishableKey` are exposed in `PIA_WP_DATA` and REST responses. Never put secret keys in `VITE_*` environment variables (Vite embeds `VITE_*` values into public client JS).
  - *Note on Customizer storage:* Customizer secret fields use password-masked inputs in the UI, but WordPress stores `theme_mod` values as ordinary serialized rows in `wp_options`. For production, prefer `wp-config.php` constants or environment variables so secrets are not stored unencrypted in database backups.
- **Output escaping & input sanitization**: PHP admin columns and metaboxes escape output with `esc_html()` / `esc_attr()` and print URLs with `esc_url()`; REST inputs are sanitized via `sanitize_text_field()`, `sanitize_textarea_field()`, `sanitize_email()`, `sanitize_key()`, `absint()` and validated with `is_email()`, `strlen`, `preg_match`, and `in_array` allow-lists (e.g. payment method, demo brand). Stripe API error details that could leak account/key configuration (401/403) are replaced with generic user-facing messages.
- **Access control**: Nominations and Ticket Orders CPTs use `public => false` and `show_in_rest` is left at its default `false` (not publicly queryable via front-end post URLs or public REST post type endpoints), with `show_ui: true`. Customizer changes require `edit_theme_options` (administrators). Note: the CPTs use default `capability_type: 'post'`, which maps admin UI access to `edit_posts` — any logged-in user role with `edit_posts` (contributors, authors, editors, admins) can open those admin list screens. Restricting order/nomination PII to administrators would require custom capabilities or `map_meta_cap` mapping.
- **Transport & HTTPS**: Deploy behind HTTPS in production so nonces, `checkoutToken`s, admin sessions, and Stripe.js PaymentElement traffic are encrypted in transit.

## 17. Known Limitations and Unfinished Features

The following items are **not implemented** or have known constraints and should be understood before treating this as production-ready:

1. **Full-page SPA replaces WordPress content (`the_content()` is not called)**:
   - The theme includes only `front-page.php` and `index.php` (no `page.php`, `single.php`, `archive.php`, `404.php`, or search templates). Non-front pages fall back to `index.php`, which mounts the React app full-screen and ignores post/page editor content.
2. **`[pia_awards_app]` shortcode is registered but not effective in standard page content**:
   - `functions.php` registers `[pia_awards_app]` returning `<div id="root"></div>`, **but no theme template calls `the_content()`**, so putting the shortcode in a page's editor does not execute it (the app still renders via `index.php`'s hardcoded `#root`). A custom page template calling `the_content()` and a unique mount container would be required for true inline embedding.
3. **WordPress navigation menus are not wired to the UI**:
   - A `primary` menu location is registered, but the site header and links are React-rendered; assigning menus in **Appearance → Menus** does not change the on-page navigation.
4. **Content & ticket catalog are hardcoded, not CMS-managed**:
   - Ticket prices/tiers and the 20% VAT rate are PHP code constants; award categories, judges, winners, news articles, and page copy are baked into the compiled JavaScript bundle. WP Admin editors can only edit the 13 `PIA Event Details` Customizer text fields and Stripe keys (plus raw custom fields on individual CPT records).
5. **No ticket inventory/capacity enforcement**:
   - Quantities are capped at 20 per tier *per order*, but there is no global seat/table stock counter or oversell prevention across multiple buyers.
6. **No invoice "mark paid" admin action & no order lifecycle cleanup**:
   - Staff must issue formal VAT invoices and collect BACS manually outside the system; there is no one-click admin button to mark an `invoice_requested` order as paid (it requires manual meta edit or code).
   - Abandoned `awaiting_payment` orders are never auto-expired or cleaned up (no WP-Cron job), and orphaned Stripe PaymentIntents for abandoned reservations are not cancelled.
7. **Spam / abuse protections are lightweight on public forms**:
   - Beyond `X-WP-Nonce`, same-origin checks, a 20-writes-per-10-minutes per-IP transient rate limit, input validation, and field sanitization, there is **no CAPTCHA or honeypot** on nominations or ticket reservation endpoints. The transient rate limit relies on WordPress object cache/database transients and is per-IP (shared NAT/proxy IPs can hit it; distributed bots can rotate IPs).
   - Nomination `category` is checked for non-emptiness but **not validated against a server-side allow-list** of award categories.
   - `bookingRef` values (`PIA-TKT-NNNNNN`) are 6-digit numbers (confirmations are protected by the 128-bit `checkoutToken`, not by reference secrecy).
   - WP Admin screens for Nominations and Ticket Orders inherit WordPress's default `edit_posts` capability (accessible to authors and contributors as well as editors/admins — see Section 16 Access control).
8. **Email & document automation limits**:
   - All emails are plain-text `wp_mail()` calls with no bundled SMTP transport; reliable delivery depends on server/host mail configuration.
   - Nominators receive no acknowledgement email (only the admin is emailed).
   - Formal VAT invoices, PDF receipts, and BACS payment details are **not generated or attached** automatically — emails instruct staff to issue them.
   - No QR codes or digital tickets/passes are generated (email copy states passes are dispatched separately).
9. **Stripe live verification still requires a live environment**:
   - No real Stripe secret keys or live Stripe account were available during assessment. Stripe integration was tested end-to-end in headless Chrome against simulated Stripe API responses / mocked clientSecret flows and against the real `functions.php` PHP handlers (unit + HTTP tests). **Before accepting real money**, configure test keys on a real WordPress host, run live Stripe test cards (including real 3D Secure redirects), verify webhook deliveries in Stripe's dashboard, and only then switch to live keys.
10. **Webfont files are not bundled or enqueued**:
    - `Manrope` (sans) and `Cormorant Garamond` (serif) are declared in `theme.json` and Tailwind CSS custom properties, but neither font files nor Google Fonts `<link>` tags are enqueued in `header.php`/`functions.php`. Visitors without those fonts installed locally see fallback system sans-serif and Georgia/Times serif. (Good for zero external font privacy requests, but typographic fidelity to the brand fonts is incomplete.)
11. **SEO meta / Open Graph tags from standalone `index.html` are not emitted on WordPress**:
    - `header.php` outputs charset, viewport, favicon, and `wp_head()` (which provides `<title>` via `title-tag`), but not the standalone HTML shell's `<meta name="description">` or Open Graph/Twitter cards. An SEO plugin or header template edit is needed for those tags.
12. **Large single JavaScript bundle**:
    - The compiled JS bundle is ~1.38 MB minified (~418 KB gzip) in one chunk (including Three.js), triggering Vite's >500 kB chunk warning. Code-splitting/lazy loading of the 3D scene or checkout is not implemented.
13. **Theme screenshot is a point-in-time preview**:
    - `screenshot.png` (1200×900) is a real capture of the theme homepage in demo configuration; it will not dynamically update if Customizer text changes.

## 18. AI Assistance Disclosure

AI coding assistants (OpenCode agent sessions with large language models) were used extensively during development and release preparation of this assessment project, including:

- Implementing and refining the React/Vite frontend experience, popout checkout modal, and hash-based reload persistence.
- Writing the PHP theme bootstrap, Custom Post Types, Customizer settings, REST API endpoints, Stripe integration (PaymentIntent verification and HMAC webhook validation), email templates, and security checks.
- Authoring automated verification (PHP unit tests, TypeScript unit tests, and headless Chrome end-to-end / layout / reload-persistence tests) and running release audits (PHP syntax linting, asset resolution checks, reproducible build comparison, and secret scanning).

All code and release artifacts were checked with automated tests and manual review against this documentation, and the limitations above are stated intentionally rather than overstated. Live Stripe key testing and real SMTP email delivery remain to be run in a configured hosting environment.

## Appendix A — REST API Reference (`/wp-json/pia/v1`)

All JSON request/response bodies use `application/json`. Cookie-based browser requests send `credentials: 'same-origin'`.

| Method & Route | Auth / Permission | Purpose | Key Responses |
|---|---|---|---|
| `GET /event` | Public | Current `eventConfig` from Customizer | `200 { eventConfig }` |
| `GET /form-context` | Public, **no-cache** (`Cache-Control: no-store`) | Fresh `wp_rest` nonce, `restUrl`, and public `paymentConfig` for cached pages | `200 { restUrl, nonce, paymentConfig }` |
| `POST /nominations` | `pia_verify_public_rest_nonce` | Create `pia_nomination` CPT and notify admin | `201 { referenceId }`; `400` validation; `403 pia_invalid_nonce` / `pia_invalid_origin`; `429 pia_rate_limited` |
| `POST /tickets` | `pia_verify_public_rest_nonce` | Reserve `pia_ticket_order` with server-side totals/VAT; create Stripe PaymentIntent when configured | `200 { bookingRef, checkoutToken, totals, paymentMode, clientSecret?, paymentNotice? }`; `400` validation; `403`/`429` as above |
| `POST /tickets/confirm-payment` | `pia_verify_public_rest_nonce` + `checkoutToken` | Verify Stripe PaymentIntent against stored amount/currency/metadata, or settle demo/invoice payment | `200` paid/demo_paid/invoice_requested; `202 pending`; `402` declined; `409` amount/currency mismatch; `403` token/nonce/origin; `429` rate limit |
| `POST /stripe/webhook` | `Stripe-Signature` HMAC-SHA256 + 5-min tolerance | Async `payment_intent.succeeded` / `payment_intent.payment_failed` settlement | `200` handled; `400` bad signature; `503` webhook secret missing |

**Nonce lifecycle**

```
header.php: wp_create_nonce('wp_rest') -> window.PIA_WP_DATA.nonce
React: POST + X-WP-Nonce (credentials: same-origin)
Server: pia_verify_public_rest_nonce() -> wp_verify_nonce($nonce, 'wp_rest')
On 401/403 nonce/origin error:
  React GET /wp-json/pia/v1/form-context (no-store) -> fresh nonce -> 1 retry of the POST
```

**Deployment caching rule:** `/wp-json/pia/v1/form-context` must bypass all page/CDN caches (it already sends `no-store, no-cache, must-revalidate, max-age=0, private`). Caching this endpoint would reintroduce stale nonce 403s.

## Appendix B — Release `v1.0.0` Notes

Single release on `NextQuotes-EDGE/pia-wordpress-theme`, tag `v1.0.0`, targeting `main` (commit `c92dcfb`), with installable asset `property-investors-awards.zip`.

Included fixes relative to the earlier prototype bundle:

1. **Public REST nonce 403 recovery** — Fixed `403 Forbidden` / `pia_invalid_nonce` on nomination and ticket form submissions from cached or context-mismatched pages by adding the no-cache `GET /wp-json/pia/v1/form-context` endpoint and a one-time nonce-refresh retry in `src/lib/wpBridge.ts` for nominations, ticket reservations, and payment confirmation. Server-side `wp_rest` nonce verification remains enforced on every write route.
2. **Public form hardening** — Same-origin `Origin`/`Referer` check, 20-requests-per-10-minutes per-IP transient rate limit (`429 pia_rate_limited`), accepting nonces from `X-WP-Nonce` or `_wpnonce`, and mapping core `rest_cookie_invalid_nonce` to a clear route-specific `403 pia_invalid_nonce` only on PIA form routes (no bypass).
3. **Gallery photo viewer close controls** — Fixed the lightbox whose close button was covered by the fixed navbar due to nested stacking contexts. The viewer is now portaled to `document.body` at `z-[100]` with a labelled **Close** button, backdrop/outside-click close, focus management, and Escape/Arrow key support.
4. **Rebuilt theme bundle** — `dist/assets/index-Qwl_4sBq.js` and `dist/assets/index-CldN4NPO.css`, synced into `property-investors-awards/dist/` and packaged in `property-investors-awards.zip`.

Verification performed for this release: `php -l` on PHP templates and `functions.php`, `npm run -s lint` (`tsc --noEmit`), `npm run -s build` and `npm run -s build:wp`, and inspection of the built bundle. Live WordPress/Stripe end-to-end checks (fresh load, repeated submissions, invalid/missing nonce rejection, ticket reservation, payment confirmation, cached-page recovery) require a configured WordPress host and are listed as remaining verification in [Section 17](#17-known-limitations-and-unfinished-features).

## License

Theme source code is licensed under the **GNU General Public License v2 or later** (as declared in `style.css`). Brand names, logos, event photography, and third-party partner logos belong to their respective owners and are included solely for this technical assessment demonstration.
