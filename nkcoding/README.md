# NK Coding: WordPress + WooCommerce build

A problem-first coding and diagnostics directory with built-in booking for **nkcoding.co.uk**. Niche coding unlocks come first (full-screen CarPlay, factory CarPlay activation, AMG/performance menus, digital service history, air suspension calibration, import conversions). Local distress diagnostics and B2B trade support back them up. It covers North Kent (Gravesend, Dartford, Medway), London, Essex and Sussex, for car owners and independent garages.

> **Going live now on Fasthosts (FTP, no WordPress):** upload the ready-made plain HTML site in [`static-site/`](static-site/) with FileZilla. See [`STATIC-SITE.md`](STATIC-SITE.md). Bookings arrive by WhatsApp or email. The WordPress + WooCommerce build below is for later, and uses the same content and URLs.

**Data model & WooCommerce setup:** see [`docs/data-model.md`](docs/data-model.md).

```
nkcoding/
├── dist/                                   ← upload these two zips in wp-admin
│   ├── nkcoding-core.zip                   (plugin)
│   └── nkcoding-theme.zip                  (theme)
├── wp-content/
│   ├── plugins/nkcoding-core/              plugin source: content model, directory, booking, schema, SEO, forms, importer
│   │   └── data/seed.json                  ← ALL starter content: 23 services, problems, marques, head units, areas, pages, prices
│   └── themes/nkcoding/                    theme source: templates, CSS, JS
├── data/
│   ├── directory.json                      normalised data model (taxonomies, services, job types, product setup)
│   ├── services-directory.csv              every service: category, problems, marques, head units, job type, variations, prices, caveats
│   ├── directory-taxonomies.csv            every filter term with its URL
│   └── woocommerce-products.csv            WooCommerce native importer format (optional — the importer does this for you)
├── docs/data-model.md                      data model, job types, product setup, implementation steps
├── docs/screenshots/                       desktop + mobile previews
└── tools/build-data.mjs                    regenerates data/ from seed.json and checks references (node tools/build-data.mjs)
```

---

## 1. Install (about 15 minutes)

You need a WordPress host (PHP 7.4+, WordPress 6.4+) with SSL. Any decent UK host works, e.g. SiteGround, Krystal, 20i or Cloudways.

1. **Install WordPress.** In *Settings → General*, set the site title to `NKCoding` (the importer sets this from seed.json) and the tagline to something like *Mobile dealer-level car diagnostics & coding across North Kent, London, Essex & Sussex*. This tagline becomes the homepage meta description.
2. **Install WooCommerce** (*Plugins → Add New*). Skip or close its setup wizard.
3. **Upload the theme:** *Appearance → Themes → Add New → Upload* → `dist/nkcoding-theme.zip` → **Activate**.
4. **Upload the plugin:** *Plugins → Add New → Upload* → `dist/nkcoding-core.zip` → **Activate**.
5. **Business details:** *Settings → NK Coding*. The importer pre-fills these from your current nkcoding.co.uk site: NKCoding — North Kent Coding & Diagnostics, 07722 115258 (call and WhatsApp), shailendavdra@gmail.com, £120 per hour. Add opening hours (your current site doesn't publish any) and make everything match your Google Business Profile exactly. If you're mobile-only, leave **"hide street address"** ticked.
6. **Import the content:** *Tools → NK Coding setup → Import starter content*. This creates:
   - 23 problem/service pages, niche unlocks first, each linked to a simple or variable WooCommerce product with prices and trade prices
   - 16 problems & feature unlocks, 3 categories, 12 marque groups (each with its factory software listed) and 22 chassis/platforms, 10 head units and 10 vehicle systems, 10 coverage areas (all with their own copy)
   - Trade, Contact, Equipment & limits, Areas, Marques, Guides and Booking terms pages
   - Main and footer menus, `/%postname%/` permalinks, and WooCommerce set to GBP, UK-only, no shipping, guest checkout
   - It's safe to run again: existing items are skipped.
7. **Payments:** *WooCommerce → Settings → Payments*. Enable Stripe (cards, Apple Pay, Google Pay) and/or "Cash on delivery", renamed to *Pay on the day*.
8. **Logo (optional):** *Appearance → Customize → Site Identity*. Without a logo the theme shows a clean "NK Coding" wordmark.
9. **Privacy policy:** WordPress creates a draft at *Pages → Privacy Policy*. Edit and publish it (the footer links to it).

> Developers can use WP-CLI instead of step 6: `wp nk seed`. Add `--update` to re-apply seed.json: service copy, job types and term order are rewritten, WooCommerce products and variations are synced, and retired services 301 to their replacements. See [`docs/data-model.md`](docs/data-model.md#implementation-steps).
>
> **Already imported the earlier version?** Run `wp nk seed --update`, or tick *Overwrite* on *Tools → NK Coding setup* and import. **Both replace your own edits to service copy and prices with the seed version**, so copy any changes into seed.json first. Then in *Appearance → Menus*, rename *Coding & retrofits* to *Coding unlocks* and move it first.

## 2. Before you go live: review these

| What | Where | Why |
|---|---|---|
| **Every price & trade price** | *Products* (or edit `seed.json` before importing) | All prices are **placeholders** I set at typical UK mobile rates. |
| **Booking terms** | *Pages → Booking Terms* | It's a template. Check the VAT status, cancellation window and call-out policy. |
| **Equipment page** | *Pages → Factory Diagnostic Software & Equipment* | Check that the kit list matches your T6 Pro Max software load exactly (see note below). |
| **Factory software per marque** | *Fixes & Services → Marques → edit a marque → Factory software* | Taken from the brands page on nkcoding.co.uk (software names only, no hardware interfaces). It feeds the marque pages, the `[nk_software]` table on the Equipment and Trade pages, the homepage tooling list and the schema `knowsAbout`, so garages searching for "ODIS", "Xentry" or "PIWIS" find you. Remove anything that isn't on your SSD. |
| **Areas / response times** | *Fixes & Services → Coverage areas*, plus `page-areas-we-cover.php` | "Within 1–2 days" etc. must be promises you can keep. |
| **Search engine visibility** | *Settings → Reading* | Untick "Discourage search engines" at launch. |

### Factory software and B2B search

Each marque term has a **Factory software** field (e.g. VW Group: `ODIS-S · ODIS-E · VCDS`). It appears in the marque page header and title (*ODIS Coding & Diagnostics for VW, Audi, SEAT & Skoda*), on the Marques hub, the homepage tooling list and the `[nk_software]` table. It's also added to the LocalBusiness schema `knowsAbout`. The Trade page has a *Factory software we bring to your bay* section and is titled for searches like "mobile ODIS coding Kent". Put the shortcode `[nk_software]` on any page to show the table.

### Built around your current kit (TabScan T6 Pro Max + software SSD)

All content is written so you only promise what that setup can deliver:

- **Online-only manufacturer functions are flagged up front, never promised:** VW Group component protection and SFD unlocks, Mercedes SCN coding, BMW FSC licences, and some JLR/Volvo configuration. Every affected page says these are "confirmed before you pay".
- **Digital service history** goes through each manufacturer's independent-operator (RMI) portal: Mercedes Digital Service Booklet, JLR OSH, BMW, Ford DSR, VW Group. That needs a subscription per brand. The DSH product is variable by manufacturer record: **delete any variation for a brand you don't hold access for** before launch.
- **Programming power supply:** the Equipment page and tooling section now list a stabilised power supply for software loads and bench/ECU work, as the new brief describes. Remove that line if it isn't in the van yet.
- **Every job states its type.** Each service is tagged *Straightforward coding*, *Depends on fitted hardware*, *Depends on firmware / certificates*, *Manufacturer online access* or *Diagnosis first*. This shows on the card, the hero and the compatibility panel, so a simple unlock is never confused with one that needs parts, a certificate or a repair.
- **Full-screen CarPlay** is only claimed for widescreen units where it's a known coding (BMW NBT EVO ID5/ID6, Mercedes NTG5.5, some VW Group MIB2.5/MIB3 builds). It says plainly that locked firmware and dealer updates can stop or reset it. Trim the head-unit variations to the ones you've done yourself.
- **Video in Motion** is offered for passenger and rear-seat screens only, and the page declines driver-visible screens. A driver being able to see video while driving is an offence (Construction and Use Regulations, reg. 109). I'd keep it that way.
- **Things the site says you never do:** AdBlue/DPF/EGR deletes, mileage changes, disabling safety systems, immobiliser bypass. These protect you legally and build trust.
- **Not offered:** ADAS camera/radar calibration (needs targets) and BMW CarPlay activation (FSC licence). Full-screen coding on BMWs that already have CarPlay *is* offered.

---

## 3. How it works

### Site structure (all URLs are crawlable, server-rendered HTML)

| URL | What it is |
|---|---|
| `/` | Home: search → **01 coding unlocks** (with job-type tags and prices) → 02 faults → 03 categories → 04 process → 05 tooling → trade → 06 areas → 07 FAQ |
| `/fix/` | **Directory hub.** Instant search (with synonyms such as "split screen", "AMG menu", "JDM", "DSB") plus filters for category, problem/feature, marque/chassis, head unit/system and audience. Filters update the URL (`/fix/?marque=mercedes-w205&category=coding-retrofits`), so filtered views can be shared. |
| `/fix/{service}/` | **Problem page.** Symptom-led H1 → what causes it → how we fix it → compatibility & caveats → what to have ready → FAQ accordion → local coverage → booking card with the WooCommerce form |
| `/symptom/{problem}/` | Feature unlocks and faults, e.g. `/symptom/split-screen-carplay/`, `/symptom/adblue-countdown/` |
| `/system/{group}/{system}/` | Head units and vehicle systems, e.g. `/system/head-units/bmw-nbt-evo/`, `/system/vehicle-systems/scr-adblue/` |
| `/services/{category}/` | Coding unlocks & retrofits · Distress diagnostics · Resets, adaptations & service history |
| `/marque/{marque}/{chassis}/` | e.g. `/marque/mercedes-benz/mercedes-w205/`, with platform notes and online-access caveats |
| `/areas/{area}/{town}/` | e.g. `/areas/north-kent/gravesend/`, each with unique local copy |
| `/trade/` | B2B page with a trade account application form and trade jobs |
| `/contact/` | "Describe your fault" form, plus phone/WhatsApp and hours |

### Booking flow (WooCommerce)

- Each service page embeds its product's **Book** button. The service page is the single canonical URL, and product URLs 301-redirect to it, so you never get duplicate thin product pages.
- **Three booking types**, set per service:
  - **Fixed price:** pay online. Simple products (e.g. EPB £45) or **variable** ones: full-screen CarPlay and CarPlay activation by head unit, performance menus and DSH by marque, comfort coding by package, diagnostic slots by mobile area or workshop, and trade support by job, half day or full day.
  - **Diagnostic deposit:** for variable jobs (AdBlue, DPF, SOS, air suspension). It's deducted from the final invoice, so you never lock in a price before reading fault data.
  - **Assessment deposit:** compatibility first (module adaptation, import conversions).
- **Booking form:** registration (styled as a number plate), postcode with a live "in our coverage area" hint, symptom or fault codes, mobile / bring-in / trade-at-garage, preferred date and VIN (optional). All of it shows in the basket, at checkout, on the order and in your order emails.
- After "Book", customers go **straight to checkout** (can be switched off in *Settings → NK Coding*). Shipping is disabled.
- **Trade pricing:** approve a garage by setting their user role to **Trade garage**. From then on they see trade prices automatically, on simple and variable products. Trade applications from `/trade/` arrive by email and in *Fixes & Services → Enquiries*.

### Editing content

- **Services:** *Fixes & Services → Edit.* The "Problem page content" box has one field per page section (one item per line). FAQs are written as `Q:` / `A:` blocks. Set the booking type, the **job type** checkboxes and the linked product ID here too.
- **Problems & feature unlocks:** each term has a *Kind* (feature or fault). It decides whether the term is treated as an unlock or a warning on the home page and in its H1.
- **Area / marque / symptom pages:** edit the term. *Description* is the intro under the H1, and *Page body* is the longer unique copy below the listings.
- **Add a new fix:** *Fixes & Services → Add*. Create a WooCommerce product (virtual, catalog visibility "Hidden"), then put its ID in the service. It appears in the directory, menus, related links, schema and sitemap automatically.
- **Guides (blog):** normal Posts at `/guides/`. Write explainers such as "What does P20EE mean?" and link to the matching `/fix/` page. This is how you win long-tail searches.

### SEO built in

- **Structured data (JSON-LD):** `AutoRepair` (LocalBusiness, with areaServed and hours) on every page; `Service` + `Offer`/`AggregateOffer` + `FAQPage` on problem pages; `ItemList` on directory, area and marque pages; `BreadcrumbList` that matches the visible breadcrumb. *(Since 2023 Google rarely shows FAQ rich results, but the markup is still valid and other engines and AI answers use it.)*
- **Rank Math / Yoast friendly:** when either is active, the theme's own titles, meta descriptions and OG tags step aside automatically. The schema stays and uses `@id` references, so it doesn't conflict. Without an SEO plugin, every page still gets a title, meta description (each under 155 characters), canonical and Open Graph tags.
- **Crawl hygiene:** WooCommerce products, audience filters, cart, checkout and search are kept out of the index and the sitemap. Core `wp-sitemap.xml` includes services, problems, categories, marques, head units/systems and areas.
- **Performance:** no page builder, no jQuery on content pages, self-hosted fonts (Fraunces, Inter, IBM Plex Mono: about 230 KB of WOFF2, the two main faces preloaded, `font-display: swap`, no Google Fonts calls), one CSS file (~45 KB, ~9 KB gzipped), about 7 KB of deferred JS in total. WooCommerce assets load only on booking, cart and checkout screens. Add a caching plugin (e.g. your host's, or LiteSpeed Cache) at launch.
- **Accessibility:** skip link, labelled forms, keyboard menu (Esc closes it), native `<details>` FAQs, visible focus, `aria-live` result counts, and reduced-motion support.

### Launch checklist

1. Prices, terms, phone and email reviewed → untick "Discourage search engines".
2. Google Search Console: add the site and submit `https://nkcoding.co.uk/wp-sitemap.xml` (or Rank Math's sitemap).
3. Google Business Profile: set it as a **service-area business** with the same areas, and link the website.
4. Test one real booking end to end with Stripe test mode, then switch it live.
5. Run the [Rich Results Test](https://search.google.com/test/rich-results) on a `/fix/` page.

---

## Tested

I tested this locally on WordPress 6.5 + WooCommerce 8.9 (PHP 8.3). The code avoids version-specific APIs, so it should work on current WordPress/WooCommerce releases, but give it a once-over after installing on your host.

- The importer creates all content and is idempotent. `--update` syncs products (including simple → variable conversions), and retired services 301 to their replacements.
- All template types return 200, and product URLs 301 to their service pages.
- Directory search and filters work, including chassis → marque and head unit → group matching, whole-word synonyms and URL sync.
- The booking intake is validated, carried through the cart and checkout, and saved on the order. A full order was placed.
- Trade prices apply to the trade role only.
- Enquiry and trade forms send and are stored in wp-admin.
- No PHP notices, no browser console errors, and no horizontal overflow on mobile.

## Design & motion

The theme follows the existing nkcoding.co.uk editorial look rather than a generic template:

- **Palette:** cream paper `#f4f0e8`, ink `#171412`, oxblood `#8f2a22`, with hairline rules instead of shadows and rounded cards.
- **Type:** Fraunces for headings, with the red italic `<em>` accent ("at your door."). Inter for body text. IBM Plex Mono for small uppercase labels, buttons and numbered section eyebrows ("01 — Symptoms"). All fonts are under the SIL Open Font License; the licences are in `assets/fonts/`.
- **Motion:**
  - Thin red scroll-progress bar.
  - Staggered fade-up on hero text when a page loads.
  - Sections reveal as they scroll into view, with list items cascading in.
  - Underline sweeps on nav links and arrow nudges on hover.
  - The mobile Call / WhatsApp / Book bar slides up after the first scroll.
  - All motion is turned off for visitors with "reduce motion" set. Without JavaScript, all content is shown immediately.
- To change colours, edit the custom properties at the top of `assets/css/main.css`.
